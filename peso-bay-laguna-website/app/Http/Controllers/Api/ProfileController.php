<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class ProfileController extends Controller
{
    /**
     * Get user profile details
     */
    public function getProfileDetails(Request $request)
    {
        try {
            // Validate email parameter
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required and must exist in system',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

            // Get spes_info using user_id (may not exist for new users)
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();

            if (!$spesInfo) {
                // For new users without spes info, return basic user data
                return response()->json([
                    'success' => true,
                    'data' => [
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'middle' => null,
                        'suffix' => null,
                        'sex' => null,
                        'birthdate' => null,
                        'birthplace' => 'Bay Laguna',
                        'citizenship' => 'Filipino',
                        'age' => null,
                        'civil_status' => null,
                        'profile_pic' => null,
                        'is_new_user' => true, // Flag to indicate this is a new user
                    ]
                ], 200);
            }

            // Get detailed profile information for existing users
            $profileData = DB::table('personal_info_tbl')
                ->join('spes_info_tbl', 'personal_info_tbl.personal_id', '=', 'spes_info_tbl.personal_id')
                ->join('users', 'spes_info_tbl.user_id', '=', 'users.user_id')
                ->select(
                    'users.firstname',
                    'users.lastname',
                    'users.email',
                    'personal_info_tbl.profile_pic',
                    'personal_info_tbl.middle',
                    'personal_info_tbl.suffix',
                    'personal_info_tbl.sex',
                    'personal_info_tbl.birthdate',
                    'personal_info_tbl.birthplace',
                    'personal_info_tbl.citizenship',
                    'personal_info_tbl.age',
                    'personal_info_tbl.civil_status'
                )
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->first();

            if (!$profileData) {
                // Fallback to basic user data if profile data is missing
                return response()->json([
                    'success' => true,
                    'data' => [
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'middle' => null,
                        'suffix' => null,
                        'sex' => null,
                        'birthdate' => null,
                        'age' => null,
                        'civil_status' => null,
                        'profile_pic' => null,
                        'is_new_user' => true,
                    ]
                ], 200);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'firstname' => $profileData->firstname,
                    'lastname' => $profileData->lastname,
                    'email' => $profileData->email,
                    'middle' => $profileData->middle,
                    'suffix' => $profileData->suffix,
                    'sex' => $profileData->sex,
                    'birthdate' => $profileData->birthdate,
                    'age' => $profileData->age,
                    'civil_status' => $profileData->civil_status,
                    'profile_pic' => $profileData->profile_pic, // This will be filename, not binary
                    'is_new_user' => false,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get profile details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload profile picture
     */
    public function uploadProfilePicture(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Get scholar_info using user_id
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();

            if (!$spesInfo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profile picture upload is only available after submitting your scholarship application. Please complete your application first.'
                ], 422);
            }

            // Get personal_id
            $personalId = $spesInfo->personal_id;

            if (!$personalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Personal info not found'
                ], 404);
            }

            // Create uploads directory if it doesn't exist (store under uploads/scholars/profile)
            $uploadPath = public_path('uploads/scholars/profile');
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Generate unique filename
            $file = $request->file('profile_picture');
            $filename = $user->user_id . '_' . time() . '.' . $file->getClientOriginalExtension();

            // Move file to public/uploads/scholars/profile/
            $file->move($uploadPath, $filename);

            // Update profile_pic in personal_info_tbl with relative filepath
            $relativePath = 'uploads/scholars/profile/' . $filename;

            // Remove old profile picture file if present
            $oldPath = DB::table('personal_info_tbl')
                ->where('personal_id', $personalId)
                ->value('profile_pic');

            if ($oldPath) {
                $oldFullPath = public_path($oldPath);
                if (file_exists($oldFullPath)) {
                    @unlink($oldFullPath);
                }
            }

            // Update profile picture path in database
            DB::table('personal_info_tbl')
                ->where('personal_id', $personalId)
                ->update([
                    'profile_pic' => $relativePath,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Profile picture uploaded successfully',
                'data' => [
                    'filename' => $filename,
                    'url' => url($relativePath),
                    'profile_pic' => $relativePath
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload profile picture',
                'error' => $e->getMessage(),
                'debug' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ], 500);
        }
    }

    /**
     * Update personal information
     */
    public function updatePersonalInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'firstname' => 'required|string|max:100',
                'lastname' => 'required|string|max:100',
                'middle' => 'nullable|string|max:100',
                'suffix' => 'nullable|in:Jr,Sr,III,IV,V,VI,VII,VIII,IX,X',
                'sex' => 'required|in:Male,Female',
                'civil_status' => 'required|in:Single,Married,Widowed,Separated',
                'birthdate' => 'required|date|before:today',
                'birthplace' => 'nullable|string|max:100',
                'citizenship' => 'nullable|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Get scholar_info using user_id
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();

            // Calculate age from birthdate if provided
            $age = null;
            if ($request->birthdate) {
                $birthdate = new \DateTime($request->birthdate);
                $today = new \DateTime();
                $age = $today->diff($birthdate)->y;
            }

            DB::transaction(function () use ($request, $user, $spesInfo, $age) {
                // Always update users table (basic info)
                DB::table('users')
                    ->where('user_id', $user->user_id)
                    ->update([
                        'firstname' => $request->firstname,
                        'lastname' => $request->lastname,
                        'updated_at' => now()
                    ]);

                // Only update personal_info_tbl if spes info exists
                if ($spesInfo) {
                    $personalInfoUpdates = [
                        'firstname' => $request->firstname,
                        'lastname' => $request->lastname,
                        'middle' => $request->middle,
                        'suffix' => $request->suffix,
                        'sex' => $request->sex,
                        'birthdate' => $request->birthdate,
                        'age' => $age,
                        'civil_status' => $request->civil_status,
                    ];

                    if ($request->filled('birthplace')) {
                        $personalInfoUpdates['birthplace'] = $request->birthplace;
                    }

                    if ($request->filled('citizenship')) {
                        $personalInfoUpdates['citizenship'] = $request->citizenship;
                    }

                    // Update using the personal_id from spes_info
                    DB::table('personal_info_tbl')
                        ->where('personal_id', $spesInfo->personal_id)
                        ->update($personalInfoUpdates);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Personal information updated successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update personal information',
                'error' => $e->getMessage(),
                'debug' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ], 500);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:6',
                'new_password_confirmation' => 'required|string|same:new_password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();

            // Verify current password
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ], 422);
            }

            // Update password
            DB::table('users')
                ->where('user_id', $user->user_id)
                ->update([
                    'password' => Hash::make($request->new_password),
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to change password',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get contact information
     */
    public function getContactInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = DB::table('users')->where('email', $request->email)->first();
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();

            if (!$spesInfo) {
                return response()->json(['success' => true, 'data' => null]);
            }

            $contact = DB::table('contact_tbl')->where('spes_info_id', $spesInfo->spes_info_id)->first();
            $socmed = DB::table('socmed_tbl')->where('spes_info_id', $spesInfo->spes_info_id)->first();
            $address = DB::table('address_tbl')
                ->where('spes_info_id', $spesInfo->spes_info_id)
                ->where('address_type', 'Present')
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'phone' => $contact->phone ?? null,
                    'socmed' => $socmed->socmed ?? null,
                    'socmed_name' => $socmed->socmed_name ?? null,
                    'email' => $user->email,
                    'house_no' => $address->house_no ?? null,
                    'barangay' => $address->barangay ?? null,
                    'municipality' => $address->municipality ?? null,
                    'province' => $address->province ?? null,
                    'region' => $address->region ?? null,
                    'postal_code' => $address->postal_code ?? null,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get contact information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update contact information
     */
    public function updateContactInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'phone' => 'required|string|max:20',
                'socmed' => 'required|string|max:100',
                'socmed_name' => 'required|string|max:100',
                'house_no' => 'required|string|max:100',
                'barangay' => 'required|string|max:100',
                'municipality' => 'required|string|max:100',
                'province' => 'required|string|max:100',
                'region' => 'required|string|max:100',
                'postal_code' => 'required|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = DB::table('users')->where('email', $request->email)->first();
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            if (!$spesInfo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Application not found. Please submit application first.'
                ], 422);
            }

            DB::transaction(function () use ($request, $spesInfo) {
                DB::table('contact_tbl')->updateOrInsert(
                    ['spes_info_id' => $spesInfo->spes_info_id],
                    ['phone' => $request->phone, 'status' => 'Active']
                );

                DB::table('socmed_tbl')->updateOrInsert(
                    ['spes_info_id' => $spesInfo->spes_info_id],
                    ['socmed' => $request->socmed, 'socmed_name' => $request->socmed_name, 'status' => 'Active']
                );

                DB::table('address_tbl')->updateOrInsert(
                    ['spes_info_id' => $spesInfo->spes_info_id, 'address_type' => 'Present'],
                    [
                        'spes_info_id' => $spesInfo->spes_info_id,
                        'address_type' => 'Present',
                        'house_no' => $request->house_no,
                        'barangay' => $request->barangay,
                        'municipality' => $request->municipality,
                        'province' => $request->province,
                        'region' => $request->region,
                        'postal_code' => $request->postal_code,
                        'country' => 'Philippines',
                    ]
                );
            });

            return response()->json(['success' => true, 'message' => 'Contact information updated successfully']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update contact information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get family information
     */
    public function getFamilyInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = DB::table('users')->where('email', $request->email)->first();
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            if (!$spesInfo) {
                return response()->json(['success' => true, 'data' => null]);
            }

            $beneficiary = DB::table('beneficiary_info_tbl')->where('beneficiary_id', $spesInfo->beneficiary_id)->first();
            $mother = DB::table('mother_info_tbl')->where('mother_id', $beneficiary->mother_id ?? null)->first();
            $father = DB::table('father_info_tbl')->where('father_id', $beneficiary->father_id ?? null)->first();
            $gsis = DB::table('gsis_tbl')->where('gsis_id', $beneficiary->gsis_id ?? null)->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'gsis_beneficiary' => $gsis->firstname ?? null,
                    'gsis_relationship' => $gsis->relationship ?? null,
                    'beneficiary_status' => $beneficiary->beneficiary_status ?? null,
                    'mother' => $mother,
                    'father' => $father,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get family information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update family information
     */
    public function updateFamilyInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'gsis_beneficiary' => 'required|string|max:200',
                'gsis_relationship' => 'required|in:Father,Mother,Grandfather,Grandmother,Brother,Sister,Friend,Colleague,Spouse,Partner',
                'beneficiary_status' => 'required|in:Living together,Solo Parent,Separated,Senior Citizen,Sugar Plantation Worker,Indigenous People,Displaced Worker,Local,OFW,Rebel Returnee,Victims of Armed Conflicts,Person with Disability',
                'mother_firstname' => 'required|string|max:100',
                'mother_lastname' => 'required|string|max:100',
                'mother_middle' => 'nullable|string|max:100',
                'mother_suffix' => 'nullable|in:None,Jr,Sr,III,IV,V,VI,VII,VIII,IX,X',
                'mother_contact' => 'nullable|string|max:15',
                'mother_occupation' => 'nullable|string|max:100',
                'father_firstname' => 'required|string|max:100',
                'father_lastname' => 'required|string|max:100',
                'father_middle' => 'nullable|string|max:100',
                'father_suffix' => 'nullable|in:None,Jr,Sr,III,IV,V,VI,VII,VIII,IX,X',
                'father_contact' => 'nullable|string|max:15',
                'father_occupation' => 'nullable|string|max:100',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = DB::table('users')->where('email', $request->email)->first();
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            if (!$spesInfo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Application not found. Please submit application first.'
                ], 422);
            }

            DB::transaction(function () use ($request, $spesInfo) {
                $beneficiary = DB::table('beneficiary_info_tbl')->where('beneficiary_id', $spesInfo->beneficiary_id)->first();
                $mother = DB::table('mother_info_tbl')->where('mother_id', $beneficiary->mother_id)->first();
                $father = DB::table('father_info_tbl')->where('father_id', $beneficiary->father_id)->first();
                $gsis = DB::table('gsis_tbl')->where('gsis_id', $beneficiary->gsis_id)->first();

                DB::table('gsis_tbl')->where('gsis_id', $beneficiary->gsis_id)->update([
                    'firstname' => $request->gsis_beneficiary,
                    'middle' => $gsis->middle ?? null,
                    'lastname' => $gsis->lastname ?? '',
                    'suffix' => $gsis->suffix ?? null,
                    'relationship' => $request->gsis_relationship,
                ]);

                DB::table('mother_info_tbl')->where('mother_id', $beneficiary->mother_id)->update([
                    'firstname' => $request->mother_firstname,
                    'lastname' => $request->mother_lastname,
                    'middle' => $request->mother_middle,
                    'suffix' => $request->mother_suffix,
                    'contact' => $request->filled('mother_contact') ? $request->mother_contact : ($mother->contact ?? ''),
                    'occupation' => $request->filled('mother_occupation') ? $request->mother_occupation : ($mother->occupation ?? ''),
                ]);

                DB::table('father_info_tbl')->where('father_id', $beneficiary->father_id)->update([
                    'firstname' => $request->father_firstname,
                    'lastname' => $request->father_lastname,
                    'middle' => $request->father_middle,
                    'suffix' => $request->father_suffix,
                    'contact' => $request->filled('father_contact') ? $request->father_contact : ($father->contact ?? ''),
                    'occupation' => $request->filled('father_occupation') ? $request->father_occupation : ($father->occupation ?? ''),
                ]);

                DB::table('beneficiary_info_tbl')->where('beneficiary_id', $beneficiary->beneficiary_id)->update([
                    'beneficiary_status' => $request->beneficiary_status,
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Family information updated successfully']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update family information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get education information
     */
    public function getEducationInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = DB::table('users')->where('email', $request->email)->first();
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            if (!$spesInfo) {
                return response()->json(['success' => true, 'data' => null]);
            }

            $education = DB::table('education_info_tbl')->where('education_id', $spesInfo->education_id)->first();
            $elementary = DB::table('elementary_info_tbl')->where('elementary_id', $education->elementary_id ?? null)->first();
            $secondary = DB::table('secondary_info_tbl')->where('secondary_id', $education->secondary_id ?? null)->first();
            $tertiary = DB::table('tertiary_info_tbl')->where('tertiary_id', $education->tertiary_id ?? null)->first();
            $techvoc = DB::table('techvoc_info_tbl')->where('techvoc_id', $education->techvoc_id ?? null)->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'elementary' => $elementary,
                    'secondary' => $secondary,
                    'tertiary' => $tertiary,
                    'techvoc' => $techvoc,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get education information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update education information
     */
    public function updateEducationInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                // Elementary
                'elementary_school' => 'required|string|max:200',
                'elementary_degree' => 'required|string|max:200',
                'elementary_year_lvl' => 'required|string|max:50',
                'elementary_date_attended' => 'required|string|max:100',
                // Secondary
                'secondary_school' => 'required|string|max:200',
                'secondary_degree' => 'required|string|max:200',
                'secondary_year_lvl' => 'required|string|max:50',
                'secondary_date_attended' => 'required|string|max:100',
                // Tertiary (nullable for SHS)
                'tertiary_school' => 'nullable|string|max:200',
                'tertiary_degree' => 'nullable|string|max:200',
                'tertiary_year_lvl' => 'nullable|string|max:50',
                'tertiary_date_attended' => 'nullable|string|max:100',
                // Techvoc (nullable)
                'techvoc_school' => 'nullable|string|max:200',
                'techvoc_degree' => 'nullable|string|max:200',
                'techvoc_year_lvl' => 'nullable|string|max:50',
                'techvoc_date_attended' => 'nullable|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = DB::table('users')->where('email', $request->email)->first();
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            if (!$spesInfo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Application not found. Please submit application first.'
                ], 422);
            }

            DB::transaction(function () use ($request, $spesInfo) {
                $education = DB::table('education_info_tbl')->where('education_id', $spesInfo->education_id)->first();

                DB::table('elementary_info_tbl')->where('elementary_id', $education->elementary_id)->update([
                    'school' => $request->elementary_school,
                    'degree' => $request->elementary_degree,
                    'year_lvl' => $request->elementary_year_lvl,
                    'date_attended' => $request->elementary_date_attended,
                ]);

                DB::table('secondary_info_tbl')->where('secondary_id', $education->secondary_id)->update([
                    'school' => $request->secondary_school,
                    'degree' => $request->secondary_degree,
                    'year_lvl' => $request->secondary_year_lvl,
                    'date_attended' => $request->secondary_date_attended,
                ]);

                $hasTertiaryInput = $request->filled('tertiary_school')
                    || $request->filled('tertiary_degree')
                    || $request->filled('tertiary_year_lvl')
                    || $request->filled('tertiary_date_attended');

                if ($education->tertiary_id) {
                    DB::table('tertiary_info_tbl')->where('tertiary_id', $education->tertiary_id)->update([
                        'school' => $request->tertiary_school,
                        'degree' => $request->tertiary_degree,
                        'year_lvl' => $request->tertiary_year_lvl,
                        'date_attended' => $request->tertiary_date_attended,
                    ]);
                } elseif ($hasTertiaryInput) {
                    $tertiaryId = DB::table('tertiary_info_tbl')->insertGetId([
                        'school' => $request->tertiary_school,
                        'degree' => $request->tertiary_degree,
                        'year_lvl' => $request->tertiary_year_lvl,
                        'date_attended' => $request->tertiary_date_attended,
                    ]);

                    DB::table('education_info_tbl')->where('education_id', $education->education_id)->update([
                        'tertiary_id' => $tertiaryId,
                    ]);
                }

                $hasTechvocInput = $request->filled('techvoc_school')
                    || $request->filled('techvoc_degree')
                    || $request->filled('techvoc_year_lvl')
                    || $request->filled('techvoc_date_attended');

                if ($education->techvoc_id) {
                    DB::table('techvoc_info_tbl')->where('techvoc_id', $education->techvoc_id)->update([
                        'school' => $request->techvoc_school,
                        'degree' => $request->techvoc_degree,
                        'year_lvl' => $request->techvoc_year_lvl,
                        'date_attended' => $request->techvoc_date_attended,
                    ]);
                } elseif ($hasTechvocInput) {
                    $techvocId = DB::table('techvoc_info_tbl')->insertGetId([
                        'school' => $request->techvoc_school,
                        'degree' => $request->techvoc_degree,
                        'year_lvl' => $request->techvoc_year_lvl,
                        'date_attended' => $request->techvoc_date_attended,
                    ]);

                    DB::table('education_info_tbl')->where('education_id', $education->education_id)->update([
                        'techvoc_id' => $techvocId,
                    ]);
                }
            });

            return response()->json(['success' => true, 'message' => 'Education information updated successfully']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update education information',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
