<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Logs\LoginActivity;
use App\Models\Applicant\ApplicationDate;
use App\Notifications\MobileEmailVerificationNotification;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class AuthController extends Controller
{
    private function resolveUser(Request $request): ?User
    {
        $user = $request->user();
        if ($user) {
            return $user;
        }

        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        $token = substr($authHeader, 7);
        if (!str_starts_with($token, 'temp_token_')) {
            return null;
        }

        $encoded = substr($token, strlen('temp_token_'));
        $decoded = base64_decode($encoded, true);
        if (!$decoded || !str_contains($decoded, ':')) {
            return null;
        }

        [$userId] = explode(':', $decoded, 2);
        if (!$userId) {
            return null;
        }

        return User::find($userId);
    }
    // ================================================================================================
    // REGISTRATION
    // ================================================================================================

    /**
     * Register a new user (Mobile only - Scholar and New Applicant)
     */
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'firstname' => 'required|string|max:100',
                'lastname' => 'required|string|max:100',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'max:20',
                    'regex:/[a-z]/',
                    'regex:/[A-Z]/',
                    'regex:/[0-9]/',
                    'regex:/[\W_]/',
                ],
                'password_confirmation' => 'required|same:password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Create user with default role as "Applicant"
            $user = User::create([
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'Applicant', // Default role for mobile registration
                'status' => 'Active', // Default status
            ]);

            // Create activity log for user registration
            DB::table('activity_logs_tbl')->insert([
                'user_id' => $user->user_id,
                'log_type' => 'Authentication',
                'action' => 'CREATE',
                'table_name' => 'users',
                'record_id' => $user->user_id,
                'description' => "New user registered: {$request->firstname} {$request->lastname} ({$request->email}) via mobile application",
                'new_values' => json_encode([
                    'firstname' => $request->firstname,
                    'lastname' => $request->lastname,
                    'email' => $request->email,
                    'role' => 'Applicant',
                    'status' => 'Active'
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create PESO logbook entry for registration
            DB::table('peso_logbook_tbl')->insert([
                'log_date' => now()->toDateString(),
                'log_time' => now()->toTimeString(),
                'visitor_type' => 'Walk-in Applicant',
                'visitor_name' => "{$request->firstname} {$request->lastname}",
                'contact_number' => null, // Not provided during registration
                'address' => null, // Not provided during registration
                'organization' => null,
                'purpose' => 'Registration',
                'purpose_details' => 'Mobile application registration',
                'time_in' => now()->toTimeString(),
                'time_out' => now()->toTimeString(), // Same as time_in for registration
                'attended_by' => null, // Self-registration
                'action_taken' => 'User account created successfully via mobile application',
                'remarks' => "New user registration - Email: {$request->email}, Role: Applicant",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Send mobile-specific email verification
            try {
                $user->notify(new MobileEmailVerificationNotification());
            } catch (\Exception $e) {
                // Don't fail registration if email fails
            }

            // Notify all admins about new registration
            $this->notifyAdmins(
                'New User Registration',
                "A new user has registered: {$request->firstname} {$request->lastname} ({$request->email}). Please monitor their application progress.",
                'Information'
            );

            // Notify the new user about successful registration
            $this->createNotification(
                $user->user_id,
                'Welcome to PESO Bay Laguna!',
                "You have successfully created an account. Please verify your email address to complete your registration and start applying for the SPES scholarship program. Check your email for the verification link.",
                'Success'
            );

            // Create token for the user
            // Temporary token solution (replace with Sanctum after installation)
            $token = 'temp_token_' . base64_encode($user->user_id . ':' . time());

            return response()->json([
                'success' => true,
                'message' => 'Registration successful! Please check your email to verify your account.',
                'data' => [
                    'user' => [
                        'id' => $user->user_id,
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'role' => $user->role,
                        'status' => $user->status,
                        'email_verified_at' => $user->email_verified_at,
                        'created_at' => $user->created_at,
                    ],
                    'token' => $token,
                    'requires_verification' => true,
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // LOGIN
    // ================================================================================================

    /**
     * Login user (Mobile only - Scholar and New Applicant)
     */
    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required',
                'remember_me' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->email;
            $ipAddress = $request->ip();

            // Check if IP is rate limited
            if (LoginActivity::isRateLimited($ipAddress)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Too many failed attempts. Please try again after 5 minutes.'
                ], 429);
            }

            // Find user by email
            $user = User::where('email', $email)->first();

            // Check if user exists and password is correct
            if (!$user || !Hash::check($request->password, $user->password)) {
                // Log failed attempt
                LoginActivity::logAttempt($email, $ipAddress, 'Failed', 'Invalid credentials');

                return response()->json([
                    'success' => false,
                    'message' => 'The provided credentials do not match our records.'
                ], 401);
            }

            // Check if user role is allowed for mobile (SPES or Applicant only)
            if (!in_array($user->role, ['SPES', 'Applicant'])) {
                LoginActivity::logAttempt($email, $ipAddress, 'Failed', 'Unauthorized role');

                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. This app is only for SPES students and Applicants.'
                ], 403);
            }

            // Check if user account is active
            if ($user->status !== 'Active') {
                LoginActivity::logAttempt($email, $ipAddress, 'Failed', 'Account not active');

                return response()->json([
                    'success' => false,
                    'message' => 'Your account is not active. Please contact the administrator.'
                ], 403);
            }

            // Check if email is verified (for Applicants)
            if ($user->role === 'Applicant' && !$user->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please verify your email address before logging in. Check your email for the verification link.',
                    'requires_verification' => true,
                ], 403);
            }

            // Log successful attempt
            LoginActivity::logAttempt($email, $ipAddress, 'Success');

            // Handle remember me functionality
            $rememberMe = $request->boolean('remember_me', false);
            if ($rememberMe) {
                // Generate a remember token for persistent login
                $user->remember_token = Str::random(60);
                $user->save();
            }

            $token = 'temp_token_' . base64_encode($user->user_id . ':' . time());

            $middleName = '';
            if ($user->spesInfo && $user->spesInfo->personalInfo) {
                $middleName = $user->spesInfo->personalInfo->middle;
            }

            $barangay = null;
            $municipality = null;
            $province = null;
            if ($user->spesInfo) {
                $presentAddress = $user->spesInfo->addresses()
                    ->where('address_type', 'Present')
                    ->orderBy('address_id', 'desc')
                    ->first();

                if (!$presentAddress) {
                    $presentAddress = $user->spesInfo->addresses()
                        ->orderBy('address_id', 'desc')
                        ->first();
                }

                if ($presentAddress) {
                    $barangay = $presentAddress->barangay;
                    $municipality = $presentAddress->municipality;
                    $province = $presentAddress->province;
                }
            }

            \Log::info('=== LOGIN SUCCESS DEBUG ===');
            \Log::info('User ID: ' . $user->user_id);
            \Log::info('Email from DB: "' . $user->email . '" (Length: ' . strlen($user->email) . ')');
            \Log::info('Email being returned: "' . $user->email . '"');
            \Log::info('Role: ' . $user->role);
            \Log::info('Middle Name Found: "' . $middleName . '"');
            \Log::info('Barangay Found: "' . ($barangay ?? '') . '"');

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $user->user_id,
                        'firstname' => $user->firstname,
                        'middlename' => $middleName,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'role' => $user->role,
                        'status' => $user->status,
                        'barangay' => $barangay,
                        'municipality' => $municipality,
                        'province' => $province,
                        'email_verified_at' => $user->email_verified_at,
                        'created_at' => $user->created_at,
                    ],
                    'token' => $token,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // LOGOUT
    // ================================================================================================

    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        try {
            $user = $this->resolveUser($request);
            if ($user) {
                $user->remember_token = null;
                $user->save();
            }

            // Temporary logout solution (replace with Sanctum after installation)
            // $request->user()->currentAccessToken()->delete(); // Will work after Sanctum installation

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // RESEND EMAIL VERIFICATION
    // ================================================================================================

    /**
     * Resend email verification
     */
    public function resendVerification(Request $request)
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

            $user = User::where('email', $request->email)->first();

            if ($user->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is already verified.'
                ], 400);
            }

            // Send mobile-specific email verification (same as registration)
            $user->notify(new MobileEmailVerificationNotification());

            return response()->json([
                'success' => true,
                'message' => 'Verification email sent successfully.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification email',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function user(Request $request)
    {
        try {
            $user = $this->resolveUser($request);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 401);
            }

            $middleName = '';
            if ($user->spesInfo && $user->spesInfo->personalInfo) {
                $middleName = $user->spesInfo->personalInfo->middle;
            }

            $barangay = null;
            $municipality = null;
            $province = null;
            if ($user->spesInfo) {
                $presentAddress = $user->spesInfo->addresses()
                    ->where('address_type', 'Present')
                    ->orderBy('address_id', 'desc')
                    ->first();

                if (!$presentAddress) {
                    $presentAddress = $user->spesInfo->addresses()
                        ->orderBy('address_id', 'desc')
                        ->first();
                }

                if ($presentAddress) {
                    $barangay = $presentAddress->barangay;
                    $municipality = $presentAddress->municipality;
                    $province = $presentAddress->province;
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->user_id,
                        'firstname' => $user->firstname,
                        'middlename' => $middleName,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'role' => $user->role,
                        'status' => $user->status,
                        'barangay' => $barangay,
                        'municipality' => $municipality,
                        'province' => $province,
                        'email_verified_at' => $user->email_verified_at,
                        'created_at' => $user->created_at,
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get user data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user profile
     */
    public function profile(Request $request)
    {
        try {
            $user = $this->resolveUser($request);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Get middle name from PersonalInfo if available
            $middleName = '';
            if ($user->spesInfo && $user->spesInfo->personalInfo) {
                $middleName = $user->spesInfo->personalInfo->middle;
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firstname' => $user->firstname,
                        'middlename' => $middleName,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'role' => $user->role,
                        'email_verified_at' => $user->email_verified_at,
                        'created_at' => $user->created_at,
                        'updated_at' => $user->updated_at,
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get profile data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = $this->resolveUser($request);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 401);
            }

            $validator = Validator::make($request->all(), [
                'firstname' => 'sometimes|required|string|max:100',
                'lastname' => 'sometimes|required|string|max:100',
                'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $user->id,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Update user data
            $user->update($request->only(['firstname', 'lastname', 'email']));

            // Get middle name from PersonalInfo if available
            $middleName = '';
            if ($user->spesInfo && $user->spesInfo->personalInfo) {
                $middleName = $user->spesInfo->personalInfo->middle;
            }

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firstname' => $user->firstname,
                        'middlename' => $middleName,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'role' => $user->role,
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Profile update failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // GET SCHOLARSHIP STATUS
    // ================================================================================================

    /**
     * Get scholarship program status
     */
    public function getScholarshipStatus(Request $request)
    {
        try {
            // Get ongoing SPES batch
            $spesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$spesBatch) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'has_ongoing_batch' => false,
                        'is_application_open' => false,
                        'current_batch' => null,
                        'application_period' => null,
                        'message' => 'No ongoing SPES batch. Please wait for the next SPES batch to open.',
                    ]
                ], 200);
            }

            // Get application dates for this SPES batch (separate Local and Provincial)
            $applicationDates = DB::table('application_date_tbl')
                ->where('spes_batch_id', $spesBatch->spes_batch_id)
                ->where('status', 'Open')
                ->orderBy('created_at', 'desc')
                ->get();

            $today = Carbon::today();
            $localApplication = null;
            $provincialApplication = null;
            $debugInfo = [];

            if ($applicationDates->isNotEmpty()) {
                // Separate Local and Provincial applications
                foreach ($applicationDates as $appDate) {
                    $startDate = Carbon::parse($appDate->application_date_from);
                    $endDate = Carbon::parse($appDate->application_date_to);

                    $isCurrentlyOpen = $today->between($startDate, $endDate);
                    $applicationPeriod = $startDate->format('F j') . ' - ' . $endDate->format('F j, Y');

                    if ($appDate->district === 'Local') {
                        $localApplication = [
                            'is_open' => $isCurrentlyOpen,
                            'period' => $applicationPeriod,
                            'start_date' => $appDate->application_date_from,
                            'end_date' => $appDate->application_date_to,
                            'batch' => $appDate->batch,
                        ];
                    } elseif ($appDate->district === 'Provincial') {
                        $provincialApplication = [
                            'is_open' => $isCurrentlyOpen,
                            'period' => $applicationPeriod,
                            'start_date' => $appDate->application_date_from,
                            'end_date' => $appDate->application_date_to,
                            'batch' => $appDate->batch,
                        ];
                    }
                }

                // Debug information
                $debugInfo = [
                    'application_count' => $applicationDates->count(),
                    'today' => $today->format('Y-m-d'),
                    'spes_batch' => $spesBatch->spes_batch,
                ];
            } else {
                $debugInfo['no_application_date'] = 'No open application dates found for SPES batch';
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'has_ongoing_batch' => true,
                    'is_application_open' => ($localApplication && $localApplication['is_open']) || ($provincialApplication && $provincialApplication['is_open']),
                    'current_batch' => $spesBatch->spes_batch,
                    'local_application' => $localApplication,
                    'provincial_application' => $provincialApplication,
                    'debug' => $debugInfo, // Temporary debug info
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get SPES status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // SUBMIT APPLICATION
    // ================================================================================================

    /**
     * Submit scholarship application
     */
    public function submitApplication(Request $request)
    {
        try {
            // Validate the application data
            $validator = Validator::make($request->all(), [
                // Personal Information
                'firstname' => 'required|string|max:100',
                'lastname' => 'required|string|max:100',
                'middle' => 'nullable|string|max:100',
                'suffix' => 'nullable|string|max:10',
                'sex' => 'required|in:Male,Female',
                'age' => 'required|integer|min:15|max:30',
                'birthdate' => 'required|date|before:today',
                'birthplace' => 'required|string|max:100',
                'citizenship' => 'required|string|max:100',
                'district' => 'required|in:Local,Provincial',
                'civil_status' => 'required|in:Single,Married,Widowed,Separated',
                'classification' => 'required|in:College,SHS',
                'skills' => 'nullable|string|max:500',

                // Contact & Address
                'email' => 'required|email|max:100',
                'house_no' => 'required|string|max:100',
                'barangay' => 'required|string|max:100',
                'municipality' => 'required|string|max:100',
                'province' => 'required|string|max:100',
                'region' => 'required|string|max:100',
                'postal_code' => 'required|string|max:10',
                'phone' => 'required|string|max:20',
                'socmed' => 'required|string|max:100',
                'socmed_name' => 'required|string|max:100',

                // Family Information
                'gsis_firstname' => 'required|string|max:100',
                'gsis_middle' => 'nullable|string|max:100',
                'gsis_lastname' => 'required|string|max:100',
                'gsis_suffix' => 'nullable|string|max:10',
                'gsis_relationship' => 'required|string|max:100',
                'beneficiary_status' => 'required|string|max:100',
                'mother_firstname' => 'required|string|max:100',
                'mother_lastname' => 'required|string|max:100',
                'mother_middle' => 'nullable|string|max:100',
                'mother_suffix' => 'nullable|string|max:10',
                'mother_occupation' => 'required|string|max:100',
                'mother_contact' => 'required|string|max:20',
                'father_firstname' => 'required|string|max:100',
                'father_lastname' => 'required|string|max:100',
                'father_middle' => 'nullable|string|max:100',
                'father_suffix' => 'nullable|string|max:10',
                'father_occupation' => 'required|string|max:100',
                'father_contact' => 'required|string|max:20',

                // Education Information
                'elementary_school' => 'required|string|max:200',
                'elementary_degree' => 'required|string|max:100',
                'elementary_year_lvl' => 'required|string|max:50',
                'elementary_date_attended' => 'required|string|max:100',
                'secondary_school' => 'required|string|max:200',
                'secondary_degree' => 'required|string|max:100',
                'secondary_year_lvl' => 'required|string|max:50',
                'secondary_date_attended' => 'required|string|max:100',
                'tertiary_school' => 'nullable|string|max:200',
                'tertiary_degree' => 'nullable|string|max:100',
                'tertiary_year_lvl' => 'nullable|string|max:50',
                'tertiary_date_attended' => 'nullable|string|max:100',
                'techvoc_school' => 'nullable|string|max:200',
                'techvoc_degree' => 'nullable|string|max:100',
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

            // Check if application period is open
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->first();

            if (!$academicYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'No ongoing academic year. Applications are currently closed.'
                ], 400);
            }

            // Check for district-specific application date
            $applicationDate = DB::table('application_date_tbl')
                ->where('spes_batch_id', $academicYear->spes_batch_id)
                ->where('district', $request->district)
                ->where('status', 'Open')
                ->first();

            if (!$applicationDate) {
                return response()->json([
                    'success' => false,
                    'message' => 'Application period is currently closed for ' . $request->district . ' district.'
                ], 400);
            }

            $today = Carbon::today();
            $startDate = Carbon::parse($applicationDate->application_date_from);
            $endDate = Carbon::parse($applicationDate->application_date_to);

            if (!$today->between($startDate, $endDate)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Application period has ended or not yet started.'
                ], 400);
            }

            // Get user by email from request (since auth middleware is temporarily disabled)
            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found with provided email'
                ], 404);
            }

            // Check if user already has an application for this academic year
            $existingApplication = DB::table('spes_new_applicant_tbl')
                ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if ($existingApplication) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already submitted an application for this academic year. We will verify your application and notify you of any updates.',
                    'data' => [
                        'status' => $existingApplication->status,
                        'spes_batch' => $academicYear->spes_batch,
                    ]
                ], 400);
            }

            // Create complete application record using database transaction
            $applicationData = DB::transaction(function () use ($request, $academicYear, $user) {
                // Create GSIS Information
                $gsisId = DB::table('gsis_tbl')->insertGetId([
                    'firstname' => $request->gsis_firstname,
                    'middle' => $request->gsis_middle ?: null,
                    'lastname' => $request->gsis_lastname,
                    'suffix' => $request->gsis_suffix ?: null,
                    'relationship' => $request->gsis_relationship,
                ]);

                // Create Personal Information
                $personalId = DB::table('personal_info_tbl')->insertGetId([
                    'firstname' => $request->firstname,
                    'lastname' => $request->lastname,
                    'middle' => $request->middle ?: null,
                    'suffix' => $request->suffix ?: null,
                    'sex' => $request->sex,
                    'age' => $request->age,
                    'birthdate' => $request->birthdate,
                    'birthplace' => $request->birthplace,
                    'citizenship' => $request->citizenship,
                    'civil_status' => $request->civil_status,
                ]);

                // Create Education Records
                $elementaryId = DB::table('elementary_info_tbl')->insertGetId([
                    'school' => $request->elementary_school,
                    'degree' => $request->elementary_degree,
                    'year_lvl' => $request->elementary_year_lvl,
                    'date_attended' => $request->elementary_date_attended,
                ]);

                $secondaryId = DB::table('secondary_info_tbl')->insertGetId([
                    'school' => $request->secondary_school,
                    'degree' => $request->secondary_degree,
                    'year_lvl' => $request->secondary_year_lvl,
                    'date_attended' => $request->secondary_date_attended,
                ]);

                $tertiaryId = DB::table('tertiary_info_tbl')->insertGetId([
                    'school' => $request->tertiary_school ?: null,
                    'degree' => $request->tertiary_degree ?: null,
                    'year_lvl' => $request->tertiary_year_lvl ?: null,
                    'date_attended' => $request->tertiary_date_attended ?: null,
                ]);

                $techvocId = DB::table('techvoc_info_tbl')->insertGetId([
                    'school' => $request->techvoc_school ?: null,
                    'degree' => $request->techvoc_degree ?: null,
                    'year_lvl' => $request->techvoc_year_lvl ?: null,
                    'date_attended' => $request->techvoc_date_attended ?: null,
                ]);

                $educationId = DB::table('education_info_tbl')->insertGetId([
                    'elementary_id' => $elementaryId,
                    'secondary_id' => $secondaryId,
                    'tertiary_id' => $tertiaryId,
                    'techvoc_id' => $techvocId,
                ]);

                // Create Parent Information
                $motherId = DB::table('mother_info_tbl')->insertGetId([
                    'firstname' => $request->mother_firstname,
                    'lastname' => $request->mother_lastname,
                    'middle' => $request->mother_middle ?: null,
                    'suffix' => $request->mother_suffix ?: null,
                    'contact' => $request->mother_contact,
                    'occupation' => $request->mother_occupation,
                ]);

                $fatherId = DB::table('father_info_tbl')->insertGetId([
                    'firstname' => $request->father_firstname,
                    'lastname' => $request->father_lastname,
                    'middle' => $request->father_middle ?: null,
                    'suffix' => $request->father_suffix ?: null,
                    'contact' => $request->father_contact,
                    'occupation' => $request->father_occupation,
                ]);

                $beneficiaryId = DB::table('beneficiary_info_tbl')->insertGetId([
                    'gsis_id' => $gsisId,
                    'mother_id' => $motherId,
                    'father_id' => $fatherId,
                    'beneficiary_status' => $request->beneficiary_status,
                ]);

                // Create SPES Information
                $spesInfoId = DB::table('spes_info_tbl')->insertGetId([
                    'user_id' => $user->user_id,
                    'personal_id' => $personalId,
                    'education_id' => $educationId,
                    'beneficiary_id' => $beneficiaryId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Create Contact Information
                DB::table('email_tbl')->insert([
                    'spes_info_id' => $spesInfoId,
                    'email' => $request->email,
                    'email_verified_at' => now(),
                    'status' => 'Active',
                ]);

                DB::table('contact_tbl')->insert([
                    'spes_info_id' => $spesInfoId,
                    'phone' => $request->phone,
                    'status' => 'Active',
                ]);

                DB::table('skills_tbl')->insert([
                    'spes_info_id' => $spesInfoId,
                    'skill' => $request->skills ?: '',
                ]);

                DB::table('socmed_tbl')->insert([
                    'socmed' => $request->socmed,
                    'socmed_name' => $request->socmed_name,
                    'status' => 'Active',
                    'spes_info_id' => $spesInfoId,
                ]);

                DB::table('address_tbl')->insert([
                    'spes_info_id' => $spesInfoId,
                    'address_type' => 'Present',
                    'house_no' => $request->house_no,
                    'barangay' => $request->barangay,
                    'municipality' => $request->municipality,
                    'province' => $request->province,
                    'region' => $request->region,
                    'postal_code' => $request->postal_code,
                    'country' => 'Philippines',
                ]);

                // Create Application Record
                $applicantId = DB::table('spes_new_applicant_tbl')->insertGetId([
                    'spes_info_id' => $spesInfoId,
                    'exam_status' => 'Pending',
                    'interview_status' => 'Pending',
                    'classification' => $request->classification,
                    'batch' => 'Batch 1', // Default batch
                    'district' => $request->district,
                    'spes_batch_id' => $academicYear->spes_batch_id,
                    'status' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Create default exam and interview records
                DB::table('spes_exam_tbl')->insert([
                    'applicant_id' => $applicantId,
                    'examinee' => null,
                    'exam_batch' => null,
                    'exam_schedule' => null,
                    'exam_location' => null,
                    'exam_building' => null,
                    'exam_room' => null,
                    'results' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('spes_interview_tbl')->insert([
                    'applicant_id' => $applicantId,
                    'interviewee' => null,
                    'interview_batch' => null,
                    'interview_schedule' => null,
                    'interview_location' => null,
                    'results' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Create default requirements folders
                $this->createDefaultRequirements($applicantId);

                return [
                    'application_id' => $applicantId,
                    'status' => 'Pending',
                    'spes_batch' => $academicYear->spes_batch,
                ];
            });

            // Create activity log for application submission
            DB::table('activity_logs_tbl')->insert([
                'user_id' => $user->user_id,
                'log_type' => 'Application',
                'action' => 'CREATE',
                'table_name' => 'spes_new_applicant_tbl',
                'record_id' => $applicationData['application_id'],
                'description' => "New SPES application submitted by {$request->firstname} {$request->lastname} ({$request->email}) for {$request->classification} - {$request->district} District - SPES Batch {$academicYear->spes_batch}",
                'new_values' => json_encode([
                    'applicant_name' => "{$request->firstname} {$request->lastname}",
                    'email' => $request->email,
                    'classification' => $request->classification,
                    'district' => $request->district,
                    'spes_batch' => $academicYear->spes_batch,
                    'status' => 'Pending',
                    'age' => $request->age,
                    'civil_status' => $request->civil_status,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create PESO logbook entry for application submission
            DB::table('peso_logbook_tbl')->insert([
                'log_date' => now()->toDateString(),
                'log_time' => now()->toTimeString(),
                'visitor_type' => 'Walk-in Applicant', // Fixed: Use valid enum value
                'visitor_name' => "{$request->firstname} {$request->lastname}",
                'contact_number' => $request->phone,
                'address' => "{$request->house_no}, {$request->barangay}, {$request->municipality}, {$request->province}",
                'organization' => null,
                'purpose' => 'Registration', // Fixed: Use valid enum value
                'purpose_details' => "SPES application submission for {$request->classification} - {$request->district} District",
                'time_in' => now()->toTimeString(),
                'time_out' => now()->toTimeString(),
                'attended_by' => null,
                'action_taken' => "SPES application submitted successfully via mobile application. Status: Pending",
                'remarks' => "SPES Batch: {$academicYear->spes_batch}, Classification: {$request->classification}, District: {$request->district}",
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Notify all admins about new application submission
            $this->notifyAdmins(
                'New Application Submitted',
                "New SPES application submitted by {$request->firstname} {$request->lastname} ({$request->email}) for {$request->classification} - {$request->district} District - SPES Batch {$academicYear->spes_batch}. Please review and process the application.",
                'Information'
            );

            // Notify the applicant about successful submission
            $this->createNotification(
                $user->user_id,
                'Application Submitted Successfully',
                "Your SPES application for {$academicYear->spes_batch} has been submitted successfully! We will review your application and notify you of any updates. Please check your email and notifications regularly for interview and examination schedules.",
                'Success'
            );

            try {
                $groupTitle = 'Application For ' . $request->district . ' - ' . $academicYear->spes_batch;
                $conversationId = DB::table('chat_conversation_tbl')
                    ->where('type', 'group')
                    ->where('title', $groupTitle)
                    ->value('conversation_id');

                if (!$conversationId) {
                    $creatorAdminId = DB::table('users')
                        ->whereIn('role', ['Admin', 'Super Admin'])
                        ->where('status', 'Active')
                        ->orderBy('created_at', 'asc')
                        ->value('user_id');

                    $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
                        'type' => 'group',
                        'title' => $groupTitle,
                        'created_by_user_id' => $creatorAdminId ?: null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $adminIds = DB::table('users')
                        ->whereIn('role', ['Admin', 'Super Admin'])
                        ->where('status', 'Active')
                        ->pluck('user_id')
                        ->map(fn ($v) => (int) $v)
                        ->all();

                    $now = now();
                    $rows = [];
                    foreach (array_unique(array_merge($adminIds, [(int) $user->user_id])) as $uid) {
                        $row = [
                            'conversation_id' => (int) $conversationId,
                            'user_id' => (int) $uid,
                            'last_read_message_id' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        if (\Illuminate\Support\Facades\Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                            $row['archived_at'] = null;
                        }
                        $rows[] = $row;
                    }
                    DB::table('chat_participant_tbl')->insertOrIgnore($rows);
                } else {
                    $row = [
                        'conversation_id' => (int) $conversationId,
                        'user_id' => (int) $user->user_id,
                        'last_read_message_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                        $row['archived_at'] = null;
                    }
                    DB::table('chat_participant_tbl')->insertOrIgnore([$row]);
                }
            } catch (\Exception $e) {
            }

            return response()->json([
                'success' => true,
                'message' => 'Application submitted successfully! You will receive updates on your application status.',
                'data' => $applicationData
            ], 201);

        } catch (\Illuminate\Database\QueryException $e) {
            // Log the database error for debugging
            \Log::error('Database error during application submission: ' . $e->getMessage());
            \Log::error('SQL Error: ' . $e->getSql());
            \Log::error('Bindings: ' . json_encode($e->getBindings()));

            return response()->json([
                'success' => false,
                'message' => 'Database error occurred during application submission. Please try again.',
                'error' => 'Database constraint violation or invalid data format'
            ], 500);
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::error('Application submission failed: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit application: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // GET APPLICATION DATA
    // ================================================================================================

    /**
     * Get complete application data for PDF generation
     */
    public function getApplicationData(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email'
            ]);

            $email = $request->input('email');

            // Get user
            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json(['error' => 'User not found'], 404);
            }

            // Get current academic year
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json(['error' => 'No ongoing academic year'], 404);
            }

            // Get complete application data with all joins and proper aliases
            $applicationData = DB::table('spes_new_applicant_tbl')
                ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                ->join('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
                ->join('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
                ->join('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
                ->join('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
                ->join('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                ->join('elementary_info_tbl', 'education_info_tbl.elementary_id', '=', 'elementary_info_tbl.elementary_id')
                ->join('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                ->join('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                ->join('techvoc_info_tbl', 'education_info_tbl.techvoc_id', '=', 'techvoc_info_tbl.techvoc_id')
                ->join('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                ->join('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                ->join('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                ->join('skills_tbl', 'spes_info_tbl.spes_info_id', '=', 'skills_tbl.spes_info_id')
                ->join('socmed_tbl', 'spes_info_tbl.spes_info_id', '=', 'socmed_tbl.spes_info_id')
                ->select([
                    // Personal info
                    'personal_info_tbl.firstname',
                    'personal_info_tbl.middle',
                    'personal_info_tbl.lastname',
                    'personal_info_tbl.suffix',
                    'personal_info_tbl.sex',
                    'personal_info_tbl.birthdate',
                    'personal_info_tbl.age',
                    'personal_info_tbl.civil_status',

                    // Contact info
                    'email_tbl.email',
                    'contact_tbl.phone',
                    'address_tbl.house_no',
                    'address_tbl.barangay',
                    'address_tbl.municipality',
                    'address_tbl.province',
                    'address_tbl.region',
                    'address_tbl.postal_code',

                    // Parent info with aliases
                    'mother_info_tbl.firstname as mother_firstname',
                    'mother_info_tbl.middle as mother_middle',
                    'mother_info_tbl.lastname as mother_lastname',
                    'mother_info_tbl.suffix as mother_suffix',
                    'mother_info_tbl.contact as mother_contact',
                    'mother_info_tbl.occupation as mother_occupation',
                    'father_info_tbl.firstname as father_firstname',
                    'father_info_tbl.middle as father_middle',
                    'father_info_tbl.lastname as father_lastname',
                    'father_info_tbl.suffix as father_suffix',
                    'father_info_tbl.contact as father_contact',
                    'father_info_tbl.occupation as father_occupation',

                    // GSIS info
                    'gsis_tbl.firstname as gsis_firstname',
                    'gsis_tbl.middle as gsis_middle',
                    'gsis_tbl.lastname as gsis_lastname',
                    'gsis_tbl.suffix as gsis_suffix',
                    'gsis_tbl.relationship',

                    // Beneficiary info
                    'beneficiary_info_tbl.beneficiary_status',

                    // Education info
                    'elementary_info_tbl.school as elementary_school',
                    'elementary_info_tbl.degree as elementary_degree',
                    'elementary_info_tbl.year_lvl as elementary_year_lvl',
                    'elementary_info_tbl.date_attended as elementary_date_attended',
                    'secondary_info_tbl.school as secondary_school',
                    'secondary_info_tbl.degree as secondary_degree',
                    'secondary_info_tbl.year_lvl as secondary_year_lvl',
                    'secondary_info_tbl.date_attended as secondary_date_attended',
                    'tertiary_info_tbl.school as tertiary_school',
                    'tertiary_info_tbl.degree as tertiary_degree',
                    'tertiary_info_tbl.year_lvl as tertiary_year_lvl',
                    'tertiary_info_tbl.date_attended as tertiary_date_attended',
                    'techvoc_info_tbl.school as techvoc_school',
                    'techvoc_info_tbl.degree as techvoc_degree',
                    'techvoc_info_tbl.year_lvl as techvoc_year_lvl',
                    'techvoc_info_tbl.date_attended as techvoc_date_attended',

                    // Other info
                    'skills_tbl.skill',
                    'socmed_tbl.socmed_name',
                    'spes_new_applicant_tbl.classification',
                ])
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if (!$applicationData) {
                return response()->json(['error' => 'No application found'], 404);
            }

            // Build GSIS full name from individual columns (omit 'None' suffix)
            $gsisSuffix = ($applicationData->gsis_suffix ?? '') === 'None' ? '' : ($applicationData->gsis_suffix ?? '');
            $gsisFullName = trim(implode(' ', array_filter([
                $applicationData->gsis_firstname ?? '',
                $applicationData->gsis_middle ?? '',
                $applicationData->gsis_lastname ?? '',
                $gsisSuffix,
            ])));

            // Format data for PDF generation
            $formattedData = [
                'personal' => [
                    'firstName' => $applicationData->firstname ?? '',
                    'middleName' => $applicationData->middle ?? '',
                    'lastName' => $applicationData->lastname ?? '',
                    'suffix' => $applicationData->suffix ?? '',
                    'sex' => $applicationData->sex ?? '',
                    'birthdate' => $applicationData->birthdate ?? '',
                    'age' => $applicationData->age ?? '',
                    'civilStatus' => $applicationData->civil_status ?? '',
                ],
                'contact' => [
                    'email' => $applicationData->email ?? '',
                    'phone' => $applicationData->phone ?? '',
                    'address' => $applicationData->house_no ?? '',
                    'barangay' => $applicationData->barangay ?? '',
                    'municipality' => $applicationData->municipality ?? '',
                    'province' => $applicationData->province ?? '',
                    'postalCode' => $applicationData->postal_code ?? '',
                ],
                'family' => [
                    'gsisName' => $gsisFullName,
                    'gsisRelationship' => $applicationData->relationship ?? '',
                    'beneficiaryStatus' => $applicationData->beneficiary_status ?? '',
                    'motherFirstName' => $applicationData->mother_firstname ?? '',
                    'motherMiddleName' => $applicationData->mother_middle ?? '',
                    'motherLastName' => $applicationData->mother_lastname ?? '',
                    'motherSuffix' => ($applicationData->mother_suffix ?? '') === '' ? 'None' : $applicationData->mother_suffix,
                    'motherOccupation' => $applicationData->mother_occupation ?? '',
                    'motherContact' => $applicationData->mother_contact ?? '',
                    'fatherFirstName' => $applicationData->father_firstname ?? '',
                    'fatherMiddleName' => $applicationData->father_middle ?? '',
                    'fatherLastName' => $applicationData->father_lastname ?? '',
                    'fatherSuffix' => ($applicationData->father_suffix ?? '') === '' ? 'None' : $applicationData->father_suffix,
                    'fatherOccupation' => $applicationData->father_occupation ?? '',
                    'fatherContact' => $applicationData->father_contact ?? '',
                ],
                'education' => [
                    'elementary' => [
                        'school' => $applicationData->elementary_school,
                        'degree' => $applicationData->elementary_degree,
                        'yearLevel' => $applicationData->elementary_year_lvl,
                        'dateAttended' => $applicationData->elementary_date_attended,
                    ],
                    'secondary' => [
                        'school' => $applicationData->secondary_school,
                        'degree' => $applicationData->secondary_degree,
                        'yearLevel' => $applicationData->secondary_year_lvl,
                        'dateAttended' => $applicationData->secondary_date_attended,
                    ],
                    'tertiary' => [
                        'school' => $applicationData->tertiary_school,
                        'degree' => $applicationData->tertiary_degree,
                        'yearLevel' => $applicationData->tertiary_year_lvl,
                        'dateAttended' => $applicationData->tertiary_date_attended,
                    ],
                    'techvoc' => [
                        'school' => $applicationData->techvoc_school,
                        'degree' => $applicationData->techvoc_degree,
                        'yearLevel' => $applicationData->techvoc_year_lvl,
                        'dateAttended' => $applicationData->techvoc_date_attended,
                    ],
                ],
                'other' => [
                    'skills' => $applicationData->skill,
                    'socialMedia' => $applicationData->socmed_name,
                    'classification' => $applicationData->classification,
                    'spesBatch' => $academicYear->spes_batch,
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => $formattedData
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // GET REQUIREMENTS STATUS
    // ================================================================================================

     /**
      * Get requirements status for current user
      */
     public function getRequirementsStatus(Request $request)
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

            // Get SPES info using user_id
            $spesInfo = DB::table('spes_info_tbl')
                ->where('user_id', $user->user_id)
                ->first();

            if (!$spesInfo) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES info found for this user'
                ], 404);
            }

            // Check if user has a SPES record (converted applicant)
            $spes = DB::table('spes_tbl')
                ->where('spes_info_id', $spesInfo->spes_info_id)
                ->first();

            if ($spes) {
                // User is already converted to SPES, check availment
                $spesAvailment = DB::table('spes_availment_tbl')
                    ->where('spes_id', $spes->spes_id)
                    ->first();

                if (!$spesAvailment) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No SPES availment record found'
                    ], 404);
                }

                // Determine current availment
                $currentAvailment = '';
                if ($spesAvailment->{'4th_availment_id'}) {
                    $currentAvailment = '4th Availment';
                } elseif ($spesAvailment->{'3rd_availment_id'}) {
                    $currentAvailment = '3rd Availment';
                } elseif ($spesAvailment->{'2nd_availment_id'}) {
                    $currentAvailment = '2nd Availment';
                } elseif ($spesAvailment->{'1st_availment_id'}) {
                    $currentAvailment = '1st Availment';
                }

                // Handle different availments
                if ($currentAvailment === '1st Availment') {
                    // For 1st availment, get application requirements
                    return $this->getApplicationRequirements($spesInfo->spes_info_id);
                } else {
                    // For 2nd, 3rd, 4th availment, get renewal requirements
                    return $this->getRenewalRequirements($spes->spes_id);
                }
            } else {
                // User is still an applicant (not converted to SPES yet)
                // Get application requirements
                return $this->getApplicationRequirements($spesInfo->spes_info_id);
            }

         } catch (\Exception $e) {
             return response()->json([
                 'success' => false,
                 'message' => 'Failed to get requirements status',
                 'error' => $e->getMessage()
             ], 500);
         }
     }

     private function getApplicationRequirements($spesInfoId)
     {
         // Get current academic year
         $academicYear = DB::table('spes_batch_tbl')
             ->where('status', 'Ongoing')
             ->first();

         if (!$academicYear) {
             return response()->json([
                 'success' => false,
                 'message' => 'No ongoing academic year'
             ], 404);
         }

         // Get application using spes_info_id and spes_batch_id
         $application = DB::table('spes_new_applicant_tbl')
             ->where('spes_info_id', $spesInfoId)
             ->where('spes_batch_id', $academicYear->spes_batch_id)
             ->first();

         if (!$application) {
             return response()->json([
                 'success' => false,
                 'message' => 'No application found for current academic year'
             ], 404);
         }

         // Get requirements using applicant_id
         $requirements = DB::table('spes_requirement_tbl')
             ->where('applicant_id', $application->applicant_id)
             ->first();

         if (!$requirements) {
             // Create default requirements if they don't exist
             $this->createDefaultRequirements($application->applicant_id);
             $requirements = DB::table('spes_requirement_tbl')
                 ->where('applicant_id', $application->applicant_id)
                 ->first();
         }

         // Get folder data using correct primary keys
         $folder1 = DB::table('folder1_tbl')->where('folder1_id', $requirements->folder1_id)->first();
         $folder2 = DB::table('folder2_tbl')->where('folder2_id', $requirements->folder2_id)->first();
         $folder3 = DB::table('folder3_tbl')->where('folder3_id', $requirements->folder3_id)->first();
         $folder4 = DB::table('folder4_tbl')->where('folder4_id', $requirements->folder4_id)->first();

         return response()->json([
             'success' => true,
             'has_application' => true,
             'data' => [
                 'folder1' => [
                     'application_form' => $folder1->application_form,
                     'employment_cert' => $folder1->employment_cert,
                     'school_cert' => $folder1->school_cert
                 ],
                 'folder2' => [
                     '1st_sem_regform' => $folder2->{'1st_sem_regform'},
                     '2nd_sem_regform' => $folder2->{'2nd_sem_regform'},
                     '1st_sem_cog' => $folder2->{'1st_sem_cog'},
                     '1st_quarter_cog' => $folder2->{'1st_quarter_cog'},
                     '1st_quarter_coe' => $folder2->{'1st_quarter_coe'}
                 ],
                 'folder3' => [
                     'brgy_indigency' => $folder3->brgy_indigency,
                     'birth_cert' => $folder3->birth_cert
                 ],
                 'folder4' => [
                     'application_form' => $folder4->application_form,
                     'coe' => $folder4->coe,
                     'school_cert' => $folder4->school_cert,
                     '1st_sem_regform' => $folder4->{'1st_sem_regform'},
                     '2nd_sem_regform' => $folder4->{'2nd_sem_regform'},
                     '1st_sem_cog' => $folder4->{'1st_sem_cog'},
                     'brgy_indigency' => $folder4->brgy_indigency,
                     '1st_quarter_cog' => $folder4->{'1st_quarter_cog'},
                     '1st_quarter_coe' => $folder4->{'1st_quarter_coe'},
                     'birth_cert' => $folder4->birth_cert
                 ]
             ]
         ], 200);
     }

     private function getRenewalRequirements($spesId)
     {
         // Get renewal requirements
         $requirements = DB::table('renewal_requirement_tbl')
             ->where('spes_id', $spesId)
             ->first();

         if (!$requirements) {
             return response()->json([
                 'success' => true,
                 'data' => [
                     'status' => 'No Requirements',
                     'total_requirements' => 0,
                     'submitted_requirements' => 0,
                     'due_date' => null,
                     'renewal_folder1' => null,
                     'renewal_folder2' => null,
                     'renewal_folder3' => null,
                     'renewal_folder4' => null,
                 ]
             ], 200);
         }

         // Get folder details
         $folder1 = DB::table('renewal_folder1_tbl')
             ->where('renewal_folder1_id', $requirements->renewal_folder1_id)
             ->first();

         $folder2 = DB::table('renewal_folder2_tbl')
             ->where('renewal_folder2_id', $requirements->renewal_folder2_id)
             ->first();

         $folder3 = DB::table('renewal_folder3_tbl')
             ->where('renewal_folder3_id', $requirements->renewal_folder3_id)
             ->first();

         $folder4 = DB::table('renewal_folder4_tbl')
             ->where('renewal_folder4_id', $requirements->renewal_folder4_id)
             ->first();

         // Calculate completion status
         $totalRequirements = 0;
         $submittedRequirements = 0;

         if ($folder1) {
             $folder1Fields = ['application_form', 'employment_cert', 'school_cert'];
             foreach ($folder1Fields as $field) {
                 $totalRequirements++;
                 if (in_array($folder1->$field, ['Submitted', 'Under Review', 'Approved'])) {
                     $submittedRequirements++;
                 }
             }
         }

         if ($folder2) {
             $folder2Fields = ['1st_sem_regform', '2nd_sem_regform', '1st_sem_cog', '1st_quarter_cog', '1st_quarter_coe'];
             foreach ($folder2Fields as $field) {
                 $totalRequirements++;
                 if (in_array($folder2->$field, ['Submitted', 'Under Review', 'Approved'])) {
                     $submittedRequirements++;
                 }
             }
         }

         if ($folder3) {
             $folder3Fields = ['birth_cert', 'brgy_indigency'];
             foreach ($folder3Fields as $field) {
                 $totalRequirements++;
                 if (in_array($folder3->$field, ['Submitted', 'Under Review', 'Approved'])) {
                     $submittedRequirements++;
                 }
             }
         }

         if ($folder4) {
             $folder4Fields = ['endorsement_renewal', 'application_form', 'coe', 'school_cert', '1st_sem_regform', '2nd_sem_regform', 'brgy_indigency', '1st_sem_cog', '1st_quarter_cog', '1st_quarter_coe', 'birth_cert'];
             foreach ($folder4Fields as $field) {
                 $totalRequirements++;
                 if (in_array($folder4->$field, ['Submitted', 'Under Review', 'Approved'])) {
                     $submittedRequirements++;
                 }
             }
         }

         $status = $submittedRequirements === $totalRequirements && $totalRequirements > 0 ? 'Complete' : 'Incomplete';

         return response()->json([
             'success' => true,
             'data' => [
                 'status' => $status,
                 'total_requirements' => $totalRequirements,
                 'submitted_requirements' => $submittedRequirements,
                 'due_date' => $requirements->due_date,
                 'renewal_folder1' => $folder1,
                 'renewal_folder2' => $folder2,
                 'renewal_folder3' => $folder3,
                 'renewal_folder4' => $folder4,
                 'renewal_folder1_status' => $requirements->renewal_folder1_status,
                 'renewal_folder2_status' => $requirements->renewal_folder2_status,
                 'renewal_folder3_status' => $requirements->renewal_folder3_status,
                 'renewal_folder4_status' => $requirements->renewal_folder4_status,
             ]
         ], 200);
     }

    // ================================================================================================
    // GET EXAM INTERVIEW DETAILS
    // ================================================================================================

     /**
      * Get exam and interview details for current user
      */
     public function getExamInterviewDetails(Request $request)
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

             // Step 1: Get user by email
             $user = DB::table('users')->where('email', $request->email)->first();

             // Step 2: Get scholar_info using user_id
             $scholarInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();

             if (!$scholarInfo) {
                 return response()->json([
                     'success' => false,
                     'message' => 'No scholar info found for this user'
                 ], 404);
             }

             // Step 3: Get current academic year
             $academicYear = DB::table('spes_batch_tbl')
                 ->where('status', 'Ongoing')
                 ->first();

             if (!$academicYear) {
                 return response()->json([
                     'success' => false,
                     'message' => 'No ongoing academic year'
                 ], 404);
             }

             // Step 4: Get application with exam and interview details
             $application = DB::table('spes_new_applicant_tbl')
                 ->leftJoin('spes_exam_tbl', 'spes_new_applicant_tbl.applicant_id', '=', 'spes_exam_tbl.applicant_id')
                 ->leftJoin('spes_interview_tbl', 'spes_new_applicant_tbl.applicant_id', '=', 'spes_interview_tbl.applicant_id')
                 ->select(
                     'spes_new_applicant_tbl.applicant_id',
                     'spes_new_applicant_tbl.status',
                     'spes_new_applicant_tbl.exam_status',
                     'spes_new_applicant_tbl.interview_status',
                     'spes_new_applicant_tbl.classification',
                     'spes_new_applicant_tbl.batch',
                     // Exam details
                     'spes_exam_tbl.examinee',
                     'spes_exam_tbl.exam_batch',
                     'spes_exam_tbl.exam_schedule',
                     'spes_exam_tbl.exam_location',
                     'spes_exam_tbl.exam_building',
                     'spes_exam_tbl.exam_room',
                     'spes_exam_tbl.results as exam_results',
                     // Interview details
                     'spes_interview_tbl.interviewee',
                     'spes_interview_tbl.interview_batch',
                     'spes_interview_tbl.interview_schedule',
                     'spes_interview_tbl.interview_location',
                     'spes_interview_tbl.interview_building',
                     'spes_interview_tbl.interview_room',
                     'spes_interview_tbl.results as interview_results'
                 )
                ->where('spes_info_id', $scholarInfo->spes_info_id)
                ->where('spes_batch_id', $academicYear->spes_batch_id)
                ->first(); // Remove archive filter to include all applications for scholars

             if (!$application) {
                 return response()->json([
                     'success' => false,
                     'message' => 'No application found for current academic year'
                 ], 404);
             }

             return response()->json([
                 'success' => true,
                 'data' => [
                     'application_status' => $application->status,
                     'exam_status' => $application->exam_status,
                     'interview_status' => $application->interview_status,
                     'classification' => $application->classification,
                     'batch' => $application->batch,
                     'exam_details' => [
                         'examinee' => $application->examinee,
                         'exam_batch' => $application->exam_batch,
                         'exam_schedule' => $application->exam_schedule,
                         'exam_location' => $application->exam_location,
                         'exam_building' => $application->exam_building,
                         'exam_room' => $application->exam_room,
                         'results' => $application->exam_results
                     ],
                     'interview_details' => [
                         'interviewee' => $application->interviewee,
                         'interview_batch' => $application->interview_batch,
                         'interview_schedule' => $application->interview_schedule,
                         'interview_location' => $application->interview_location,
                         'interview_building' => $application->interview_building,
                         'interview_room' => $application->interview_room,
                         'results' => $application->interview_results
                     ]
                 ]
             ], 200);

         } catch (\Exception $e) {
             return response()->json([
                 'success' => false,
                 'message' => 'Failed to get exam interview details',
                 'error' => $e->getMessage()
             ], 500);
         }
     }

    // ================================================================================================
    // CHECK EXISTING APPLICATION
    // ================================================================================================

    /**
     * Check if user has existing application
     */
    public function checkExistingApplication(Request $request)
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
            $user = User::where('email', $request->email)->first();

            // Get ongoing SPES batch
            $spesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->first();

            if (!$spesBatch) {
                return response()->json([
                    'success' => true,
                    'has_application' => false,
                    'message' => 'No ongoing SPES batch'
                ], 200);
            }

            // First check if user is already a SPES student
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            if ($spesInfo) {
                $existingSpes = DB::table('spes_tbl')
                    ->where('spes_info_id', $spesInfo->spes_info_id)
                    ->where('status', 'Ongoing')
                    ->first();

                if ($existingSpes) {
                    return response()->json([
                        'success' => true,
                        'has_application' => true,
                        'is_spes' => true,
                        'application_status' => 'SPES',
                        'spes_id' => $existingSpes->spes_id_no,
                        'spes_batch' => $spesBatch->spes_batch,
                        'classification' => DB::table('spes_availment_tbl')
                            ->where('spes_id', $existingSpes->spes_id)
                            ->value('classification'),
                        'spes_status' => $existingSpes->status,
                        'message' => 'Congratulations! You are now part of the SPES program of PESO Bay Laguna. Your SPES ID is ' . $existingSpes->spes_id_no . '. Please log out and log back in to access your SPES dashboard.'
                    ], 200);
                }
            }

            // Check for existing application
            $existingApplication = DB::table('spes_new_applicant_tbl')
                ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->join('spes_exam_tbl', 'spes_new_applicant_tbl.applicant_id', '=', 'spes_exam_tbl.applicant_id')
                ->join('spes_interview_tbl', 'spes_new_applicant_tbl.applicant_id', '=', 'spes_interview_tbl.applicant_id')
                ->select(
                    'spes_new_applicant_tbl.*',
                    'spes_new_applicant_tbl.spes_info_id',
                    'spes_exam_tbl.exam_schedule',
                    'spes_exam_tbl.exam_location',
                    'spes_exam_tbl.results as exam_results',
                    'spes_interview_tbl.interview_schedule',
                    'spes_interview_tbl.interview_location',
                    'spes_interview_tbl.results as interview_results'
                )
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $spesBatch->spes_batch_id)
                ->first();

            if ($existingApplication) {
                // Log for debugging
                \Log::info('Application Status Check', [
                    'status' => $existingApplication->status,
                    'spes_info_id' => $existingApplication->spes_info_id,
                    'spes_batch_id' => $spesBatch->spes_batch_id
                ]);

                // Get requirements status
                $requirements = DB::table('spes_requirement_tbl')
                    ->leftJoin('folder1_tbl', 'spes_requirement_tbl.folder1_id', '=', 'folder1_tbl.folder1_id')
                    ->leftJoin('folder2_tbl', 'spes_requirement_tbl.folder2_id', '=', 'folder2_tbl.folder2_id')
                    ->leftJoin('folder3_tbl', 'spes_requirement_tbl.folder3_id', '=', 'folder3_tbl.folder3_id')
                    ->leftJoin('folder4_tbl', 'spes_requirement_tbl.folder4_id', '=', 'folder4_tbl.folder4_id')
                    ->where('spes_requirement_tbl.applicant_id', $existingApplication->applicant_id)
                    ->select(
                        'spes_requirement_tbl.folder1_status',
                        'spes_requirement_tbl.folder2_status',
                        'spes_requirement_tbl.folder3_status',
                        'spes_requirement_tbl.folder4_status',
                        'spes_requirement_tbl.due_date'
                    )
                    ->first();

                // Get orientation details if approved
                $orientationDetails = null;
                if ($existingApplication->status === 'Approved') {
                    \Log::info('Fetching orientation for approved applicant', [
                        'spes_info_id' => $existingApplication->spes_info_id,
                        'spes_batch_id' => $spesBatch->spes_batch_id
                    ]);

                    $orientation = DB::table('spes_orientation_tbl')
                        ->where('spes_info_id', $existingApplication->spes_info_id)
                        ->where('spes_batch_id', $spesBatch->spes_batch_id)
                        ->first();

                    \Log::info('Orientation query result', [
                        'found' => $orientation ? 'yes' : 'no',
                        'data' => $orientation
                    ]);

                    if ($orientation) {
                        $orientationDetails = [
                            'has_schedule' => true,
                            'schedule' => $orientation->orientation_schedule,
                            'location' => $orientation->orientation_location,
                            'building' => $orientation->orientation_building,
                            'room' => $orientation->orientation_room,
                            'district' => $orientation->district,
                            'status' => $orientation->results,
                        ];
                    } else {
                        $orientationDetails = [
                            'has_schedule' => false,
                            'message' => 'No orientation schedule yet. Please wait for further announcements.',
                        ];
                    }
                }

                return response()->json([
                    'success' => true,
                    'has_application' => true,
                    'application_status' => $existingApplication->status,
                    'exam_status' => $existingApplication->exam_status,
                    'interview_status' => $existingApplication->interview_status,
                    'requirement_status' => $existingApplication->requirement_status,
                    'classification' => $existingApplication->classification,
                    'batch' => $existingApplication->batch,
                    'district' => $existingApplication->district,
                    'spes_batch' => $spesBatch->spes_batch,
                    'exam_details' => [
                        'schedule' => $existingApplication->exam_schedule,
                        'location' => $existingApplication->exam_location,
                        'results' => $existingApplication->exam_results,
                    ],
                    'interview_details' => [
                        'schedule' => $existingApplication->interview_schedule,
                        'location' => $existingApplication->interview_location,
                        'results' => $existingApplication->interview_results,
                    ],
                    'requirements' => $requirements ? [
                        'folder1_status' => $requirements->folder1_status,
                        'folder2_status' => $requirements->folder2_status,
                        'folder3_status' => $requirements->folder3_status,
                        'folder4_status' => $requirements->folder4_status,
                        'due_date' => $requirements->due_date,
                    ] : null,
                    'orientation_details' => $orientationDetails,
                    'submitted_at' => $existingApplication->created_at,
                    'message' => 'You have already submitted an application for this SPES batch. We will verify your application and notify you of any updates.'
                ], 200);
            } else {
                return response()->json([
                    'success' => true,
                    'has_application' => false,
                    'spes_batch' => $spesBatch->spes_batch,
                    'message' => 'You can submit a new application for this SPES batch.'
                ], 200);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check application status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // PASSWORD RESET
    // ================================================================================================

    /**
     * Send password reset link to user's email (Mobile)
     */
    public function sendPasswordResetLink(Request $request)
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

            // Check if user exists and is active
            $user = User::where('email', $request->email)
                ->where('status', 'Active')
                ->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active account found with this email address'
                ], 404);
            }

            $status = Password::sendResetLink(['email' => $request->email]);
            $sentStatus = defined(Password::class . '::RESET_LINK_SENT')
                ? constant(Password::class . '::RESET_LINK_SENT')
                : 'passwords.sent';

            if ($status !== $sentStatus) {
                return response()->json([
                    'success' => false,
                    'message' => __($status),
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Password reset link sent. Please check your email.',
                'email' => $request->email,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send password reset link',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset user password (Mobile)
     */
    public function resetPassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'token' => 'required|string',
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'max:20',
                    'regex:/[a-z]/',
                    'regex:/[A-Z]/',
                    'regex:/[0-9]/',
                    'regex:/[\W_]/',
                ],
                'password_confirmation' => 'required|same:password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user, string $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                    ])->setRememberToken(Str::random(60));

                    $user->save();

                    event(new PasswordReset($user));
                }
            );

            $resetStatus = defined(Password::class . '::PASSWORD_RESET')
                ? constant(Password::class . '::PASSWORD_RESET')
                : 'passwords.reset';

            if ($status !== $resetStatus) {
                return response()->json([
                    'success' => false,
                    'message' => __($status),
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Password has been reset successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reset password',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // HELPER METHODS
    // ================================================================================================

    /**
     * Create default requirements for an applicant
     */
    private function createDefaultRequirements($applicantId)
    {
        DB::transaction(function () use ($applicantId) {
            $folder1Id = DB::table('folder1_tbl')->insertGetId([
                'application_form' => 'Not Submitted',
                'employment_cert' => 'Not Submitted',
                'school_cert' => 'Not Submitted',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $folder2Id = DB::table('folder2_tbl')->insertGetId([
                '1st_sem_regform' => 'Not Submitted',
                '2nd_sem_regform' => 'Not Submitted',
                '1st_sem_cog' => 'Not Submitted',
                '1st_quarter_cog' => 'Not Submitted',
                '1st_quarter_coe' => 'Not Submitted',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $folder3Id = DB::table('folder3_tbl')->insertGetId([
                'brgy_indigency' => 'Not Submitted',
                'birth_cert' => 'Not Submitted',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $folder4Id = DB::table('folder4_tbl')->insertGetId([
                'application_form' => 'Not Submitted',
                'coe' => 'Not Submitted',
                'school_cert' => 'Not Submitted',
                '1st_sem_regform' => 'Not Submitted',
                '2nd_sem_regform' => 'Not Submitted',
                '1st_sem_cog' => 'Not Submitted',
                'brgy_indigency' => 'Not Submitted',
                '1st_quarter_cog' => 'Not Submitted',
                '1st_quarter_coe' => 'Not Submitted',
                'birth_cert' => 'Not Submitted',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Create requirements record
            DB::table('spes_requirement_tbl')->insert([
                'applicant_id' => $applicantId,
                'folder1_id' => $folder1Id,
                'folder1_status' => 'Incomplete',
                'folder2_id' => $folder2Id,
                'folder2_status' => 'Incomplete',
                'folder3_id' => $folder3Id,
                'folder3_status' => 'Incomplete',
                'folder4_id' => $folder4Id,
                'folder4_status' => 'Incomplete',
                'due_date' => now()->addMonths(1),
                'created_at' => now(),
                'updated_at' => now()
            ]);
        });
    }

    /**
     * Create notifications for all Admin users
     */
    private function notifyAdmins($title, $message, $type)
    {
        try {
            // Get all admin users
            $adminUsers = DB::table('users')
                ->where('role', 'Admin')
                ->where('status', 'Active')
                ->pluck('user_id')
                ->toArray();

            if (empty($adminUsers)) {
                return;
            }

            $notifications = [];
            foreach ($adminUsers as $userId) {
                $notifications[] = [
                    'user_id' => $userId,
                    'title' => $title,
                    'message' => $message,
                    'type' => $type,
                    'is_read' => false,
                    'read_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!empty($notifications)) {
                DB::table('notification_tbl')->insert($notifications);
            }
        } catch (\Exception $e) {
            // Silent fail - don't interrupt the main action if notification creation fails
        }
    }

    /**
     * Create notification for a specific user
     */
    private function createNotification($userId, $title, $message, $type)
    {
        try {
            DB::table('notification_tbl')->insert([
                'user_id' => $userId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Silent fail - don't interrupt the main action if notification creation fails
        }
    }

}
