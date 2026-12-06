<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\General\AdminInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SettingsController extends Controller
{
    /**
     * Display the settings page
     */
    public function index()
    {
        $user = Auth::user()->load('adminInfo');

        return Inertia::render('Admin/Settings', [
            'user' => $user
        ]);
    }

    /**
     * Update user profile information
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'phone' => 'nullable|string|regex:/^09[0-9]{9}$/|size:11',
            'bio' => 'nullable|string|max:1000',
            'department' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'phone.regex' => 'Phone number must start with 09 and be exactly 11 digits.',
            'phone.size' => 'Phone number must be exactly 11 digits.',
        ]);

        // Update user basic info
        $user->update([
            'firstname' => $validated['firstname'],
            'lastname' => $validated['lastname'],
        ]);

        // Handle AdminInfo
        $adminInfo = $user->adminInfo;
        $adminData = [
            'user_id' => $user->user_id,
            'phone' => $validated['phone'],
            'bio' => $validated['bio'],
            'department' => $validated['department'],
            'position' => $validated['position'],
        ];

        // Handle profile picture upload
        if ($request->hasFile('profile_picture')) {
            // Delete old profile picture if exists
            if ($adminInfo && $adminInfo->profile_picture) {
                $oldPath = public_path('uploads/admin/profile/' . $adminInfo->profile_picture);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            $file = $request->file('profile_picture');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();

            // Ensure directory exists
            $uploadPath = public_path('uploads/admin/profile');
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            $file->move($uploadPath, $filename);
            $adminData['profile_picture'] = $filename;
        }

        // Create or update AdminInfo
        if ($adminInfo) {
            $adminInfo->update($adminData);
        } else {
            AdminInfo::create($adminData);
        }

        return redirect()->route('settings')
            ->with('success', 'Profile updated successfully.');
    }

    /**
     * Update email with verification
     */
    public function updateEmail(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->user_id, 'user_id')],
        ]);

        // Update email and mark as unverified
        $user->update([
            'email' => $validated['email'],
            'email_verified_at' => null,
        ]);

        // Send verification email
        $user->sendEmailVerificationNotification();

        return redirect()->route('settings')
            ->with('success', 'Email updated successfully. Please check your new email for verification.');
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => 'required',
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
            'password.regex' => 'Password must contain uppercase, lowercase, number, and special character.',
        ]);

        // Check if current password is correct
        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        // Update password
        $user->update([
            'password' => Hash::make($validated['password']),
            'updated_at' => now(),
        ]);

        return redirect()->route('settings')
            ->with('success', 'Password updated successfully.');
    }

    /**
     * Delete profile picture
     */
    public function deleteProfilePicture()
    {
        $user = Auth::user();
        $adminInfo = $user->adminInfo;

        if ($adminInfo && $adminInfo->profile_picture) {
            $oldPath = public_path('uploads/admin/profile/' . $adminInfo->profile_picture);
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
            $adminInfo->update(['profile_picture' => null]);
        }

        return redirect()->route('settings')
            ->with('success', 'Profile picture deleted successfully.');
    }
}
