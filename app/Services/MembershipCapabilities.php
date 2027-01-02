<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;

/**
 * Μία πηγή αλήθειας για «τι μπορεί να δημιουργήσει τώρα ο χρήστης»:
 * ρόλος + συνδρομή/πληρωμή + όρια πακέτου. Χρησιμοποιείται στη σελίδα
 * συνδρομής και στους guards δημιουργίας (shops/products/rooms/events).
 */
class MembershipCapabilities
{
    private const OWNER_ROLES = [
        'Company/Products Owner', 'Accommodation/Rooms Owner',
        'Venue/Events Owner', 'Group/Events Owner',
    ];

    /** key => [roles, limit key|null, membership required] */
    private const DEFINITIONS = [
        'shops' => [['Company/Products Owner'], 'shops', true],
        'products' => [['Company/Products Owner'], 'products', true],
        'attributes' => [['Super-Admin', 'Admin', 'Company/Products Owner'], null, true],
        'accommodations' => [['Accommodation/Rooms Owner'], null, true],
        'rooms' => [['Accommodation/Rooms Owner'], 'rooms', true],
        'venues' => [['Venue/Events Owner'], null, true],
        'venue_events' => [['Venue/Events Owner'], 'events', true],
        'groups' => [['Group/Events Owner'], null, true],
        'club_events' => [['Group/Events Owner'], 'events', true],
        'posts' => [['Super-Admin', 'Admin', 'Blogger'], null, false],
        'orders' => [[], null, false],
        'bookings' => [[], null, false],
        'profile' => [[], null, false],
    ];

    public static function forUser(User $user): array
    {
        $roles = $user->getRoleNames()->values()->all();
        $membership = $user->memberships()->with('plan')->latest('end_date')->first();
        $plan = $membership?->plan;
        $latestPayment = $membership
            ? Payment::where('membership_id', $membership->id)->latest('id')->first()
            : null;
        $paymentPending = $latestPayment && strtolower((string) $latestPayment->status) === 'pending';
        $active = self::membershipActive($membership);
        $state = self::state($membership, $active, $paymentPending);
        $usage = self::usage($user);

        $limits = [];
        foreach (['shops' => 'limit_shops', 'products' => 'limit_products',
                  'rooms' => 'limit_rooms', 'events' => 'limit_events'] as $key => $column) {
            $limit = $plan ? $plan->{$column} : null;
            $limit = $limit === null ? null : (int) $limit;
            $used = $usage[$key];
            $limits[$key] = [
                'key' => $key,
                'used' => $used,
                'limit' => $limit,
                'has_plan' => (bool) $plan,
                'unlimited' => (bool) $plan && $limit === null,
                'remaining' => $limit === null ? null : max(0, $limit - $used),
                'over' => $limit === null ? 0 : max(0, $used - $limit),
                'full' => $limit !== null && $used >= $limit,
            ];
        }

        $capabilities = [];
        foreach (self::DEFINITIONS as $key => [$allowedRoles, $limitKey, $membershipRequired]) {
            $capabilities[] = self::capability(
                $key, $allowedRoles, $limitKey, $membershipRequired,
                $roles, $membership, $active, $paymentPending, $limits
            );
        }

        return [
            'roles' => $roles,
            'role_label' => $user->displayRoleNames(),
            'membership' => $membership,
            'plan' => $plan,
            'latest_payment' => $latestPayment,
            'payment_pending' => $paymentPending,
            'active' => $active,
            'state' => $state,
            'access_until' => $membership?->end_date
                ? Carbon::parse($membership->end_date) : null,
            'usage' => $usage,
            'limits' => $limits,
            'capabilities' => $capabilities,
            'can' => array_values(array_filter($capabilities, fn ($row) => $row['can'])),
            'cannot' => array_values(array_filter($capabilities, fn ($row) => !$row['can'])),
        ];
    }

    /**
     * Guard δημιουργίας για αριθμητικό όριο. Επιστρέφει redirect response
     * όταν το όριο γέμισε/ξεπεράστηκε, αλλιώς null. Ο ρόλος/ιδιοκτησία
     * ελέγχονται ήδη από middleware/controllers (403 μένει 403).
     */
    public static function limitBlock(User $user, string $capabilityKey)
    {
        $data = self::forUser($user);
        foreach ($data['capabilities'] as $row) {
            if ($row['key'] !== $capabilityKey) continue;
            if ($row['can'] || $row['reason_key'] !== 'limit_full') return null;
            $message = __('panel.capability_limit_blocked', [
                'item' => __('panel.capability_' . $capabilityKey),
                'used' => $row['used'],
                'limit' => $row['limit'],
            ]);
            return redirect(route('admin.my-membership'))
                ->with(ChangeNotification::payload($message, 'error'))
                ->with('membership_error', $message);
        }
        return null;
    }

