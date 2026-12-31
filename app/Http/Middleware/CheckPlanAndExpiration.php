<?php
namespace App\Http\Middleware;
use App\Models\Membership;
use Closure;
use Illuminate\Http\Request;
// Owner panel μόνο με ενεργή συνδρομή: ληγμένη/ανύπαρκτη -> φιλικό redirect, ποτέ 500.
class CheckPlanAndExpiration {
    public function handle(Request $request, Closure $next) {
        $user = auth()->user();
        if (!$user || $user->hasAnyRole(['Super-Admin', 'Admin'])) return $next($request);
        $membership = Membership::where('user_id', $user->id)
            ->orderByDesc('end_date')->first();
        $active = $membership
            && strtolower((string) $membership->status) === 'active'
            && $membership->end_date
            && \Carbon\Carbon::parse($membership->end_date)->endOfDay()->isFuture();
        if (!$active) {
            // 'error' γίνεται toastr από php-flasher (καταναλώνει το flash),
            // 'membership_error' μένει στο session και φαίνεται στα alerts.
            return redirect(route('admin.my-membership'))
                ->with('error', __('front.membership_expired'))
                ->with('membership_error', __('front.membership_expired'));
        }
        return $next($request);
    }
}
