<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AdminEmailVerificationNotification;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'firstname' => 'required|max:100',
            'lastname' => 'required|max:100',
            'email' => 'required|lowercase|email|unique:users,email',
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

        $credentials['password'] = Hash::make($credentials['password']);

        $user = User::create([
            'firstname' => $credentials['firstname'],
            'lastname' => $credentials['lastname'],
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'Admin', // Web registration is for Admin only
        ]);

        // Send admin-specific email verification
        $user->notify(new AdminEmailVerificationNotification());

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
