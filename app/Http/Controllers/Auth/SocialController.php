<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\{Membership, Plan, Role, User};
use Illuminate\Support\Facades\{Auth, Hash};
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
class SocialController extends Controller {
    private const PROVIDERS = ['google', 'facebook'];
    public function redirect(string $provider) {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        if (!config("services.{$provider}.client_id")) {
            return redirect()->route('login')->withErrors(['social' => __('front.social_not_configured')]);
        }
        return Socialite::driver($provider)->redirect();
    }
    public function callback(string $provider) {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors(['social' => __('front.social_failed')]);
        }
        $email = $social->getEmail();
        if (!$email) {
            return redirect()->route('login')->withErrors(['social' => __('front.social_no_email')]);
        }
        $user = User::where('provider', $provider)->where('provider_id', (string) $social->getId())->first()
            ?? ($provider === 'facebook' ? User::where('facebookid', (string) $social->getId())->first() : null);
        if (!$user) {
            $user = User::where('email', $email)->first();
            if ($user) {
                // Σύνδεση υπάρχοντος λογαριασμού μόνο με αποδεδειγμένα verified email,
                // και ποτέ σε προνομιούχο λογαριασμό (Admin/Super-Admin: πρώτα σύνδεση με κωδικό).
                $raw = $social->user ?? [];
                $verified = $raw['email_verified'] ?? $raw['verified_email'] ?? null;
                if (!in_array($verified, [true, 1, '1', 'true'], true)) {
                    return redirect()->route('login')->withErrors(['social' => __('front.social_email_unverified')]);
                }
                if ($user->hasAnyRole(['Super-Admin', 'Admin'])) {
                    return redirect()->route('login')->withErrors(['social' => __('front.social_privileged_account')]);
                }
                $user->forceFill(['provider' => $provider, 'provider_id' => (string) $social->getId(),
                    'facebookid' => $provider === 'facebook' ? (string) $social->getId() : $user->facebookid,
                    'email_verified_at' => $user->email_verified_at ?? now()])->save();
            } else {
                $user = new User();
                $user->forceFill([
                    'fullname' => $social->getName() ?: Str::before($email, '@'),
                    'username' => $this->uniqueUsername($social->getName() ?: Str::before($email, '@')),
                    'email' => $email,
                    'password' => Hash::make(Str::random(40)),
                    'provider' => $provider, 'provider_id' => (string) $social->getId(),
                    'facebookid' => $provider === 'facebook' ? (string) $social->getId() : null,
                    'email_verified_at' => now(), 'active' => 1,
                ])->save();
                $user->assignRole(Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']));
                if (Plan::find(1)) {
                    Membership::create(['user_id' => $user->id, 'plan_id' => 1,
                        'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
                }
            }
        }
        if (!empty($user->blocked_at)) { return redirect()->route('login')->withErrors(['social' => __('front.account_blocked')]); }
        Auth::login($user, true);
        return \App\Services\HomeRedirect::redirect($user);
    }
    private function uniqueUsername(string $name): string {
        $base = Str::slug($name) ?: 'user';
        $username = $base; $i = 1;
        while (User::where('username', $username)->exists()) $username = $base . (++$i);
        return $username;
    }
}
