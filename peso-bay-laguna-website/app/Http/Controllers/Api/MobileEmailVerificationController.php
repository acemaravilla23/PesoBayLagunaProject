<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class MobileEmailVerificationController extends Controller
{
    /**
     * Handle mobile email verification
     */
    public function verify(Request $request, $id, $hash)
    {
        // Find the user by ID
        $user = User::findOrFail($id);

        // Verify the hash matches the user's email
        if (!hash_equals($hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Invalid verification link');
        }

        // Check if already verified
        if ($user->hasVerifiedEmail()) {
            Auth::login($user);
            return Inertia::render('Auth/MobileEmailVerified', [
                'user' => $user,
                'success_message' => 'Email already verified! You can now log in to the mobile app.',
                'already_verified' => true,
            ]);
        }

        // Mark email as verified
        $user->markEmailAsVerified();

        // Auto-login the user after verification
        Auth::login($user);

        // Determine the component based on user role
        if ($user->role === 'Admin') {
            return Inertia::render('Auth/AdminEmailVerified', [
                'user' => $user,
                'success_message' => 'Email verified successfully! You can now access the admin dashboard.',
            ]);
        } else {
            return Inertia::render('Auth/MobileEmailVerified', [
                'user' => $user,
                'success_message' => 'Email verified successfully! Your account is now active.',
            ]);
        }
    }

    /**
     * Show mobile verification success page
     */
    public function success(Request $request)
    {
        $user = $request->user();

        return view('mobile-email-verified')->with([
            'user' => $user,
            'success_message' => 'Your email has been verified successfully!',
        ]);
    }
}
