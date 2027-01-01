<?php
namespace App\Http\Controllers\Admin;
use App\Services\ChangeNotification;
use App\Http\Controllers\Controller;
use App\Models\{Membership,Payment,Plan};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MyMembershipController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $membership = $user->memberships()->with('plan')->latest('end_date')->first();
        $payments = Payment::where('user_id', $user->id)->with('membership.plan')->latest()->get();
        $daysLeft = $membership && $membership->end_date
            ? (int) now()->startOfDay()->diffInDays(Carbon::parse($membership->end_date)->startOfDay(), false)
            : null;
        $usage = [
            'shops' => $user->companies()->count(),
            'products' => $user->products()->count(),
            'rooms' => $user->rooms()->count(),
            'events' => $user->events()->count(),
        ];
        return view('admin.memberships.my', [
            'membership' => $membership,
            'plans' => Plan::withTranslation()->where('is_active', true)->orderBy('price')->get(),
            'payments' => $payments,
            'latestPayment' => $payments->first(),
            'daysLeft' => $daysLeft,
            'usage' => $usage,
            'graceUntil' => $membership && $membership->end_date
                ? Carbon::parse($membership->end_date)->addDays((int) ($membership->plan?->grace_days ?? 0))
                : null,
            'nextBilling' => $membership && $membership->auto_renew && !$membership->cancelled_at && $membership->end_date
                ? Carbon::parse($membership->end_date)->addDay()
                : null,
        ]);
    }

    public function renew(Request $r)
    {
        $d = $r->validate(['plan_id' => 'required|exists:plans,id', 'billing_period' => 'required|in:monthly,yearly', 'payment_method' => 'required|in:cash,bank_transfer,deposit_transfer']);
        $plan = Plan::findOrFail($d['plan_id']);
        abort_unless($plan->is_active, 404);
        $price = $d['billing_period'] === 'yearly' ? ($plan->yearly_price ?? $plan->price * 10) : $plan->price;
        $user = auth()->user();
        $old = $user->memberships()->latest('end_date')->first();
        $beforeNotification = $old ? ChangeNotification::snapshot($old) : [];
        $free = $price <= 0;
        $days = $d['billing_period'] === 'yearly' ? ($plan->yearly_duration ?: 365) : $plan->duration;
        $base = $old && Carbon::parse($old->end_date)->isFuture() ? Carbon::parse($old->end_date) : now();
        $end = $free ? $base->copy()->addDays($days) : now()->addDays($plan->grace_days ?? 7);
        $m = Membership::updateOrCreate(['user_id' => $user->id], [
            'plan_id' => $plan->id, 'start_date' => now(), 'end_date' => $end,
            'status' => 'active', 'billing_period' => $d['billing_period'], 'price_snapshot' => $price,
            'cancelled_at' => null,
        ]);
        if (!$free) Payment::create(['user_id' => $user->id, 'membership_id' => $m->id, 'amount' => $price + (($old && $old->plan_id == $plan->id) ? 0 : (float)($plan->setup_fee ?? 0)), 'payment_date' => now(), 'method' => $d['payment_method'], 'status' => 'pending']);
        try { Mail::raw(__('panel.membership_renewal_email', ['plan' => $plan->name, 'amount' => $price]), fn ($msg) => $msg->to($user->email)->subject(__('panel.my_membership'))); } catch (\Throwable $e) {}
        return back()->with($old ? ChangeNotification::updated('membership', $beforeNotification, $m) : ChangeNotification::created('membership', $m, ['status', 'end_date']));
    }

    /** Scheduled cancellation: access stays until end_date, auto-renew off. */
    public function cancel()
    {
        $m = auth()->user()->memberships()->latest('end_date')->first();
        abort_unless($m, 404);
        $beforeNotification = ChangeNotification::snapshot($m);
        $m->update(['auto_renew' => false, 'cancelled_at' => now()]);
        return back()->with(ChangeNotification::updated('membership', $beforeNotification, $m));
    }

    public function autoRenew(Request $r)
    {
        $d = $r->validate(['auto_renew' => 'required|boolean']);
        $m = auth()->user()->memberships()->latest('end_date')->first();
        abort_unless($m, 404);
        abort_if($d['auto_renew'] && $m->plan && !$m->plan->auto_renew_available,403); $beforeNotification = ChangeNotification::snapshot($m); $m->update(['auto_renew' => (bool) $d['auto_renew'], 'cancelled_at' => $d['auto_renew'] ? null : $m->cancelled_at]);
        return back()->with(ChangeNotification::updated('membership', $beforeNotification, $m));
    }
}
