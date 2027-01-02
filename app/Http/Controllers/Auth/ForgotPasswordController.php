<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ChangeNotification;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    /**
     * Queue the reset email and answer immediately. The response is the
     * same whether the account exists or not, so addresses cannot be
     * enumerated; broker throttling also stays invisible.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        Password::broker()->sendResetLink($request->only('email'));

        return back()->with(ChangeNotification::payload(
            __('passwords.queued', ['email' => $request->input('email')]),
            'info'
        ));
    }
}
