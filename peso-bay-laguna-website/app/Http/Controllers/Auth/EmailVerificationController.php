<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

class EmailVerificationController extends Controller
{
    public function notice()
    {
        return Inertia::render('Auth/VerifyEmail', [
            'status' => session('status')
        ]);
    }

    public function handler(EmailVerificationRequest $request)
    {
        $request->fulfill();

        $user = $request->user();

        // Redirect based on user role
        if ($user->role === 'Admin') {
            // Admin goes to admin verification page
            return Inertia::render('Auth/AdminEmailVerified', [
                'user' => $user,
                'success_message' => 'Email verified successfully! You can now access the admin dashboard.',
            ]);
        } else {
            // This shouldn't happen for web verification since mobile uses different route
            return Inertia::render('Auth/MobileEmailVerified', [
                'user' => $user,
                'success_message' => 'Email verified successfully! Please use the mobile app to log in.',
            ]);
        }
    }

    public function resend(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Verification link sent!');
    }
}
