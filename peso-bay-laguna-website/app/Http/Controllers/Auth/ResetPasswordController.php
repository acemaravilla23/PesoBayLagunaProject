<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ResetPasswordController extends Controller
{
    public function requestPass()
    {

        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status')
        ]);
    }

    public function sendEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::ResetLinkSent
            ? back()->with(['status' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    public function resetForm(Request $request)
    {
        return Inertia::render('Auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token')
        ]);
    }

    public function resetHandler(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => [
                'required',
                'confirmed',
                'min:8',
                'max:20',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[\W_]/',
            ],
        ], [
            'password.min' => 'Password must be at least 8 characters.',
            'password.max' => 'Password cannot exceed 20 characters.',
            'password.regex' => 'Password must be strong.',
        ]);

        $resetUser = null;
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$resetUser) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();
                $resetUser = $user;

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PasswordReset
            ? Inertia::render('Auth/MobileEmailVerified', [
                'user' => $resetUser
                    ? [
                        'firstname' => $resetUser->firstname,
                        'lastname' => $resetUser->lastname,
                        'email' => $resetUser->email,
                    ]
                    : [
                        'email' => $request->email,
                    ],
                'title' => 'Password Reset Successful!',
                'head_title' => 'Password Reset - PESO Bay Laguna',
                'success_message' => 'Your password has been changed successfully. Please go back to the mobile app and log in using your new password.',
                'show_return_hint' => true,
            ])
            : back()->withErrors(['email' => [__($status)]]);
    }
}
