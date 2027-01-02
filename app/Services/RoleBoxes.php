<?php

namespace App\Services;

use App\Models\Accommodation;
use App\Models\unused\Advert;
use App\Models\AccommodationType;
use App\Models\Amenity;
use App\Models\Attribute;
use App\Models\Booking;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Event;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Newsletter;
use App\Models\Plan;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Role;
use App\Models\RoomType;
use App\Models\User;

/**
 * Μία πηγή αλήθειας για τα μπλε κουτιά Dashboard + Προφίλ ανά ρόλο.
 * Κάθε κουτί έχει ίδια ετικέτα και ίδιο προορισμό με αντίστοιχο
 * στοιχείο στο sidebar μενού (ελέγχεται στο MenuRolesTest).
 * Κανόνες: All μόνο Super-Admin/Admin, Blogger βλέπει όλα τα posts
 * αλλά επεμβαίνει μόνο στα δικά του, Customer δικά του, owners μόνο δικά τους.
 */
class RoleBoxes
{
    public static function forUser(User $user): array
    {
        $boxes = [];
        $add = function (string $labelKey, int $count, string $route, ?string $countLabelKey = null) use (&$boxes) {
            $boxes[] = [
                'label' => __($labelKey),
                'count' => $count,
                // Επεξήγηση αριθμού όταν δεν είναι πλήθος εγγραφών
                // (π.χ. συνδρομή: «30 ημέρες μένουν» / «30 days left»).
                'count_label' => $countLabelKey ? __($countLabelKey, ['days' => $count]) : null,
                'url' => route($route),
            ];
        };

        if ($user->hasRole('Super-Admin')) {
            $add('panel.roles', Role::count(), 'admin.roles.index');
            $add('panel.permissions', Permission::count(), 'admin.permissions.index');
            $add('panel.pricing_settings', Plan::count(), 'admin.plan-settings');
        }
        if ($user->hasAnyRole(['Super-Admin', 'Admin'])) {
            $add('panel.memberships', Membership::count(), 'admin.memberships.index');
            $add('panel.all_bookings', Booking::count(), 'admin.bookings.index');
            $add('panel.all_orders', Order::count(), 'admin.orders.index');
            $add('panel.users', User::count(), 'admin.users.index');
            $add('panel.newsletters', Newsletter::count(), 'admin.newsletters.index');
            $add('panel.adverts', Advert::count(), 'admin.adverts.index');
            $add('panel.accommodations', Accommodation::count(), 'admin.accommodations.index');
            $add('panel.accommodation_types', AccommodationType::count(), 'admin.accommodation-types.index');
            $add('panel.posts', Post::count(), 'admin.posts.index');
            $add('panel.companies', Company::count(), 'admin.companies.index');
            $add('panel.company_types', CompanyType::count(), 'admin.company-types.index');
            $add('front.products', Product::count(), 'admin.products.index');
            $add('panel.product_types', ProductType::count(), 'admin.product-types.index');
            $add('panel.attributes', Attribute::count(), 'admin.attributes.index');
            $add('panel.groups_teams', Group::count(), 'admin.teams.index');
            $add('front.events', Event::count(), 'admin.events.index');
        }
        if ($user->hasRole('Blogger') && !$user->hasAnyRole(['Super-Admin', 'Admin'])) {
            // Ο Blogger βλέπει όλα τα posts, άρα το κουτί μετράει όλα.
            $add('panel.posts', Post::count(), 'admin.posts.index');
        }
        if ($user->hasRole('Customer')) {
            $add('panel.bookings_i_made', $user->bookings()->count(), 'admin.my-bookings');
            $add('panel.orders_i_placed', $user->orders()->count(), 'admin.my-orders');
            $membership = $user->memberships()->latest('end_date')->first();
            $days = $membership && $membership->end_date
                ? max(0, now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($membership->end_date)->startOfDay(), false))
                : 0;
            $add('panel.my_membership', (int) $days, 'admin.my-membership', 'panel.membership_days_left');
        }
        if ($user->hasAnyRole(['Company/Products Owner', 'Accommodation/Rooms Owner', 'Venue/Events Owner', 'Group/Events Owner'])) {
            $membership = $user->memberships()->latest('end_date')->first();
            $days = $membership ? max(0, now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($membership->end_date)->startOfDay(), false)) : 0;
            $add('panel.my_membership', (int) $days, 'admin.my-membership', 'panel.membership_days_left');
        }
        if ($user->hasRole('Company/Products Owner')) {
            $add('panel.companies', $user->companies()->count(), 'owner.companies.index');
            $add('front.products', $user->products()->count(), 'owner.products.index');
            $add('panel.orders_to_my_shops', Order::whereHas('company', fn ($q) => $q->where('user_id', $user->id))->count(), 'owner.orders.index');
            $add('panel.pro_orders', Order::where('status', 'Pending')->whereHas('company', fn ($q) => $q->where('user_id', $user->id))->count(), 'owner.pro-orders.index');
            $add('panel.attributes', Attribute::visibleTo($user)->count(), 'owner.attributes.index');
        }
        if ($user->hasRole('Accommodation/Rooms Owner')) {
            $add('panel.accommodations', $user->accommodations()->count(), 'owner.accommodations.index');
            $add('panel.rooms', $user->rooms()->count(), 'owner.rooms.index');
            $add('panel.bookings_for_my_rooms', Booking::whereHas('room.accommodation', fn ($q) => $q->where('user_id', $user->id))->count(), 'owner.bookings.index');
            $add('panel.system_room_types', RoomType::count(), 'owner.room-types.index');
            $add('panel.system_amenities', Amenity::count(), 'owner.amenities.index');
        }
        if ($user->hasRole('Venue/Events Owner')) {
            $add('panel.venues', $user->venues()->count(), 'owner.venues.index');
            $add('front.events', $user->events()->whereNotNull('venue_id')->count(), 'owner.events.index');
        }
        if ($user->hasRole('Group/Events Owner')) {
            $add('front.groups', $user->groups()->count(), 'owner.groups.index');
            $add('front.events', Event::where('user_id', $user->id)->whereNotNull('group_id')->count(), 'owner.clubevents.index');
        }

        return $boxes;
    }
}