    private static function capability(
        string $key, array $allowedRoles, ?string $limitKey, bool $membershipRequired,
        array $roles, ?Membership $membership, bool $active, bool $paymentPending, array $limits
    ): array {
        $row = [
            'key' => $key,
            'can' => false,
            'reason_key' => 'role',
            'reason' => '',
            'used' => $limitKey ? $limits[$limitKey]['used'] : null,
            'limit' => $limitKey ? $limits[$limitKey]['limit'] : null,
            'remaining' => $limitKey ? $limits[$limitKey]['remaining'] : null,
            'unlimited' => $limitKey ? $limits[$limitKey]['unlimited'] : false,
            'no_numeric_limit' => $limitKey === null,
        ];

        // Κενή λίστα ρόλων = κάθε συνδεδεμένος χρήστης (order/booking/profile).
        $roleAllowed = $allowedRoles === [] || array_intersect($roles, $allowedRoles) !== [];
        if (!$roleAllowed) {
            $row['reason'] = __('panel.capability_reason_role', [
                'roles' => implode(', ', array_map(
                    fn ($role) => RoleDisplay::name($role), $allowedRoles)),
            ]);
            return $row;
        }

        $isAdmin = array_intersect($roles, ['Super-Admin', 'Admin']) !== [];
        if ($membershipRequired && !$isAdmin) {
            if (!$membership) {
                $row['reason_key'] = 'no_membership';
                $row['reason'] = __('panel.capability_reason_no_membership');
                return $row;
            }
            if (!$active) {
                $row['reason_key'] = $paymentPending ? 'payment_pending_expired' : 'expired';
                $row['reason'] = __($paymentPending
                    ? 'panel.capability_reason_payment_pending_expired'
                    : 'panel.capability_reason_expired', [
                    'date' => $membership->end_date
                        ? Carbon::parse($membership->end_date)->format('d/m/Y') : '—',
                ]);
                return $row;
            }
        }

        if ($limitKey && $limits[$limitKey]['full']) {
            $row['reason_key'] = 'limit_full';
            $row['reason'] = __('panel.capability_reason_limit_full', [
                'used' => $row['used'], 'limit' => $row['limit'],
            ]);
            return $row;
        }

        $row['can'] = true;
        $until = $membership?->end_date
            ? Carbon::parse($membership->end_date)->format('d/m/Y') : null;
        if ($membershipRequired && !$isAdmin && $paymentPending) {
            // Πληρωμένη ανανέωση: η συνδρομή μένει ενεργή έως το τέλος της
            // περιόδου χάριτος (end_date) μέχρι να επιβεβαιώσει ο διαχειριστής.
            $row['reason_key'] = 'payment_pending';
            $row['reason'] = __('panel.capability_reason_payment_pending', ['date' => $until]);
        } elseif ($limitKey && $row['unlimited']) {
            $row['reason_key'] = 'unlimited';
            $row['reason'] = __('panel.capability_reason_unlimited', ['date' => $until]);
        } elseif ($limitKey) {
            $row['reason_key'] = 'remaining';
            $row['reason'] = __('panel.capability_reason_remaining', [
                'used' => $row['used'], 'limit' => $row['limit'],
                'remaining' => $row['remaining'], 'date' => $until,
            ]);
        } elseif ($membershipRequired && !$isAdmin) {
            $row['reason_key'] = 'no_numeric_limit';
            $row['reason'] = __('panel.capability_reason_no_numeric_limit', ['date' => $until]);
        } else {
            $row['reason_key'] = 'role_allowed';
            $row['reason'] = __('panel.capability_reason_role_allowed');
        }
        if ($membershipRequired && !$isAdmin && $membership?->cancelled_at && $active
            && $row['reason_key'] !== 'payment_pending') {
            $row['reason'] .= ' ' . __('panel.capability_reason_cancelled_until', ['date' => $until]);
        }
        return $row;
    }

    private static function membershipActive(?Membership $membership): bool
    {
        return $membership
            && strtolower((string) $membership->status) === 'active'
            && $membership->end_date
            && Carbon::parse($membership->end_date)->endOfDay()->isFuture();
    }

    private static function state(?Membership $membership, bool $active, bool $paymentPending): string
    {
        if (!$membership) return 'none';
        if ($active && $paymentPending) return 'payment_pending';
        if ($active && $membership->cancelled_at) return 'cancelled_until_expiry';
        if ($active) return 'active';
        if (strtolower((string) $membership->status) === 'cancelled') return 'cancelled';
        return 'expired';
    }

    private static function usage(User $user): array
    {
        return [
            'shops' => $user->companies()->count(),
            'products' => $user->products()->count(),
            'rooms' => $user->rooms()->count(),
            // Venue events + club events μοιράζονται το ίδιο όριο events.
            'events' => $user->events()->count(),
        ];
    }
}
