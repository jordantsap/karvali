<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\HomeRedirect;
use App\Services\ChangeNotification;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;

class ResetPasswordController extends Controller
{
    use ResetsPasswords;

    protected function redirectTo()
    {
        // Customer -> front my-account, other roles -> dashboard,
        // in the current locale instead of fixed en/manage/dashboard.
        return route(HomeRedirect::routeName(auth()->user()));
    }

    protected function sendResetResponse(Request $request, $response)
    {
        return redirect($this->redirectPath())
            ->with(ChangeNotification::payload(__('passwords.reset_success')));
    }

    protected function sendResetFailedResponse(Request $request, $response)
    {
        return redirect()->back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($response)])
            ->with(ChangeNotification::payload(__('passwords.invalid'), 'warning'));
    }
}
