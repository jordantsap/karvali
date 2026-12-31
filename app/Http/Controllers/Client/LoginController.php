<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected string $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Μετά το login κάθε χρήστης πάει στην αρχική του admin (dashboard),
     * με το sidebar του δικού του ρόλου. Το route name κρατάει τη γλώσσα
     * του URL (el/en) σωστή.
     */
    protected function authenticated(Request $request, $user)
    {
        // Μπλοκ μόνο blocked_at· users.active default 0 δεν σημαίνει μπλοκ.
        if (!empty($user->blocked_at)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['social' => __('front.account_blocked')]);
        }
        return \App\Services\HomeRedirect::redirect($user);
    }

    public function redirectTo()
    {
        return route(\App\Services\HomeRedirect::routeName(auth()->user()));
    }


}
