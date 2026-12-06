<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Models\Logs\LoginActivity;
use Inertia\Inertia;

class AuthenticateController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status')
        ]);
    }

    public function store(Request $request)
    {
        // Validate input
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = $credentials['email'];
        $ipAddress = $request->ip();

        // Check if IP is rate limited
        if (LoginActivity::isRateLimited($ipAddress)) {
            return back()->withErrors([
                'email' => 'Too many failed attempts. Please try again after 5 minutes.'
            ])->onlyInput('email');
        }

        // Try to login
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Log successful login
            LoginActivity::logAttempt($email, $ipAddress, 'Success');

            session()->flash('success_title', 'Login Successful!');
            session()->flash('success_body', 'You have logged in successfully');

            $user = Auth::user();
            return match ($user->role) {
                'Admin' => redirect()->route('dashboard'),
                'SPES' => redirect()->route('home'),
                'Applicant' => redirect()->route('home'),
                default => redirect()->route('home'),
            };
        }

        // Login failed - log the failure
        LoginActivity::logAttempt($email, $ipAddress, 'Failed', 'Invalid credentials');

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.'
        ])->onlyInput('email');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(route('home'));
    }
}
