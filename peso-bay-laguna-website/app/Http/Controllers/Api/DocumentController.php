<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Settings;
use Barryvdh\DomPDF\Facade\Pdf;

class DocumentController extends Controller
{
    /**
     * Get current SPES batch dates for validation
     */
    public function getCurrentBatchDates(Request $request)
    {
        try {
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'No ongoing academic year found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'start_date' => $academicYear->start_date,
                    'end_date' => $academicYear->end_date,
                    'spes_batch' => $academicYear->spes_batch
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to get batch dates: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get batch dates',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate and download Certificate of Employment via Flask DOCX renderer.
     * Uses applicant data to fill {{ fullname }} and {{ municipality }} (MUNICIPALITY PROVINCE).
     * Accepts optional start_date and end_date.
     */
    public function downloadCertificateOfEmploymentPdfDocxFlask(Request $request)
    {
        try {
            // Make email optional: if provided, we'll personalize; otherwise use defaults
            $validator = Validator::make($request->all(), [
                'email' => 'nullable|email',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid parameters',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');
            $manualFullname = $request->input('fullname');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            // Format dates if provided (e.g., "October 20, 2025")
            $formattedStartDate = $startDate ? Carbon::parse($startDate)->format('F d, Y') : '';
            $formattedEndDate = $endDate ? Carbon::parse($endDate)->format('F d, Y') : '';

            $user = null;
            if (!empty($email)) {
                $user = DB::table('users')->where('email', $email)->first();
                if (!$user) {
                    // If email was provided but user not found, still proceed with defaults
                    Log::warning('COE PDF requested with email but user not found: ' . $email);
                }
            }

            // Get current SPES batch (optional context, not strictly required)
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            // Validate dates against batch if provided and batch exists (backend validation)
            if ($academicYear && ($startDate || $endDate)) {
                $batchStart = Carbon::parse($academicYear->start_date);
                $batchEnd = Carbon::parse($academicYear->end_date);
                // We can add logic here to reject if dates are outside batch, or just proceed.
                // Given the user asked for validation, frontend should handle the UI, backend can optionally enforce.
            }

            // Gather personal and address info EXACTLY like Application Form joins
            $dataRow = null;
            if ($user && $academicYear) {
                $dataRow = DB::table('spes_new_applicant_tbl')
                    ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                    ->join('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->join('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                    ->join('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                    ->select([
                        'personal_info_tbl.firstname',
                        'personal_info_tbl.middle',
                        'personal_info_tbl.lastname',
                        'personal_info_tbl.suffix',
                        'email_tbl.email',
                        'contact_tbl.phone',
                        'address_tbl.municipality',
                        'address_tbl.province',
                    ])
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                    ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                    ->first();
            }

            // Build nested data expected by Flask normalization
            // Build nested data expected by Flask normalization
            if ($dataRow) {
                // Build fullname like Application Form: firstname + middle + lastname + (suffix unless 'None')
                $suffix = ($dataRow->suffix ?? '') === 'None' ? '' : ($dataRow->suffix ?? '');
                $fullName = trim(implode(' ', array_filter([
                    $dataRow->firstname ?? '',
                    $dataRow->middle ?? '',
                    $dataRow->lastname ?? '',
                    $suffix,
                ])));

                $municipality = trim(($dataRow->municipality ?? '') . ' ' . ($dataRow->province ?? ''));
                if ($municipality === '') {
                    $municipality = 'Bay Laguna';
                }

            // Build nested structure like Application Form so Flask normalizer can compute aliases
            $formattedData = [
                'personal' => [
                    'firstName' => $dataRow->firstname ?? ($user->firstname ?? ''),
                    'middleName' => $dataRow->middle ?? '',
                    'lastName' => $dataRow->lastname ?? ($user->lastname ?? ''),
                    'suffix' => ($dataRow->suffix ?? ''),
                ],
                'contact' => [
                    'municipality' => $dataRow->municipality ?? 'Bay Laguna',
                    'province' => $dataRow->province ?? '',
                ],
                // Top-level aliases used by the COE template
                'fullname' => $fullName,
                'municipality' => $municipality,
                'startdate' => $formattedStartDate,
                'enddate' => $formattedEndDate,
            ];
            } elseif ($user) {
                // Email exists but application/personal info missing: use basic user profile
                $displayName = $manualFullname ?? trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));
                $formattedData = [
                    'personal' => [
                        'firstName' => $user->firstname ?? '',
                        'middleName' => '',
                        'lastName' => $user->lastname ?? '',
                        'suffix' => '',
                    ],
                    'contact' => [
                        'municipality' => 'Bay',
                        'province' => 'Laguna',
                    ],
                    'fullname' => $displayName,
                    'municipality' => 'Bay Laguna',
                    'startdate' => $formattedStartDate,
                    'enddate' => $formattedEndDate,
                ];
            } else {
                $formattedData = [
                    'personal' => [
                        'firstName' => $manualFullname ?? '',
                        'middleName' => '',
                        'lastName' => '',
                        'suffix' => '',
                    ],
                    'contact' => [
                        'municipality' => 'Bay',
                        'province' => 'Laguna',
                    ],
                    'fullname' => $manualFullname ?? '',
                    'municipality' => 'Bay Laguna',
                    'startdate' => $formattedStartDate,
                    'enddate' => $formattedEndDate,
                ];
            }

            $now = Carbon::now();
            $day = (string) $now->day;
            $month = $now->format('F');
            $year = (string) $now->year;
            $formattedData['day'] = $day;
            $formattedData['month'] = $month;
            $formattedData['year'] = $year;

            // Send to Flask for DOCX→PDF rendering
            $payload = [
                'template' => 'CERTIFICATE-OF-EMPLOYMENT.docx',
                'data' => $formattedData,
                'filename' => 'Certificate-of-Employment.pdf',
                'download' => true,
            ];

            // Optional debug: return the payload instead of rendering
            // Use ?debug=1 to inspect what will be sent to Flask
            if ($request->boolean('debug')) {
                Log::info('COE debug payload', [
                    'fullname' => $formattedData['fullname'] ?? null,
                    'municipality' => $formattedData['municipality'] ?? null,
                    'startdate' => $formattedData['startdate'] ?? null,
                    'enddate' => $formattedData['enddate'] ?? null,
                    'data' => $formattedData,
                    'raw_user' => $user ? (array) $user : null,
                    'raw_dataRow' => isset($dataRow) && $dataRow ? (array) $dataRow : null,
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'Debug payload for COE rendering',
                    'payload' => $payload,
                    'raw_user' => $user ? (array) $user : null,
                    'raw_dataRow' => isset($dataRow) && $dataRow ? (array) $dataRow : null,
                ], 200);
            }

            $response = $this->postToFlaskRender($request, $payload);
            if (!$response->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Flask rendering failed',
                    'error' => $response->json('error') ?? $response->body(),
                ], 500);
            }

            $pdfBytes = $response->body();
            return Response::make($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Certificate-of-Employment.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);

        } catch (\Exception $e) {
            Log::error('Flask COE DOCX render failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Certificate of Employment via Flask',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    /**
     * Generate and download SPES Endorsement Renewal via Flask DOCX renderer.
     */
    public function downloadEndorsementRenewalPdfDocxFlask(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'nullable|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid parameters',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');
            $user = null;
            if (!empty($email)) {
                $user = DB::table('users')->where('email', $email)->first();
            }

            // Get current SPES batch
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            // Fetch data using the same robust strategy as other documents
            $dataRow = null;
            if ($user && $academicYear) {
                 // 1. Try spes_new_applicant_tbl (current application)
                $dataRow = DB::table('spes_new_applicant_tbl')
                    ->leftJoin('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                    ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->leftJoin('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                    ->leftJoin('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                    ->select([
                        'personal_info_tbl.firstname',
                        'personal_info_tbl.middle',
                        'personal_info_tbl.lastname',
                        'personal_info_tbl.suffix',
                        'address_tbl.barangay',
                        'address_tbl.municipality',
                        'address_tbl.province',
                        'email_tbl.email',
                        'contact_tbl.phone',
                    ])
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                    ->first();

                // 2. Fallback: Try spes_info_tbl directly (maybe previous scholar renewing)
                if (!$dataRow) {
                    $dataRow = DB::table('spes_info_tbl')
                        ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                        ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                        ->leftJoin('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                        ->leftJoin('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                         ->select([
                            'personal_info_tbl.firstname',
                            'personal_info_tbl.middle',
                            'personal_info_tbl.lastname',
                            'personal_info_tbl.suffix',
                            'address_tbl.barangay',
                            'address_tbl.municipality',
                            'address_tbl.province',
                            'email_tbl.email',
                            'contact_tbl.phone',
                        ])
                        ->where('spes_info_tbl.user_id', $user->user_id)
                        ->orderBy('spes_info_tbl.created_at', 'desc')
                        ->first();
                }
            }

            // Build formatted data in the nested structure expected by Flask service.py
            if ($dataRow) {
                $formattedData = [
                    'personal' => [
                        'firstName' => $dataRow->firstname ?? '',
                        'middleName' => $dataRow->middle ?? '',
                        'lastName' => $dataRow->lastname ?? '',
                        'suffix' => ($dataRow->suffix ?? 'None') === 'None' ? '' : ($dataRow->suffix ?? ''),
                    ],
                    'contact' => [
                        'barangay' => $dataRow->barangay ?? '',
                        'municipality' => $dataRow->municipality ?? '',
                        'province' => $dataRow->province ?? '',
                        'email' => $dataRow->email ?? ($user->email ?? ''),
                        'phone' => $dataRow->phone ?? '',
                    ],
                    // Add flat fields just in case, though Flask normalizer prioritizes the structure above
                    'fullname' => trim(implode(' ', array_filter([
                        $dataRow->firstname ?? '',
                        $dataRow->middle ?? '',
                        $dataRow->lastname ?? '',
                        ($dataRow->suffix ?? 'None') === 'None' ? '' : ($dataRow->suffix ?? '')
                    ]))),
                    'brgy' => $dataRow->barangay ?? '',
                ];
            } elseif ($user) {
                // Fallback if no application data found but user exists
                $formattedData = [
                    'personal' => [
                        'firstName' => $user->firstname ?? '',
                        'lastName' => $user->lastname ?? '',
                    ],
                    'contact' => [
                        'barangay' => 'Bay', // Default assumption or empty
                        'municipality' => 'Bay',
                        'province' => 'Laguna',
                        'email' => $user->email ?? '',
                    ],
                    'fullname' => trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? '')),
                    'brgy' => 'Bay',
                ];
            } else {
                 $formattedData = [
                    'personal' => [],
                    'contact' => [],
                    'fullname' => '',
                    'brgy' => '',
                ];
            }

            $payload = [
                'template' => 'SPES-PROVL.-ENDORSEMENT-RENEWAL-2025.docx',
                'data' => $formattedData,
                'filename' => 'SPES-Endorsement-Renewal.pdf',
                'download' => true,
            ];

            $response = $this->postToFlaskRender($request, $payload);
            if (!$response->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Flask rendering failed',
                    'error' => $response->json('error') ?? $response->body(),
                ], 500);
            }

            $pdfBytes = $response->body();
            return Response::make($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="SPES-Endorsement-Renewal.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);

        } catch (\Exception $e) {
            Log::error('Flask Endorsement Renewal render failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Endorsement Renewal via Flask',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate and download SPES Application Form via Flask DOCX renderer (docxtpl + Word/LibreOffice).
     * Preserves the original government form layout.
     */
    public function downloadApplicationFormPdfDocxFlask(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required and must be valid',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');

            // Get user
            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found'], 404);
            }

            // Get current SPES batch (ongoing)
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json(['success' => false, 'message' => 'No ongoing academic year'], 404);
            }

            // Gather complete application data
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
                    'personal_info_tbl.firstname',
                    'personal_info_tbl.middle',
                    'personal_info_tbl.lastname',
                    'personal_info_tbl.suffix',
                    'personal_info_tbl.sex',
                    'personal_info_tbl.birthdate',
                    'personal_info_tbl.birthplace',
                    'personal_info_tbl.citizenship',
                    'personal_info_tbl.civil_status',

                    'email_tbl.email',
                    'contact_tbl.phone',
                    'address_tbl.house_no',
                    'address_tbl.barangay',
                    'address_tbl.municipality',
                    'address_tbl.province',
                    'address_tbl.postal_code',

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

                    'gsis_tbl.firstname as gsis_firstname',
                    'gsis_tbl.middle as gsis_middle',
                    'gsis_tbl.lastname as gsis_lastname',
                    'gsis_tbl.suffix as gsis_suffix',
                    'gsis_tbl.relationship',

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

                    'skills_tbl.skill',
                    'socmed_tbl.socmed_name',
                    'spes_new_applicant_tbl.classification',
                ])
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if (!$applicationData) {
                $fallbackData = DB::table('spes_tbl')
                    ->leftJoin('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                    ->leftJoin('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
                    ->leftJoin('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
                    ->leftJoin('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
                    ->leftJoin('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
                    ->leftJoin('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                    ->leftJoin('elementary_info_tbl', 'education_info_tbl.elementary_id', '=', 'elementary_info_tbl.elementary_id')
                    ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                    ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                    ->leftJoin('techvoc_info_tbl', 'education_info_tbl.techvoc_id', '=', 'techvoc_info_tbl.techvoc_id')
                    ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->leftJoin('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                    ->leftJoin('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                    ->leftJoin('skills_tbl', 'spes_info_tbl.spes_info_id', '=', 'skills_tbl.spes_info_id')
                    ->leftJoin('socmed_tbl', 'spes_info_tbl.spes_info_id', '=', 'socmed_tbl.spes_info_id')
                    ->select([
                        'personal_info_tbl.firstname',
                        'personal_info_tbl.middle',
                        'personal_info_tbl.lastname',
                        'personal_info_tbl.suffix',
                        'personal_info_tbl.sex',
                        'personal_info_tbl.civil_status',
                        'personal_info_tbl.birthdate',
                        'personal_info_tbl.birthplace',
                        'personal_info_tbl.citizenship',
                        'email_tbl.email',
                        'contact_tbl.phone',
                        'address_tbl.house_no',
                        'address_tbl.barangay',
                        'address_tbl.municipality',
                        'address_tbl.province',
                        'address_tbl.postal_code',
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
                        'gsis_tbl.firstname as gsis_firstname',
                        'gsis_tbl.middle as gsis_middle',
                        'gsis_tbl.lastname as gsis_lastname',
                        'gsis_tbl.suffix as gsis_suffix',
                        'gsis_tbl.relationship',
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
                        'skills_tbl.skill',
                        'socmed_tbl.socmed_name',
                        'socmed_tbl.socmed',
                    ])
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->first();

                if ($fallbackData) {
                    $gsisSuffix = ($fallbackData->gsis_suffix ?? '') === 'None' ? '' : ($fallbackData->gsis_suffix ?? '');
                    $gsisMiddleRaw = $fallbackData->gsis_middle ?? '';
                    $gsisMiddle = strtolower($gsisMiddleRaw) === 'none' ? '' : $gsisMiddleRaw;
                    $gsisMiddleInitial = $gsisMiddle !== '' ? strtoupper(substr(trim($gsisMiddle), 0, 1)) . '.' : '';
                    $gsisFullName = trim(implode(' ', array_filter([
                        $fallbackData->gsis_firstname ?? '',
                        $gsisMiddleInitial,
                        $fallbackData->gsis_lastname ?? '',
                        $gsisSuffix,
                    ])));

                    $formattedData = [
                        'personal' => [
                            'firstName' => $fallbackData->firstname ?? '',
                            'middleName' => $fallbackData->middle ?? '',
                            'lastName' => $fallbackData->lastname ?? '',
                            'suffix' => $fallbackData->suffix ?? '',
                            'sex' => $fallbackData->sex ?? '',
                            'birthdate' => $fallbackData->birthdate ?? '',
                            'civilStatus' => $fallbackData->civil_status ?? '',
                            'birthplace' => $fallbackData->birthplace ?? '',
                            'citizenship' => $fallbackData->citizenship ?? '',
                        ],
                        'contact' => [
                            'email' => $fallbackData->email ?? '',
                            'phone' => $fallbackData->phone ?? '',
                            'address' => $fallbackData->house_no ?? '',
                            'barangay' => $fallbackData->barangay ?? '',
                            'municipality' => $fallbackData->municipality ?? '',
                            'province' => $fallbackData->province ?? '',
                            'postalCode' => $fallbackData->postal_code ?? '',
                        ],
                        'family' => [
                            'gsisName' => $gsisFullName,
                            'gsisRelationship' => $fallbackData->relationship ?? '',
                            'motherFirstName' => $fallbackData->mother_firstname ?? '',
                            'motherMiddleName' => $fallbackData->mother_middle ?? '',
                            'motherLastName' => $fallbackData->mother_lastname ?? '',
                            'motherSuffix' => ($fallbackData->mother_suffix ?? '') === '' ? '' : $fallbackData->mother_suffix,
                            'motherOccupation' => $fallbackData->mother_occupation ?? '',
                            'motherContact' => $fallbackData->mother_contact ?? '',
                            'fatherFirstName' => $fallbackData->father_firstname ?? '',
                            'fatherMiddleName' => $fallbackData->father_middle ?? '',
                            'fatherLastName' => $fallbackData->father_lastname ?? '',
                            'fatherSuffix' => ($fallbackData->father_suffix ?? '') === '' ? '' : $fallbackData->father_suffix,
                            'fatherOccupation' => $fallbackData->father_occupation ?? '',
                            'fatherContact' => $fallbackData->father_contact ?? '',
                        ],
                        'education' => [
                            'elementary' => [
                                'school' => $fallbackData->elementary_school,
                                'degree' => $fallbackData->elementary_degree,
                                'yearLevel' => $fallbackData->elementary_year_lvl,
                                'dateAttended' => $fallbackData->elementary_date_attended,
                            ],
                            'secondary' => [
                                'school' => $fallbackData->secondary_school,
                                'degree' => $fallbackData->secondary_degree,
                                'yearLevel' => $fallbackData->secondary_year_lvl,
                                'dateAttended' => $fallbackData->secondary_date_attended,
                            ],
                            'tertiary' => [
                                'school' => $fallbackData->tertiary_school,
                                'degree' => $fallbackData->tertiary_degree,
                                'yearLevel' => $fallbackData->tertiary_year_lvl,
                                'dateAttended' => $fallbackData->tertiary_date_attended,
                            ],
                            'techvoc' => [
                                'school' => $fallbackData->techvoc_school,
                                'degree' => $fallbackData->techvoc_degree,
                                'yearLevel' => $fallbackData->techvoc_year_lvl,
                                'dateAttended' => $fallbackData->techvoc_date_attended,
                            ],
                        ],
                        'other' => [
                            'skills' => $fallbackData->skill,
                            'socialMedia' => $fallbackData->socmed_name,
                            'socmed' => $fallbackData->socmed ?? '',
                            'classification' => 'Scholar',
                            'spesBatch' => $academicYear->spes_batch,
                        ]
                    ];
                } else {
                    $formattedData = [
                        'personal' => [
                            'firstName' => $user->firstname ?? '',
                            'middleName' => '',
                            'lastName' => $user->lastname ?? '',
                            'suffix' => '',
                        ],
                        'contact' => [
                            'email' => $user->email ?? '',
                            'municipality' => 'Bay',
                            'province' => 'Laguna',
                        ],
                        'other' => [
                            'classification' => 'Scholar',
                            'spesBatch' => $academicYear->spes_batch,
                        ],
                    ];
                }
            } else {
                $gsisSuffix = ($applicationData->gsis_suffix ?? '') === 'None' ? '' : ($applicationData->gsis_suffix ?? '');
                $gsisFullName = trim(implode(' ', array_filter([
                    $applicationData->gsis_firstname ?? '',
                    $applicationData->gsis_middle ?? '',
                    $applicationData->gsis_lastname ?? '',
                    $gsisSuffix,
                ])));

                $formattedData = [
                    'personal' => [
                        'firstName' => $applicationData->firstname ?? '',
                        'middleName' => $applicationData->middle ?? '',
                        'lastName' => $applicationData->lastname ?? '',
                        'suffix' => $applicationData->suffix ?? '',
                        'sex' => $applicationData->sex ?? '',
                        'birthdate' => $applicationData->birthdate ?? '',
                        'civilStatus' => $applicationData->civil_status ?? '',
                        'birthplace' => $applicationData->birthplace ?? '',
                        'citizenship' => $applicationData->citizenship ?? '',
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
                        'motherFirstName' => $applicationData->mother_firstname ?? '',
                        'motherMiddleName' => $applicationData->mother_middle ?? '',
                        'motherLastName' => $applicationData->mother_lastname ?? '',
                        'motherSuffix' => ($applicationData->mother_suffix ?? '') === '' ? '' : $applicationData->mother_suffix,
                        'motherOccupation' => $applicationData->mother_occupation ?? '',
                        'motherContact' => $applicationData->mother_contact ?? '',
                        'fatherFirstName' => $applicationData->father_firstname ?? '',
                        'fatherMiddleName' => $applicationData->father_middle ?? '',
                        'fatherLastName' => $applicationData->father_lastname ?? '',
                        'fatherSuffix' => ($applicationData->father_suffix ?? '') === '' ? '' : $applicationData->father_suffix,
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
                        'socmed' => $applicationData->socmed ?? '',
                        'classification' => $applicationData->classification,
                        'spesBatch' => $academicYear->spes_batch,
                    ]
                ];
            }

            // Send to Flask for DOCX→PDF rendering
            $payload = [
                'template' => 'APPLICATION-FORM-SPES-FORM-2.docx',
                'data' => $formattedData,
                'filename' => 'SPES-Application-Form.pdf',
                'download' => true,
            ];

            $response = $this->postToFlaskRender($request, $payload, true);
            if (!$response->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Flask rendering failed',
                    'error' => $response->json('error') ?? $response->body(),
                ], 500);
            }

            $psr = $response->toPsrResponse();
            $stream = $psr->getBody();

            return response()->stream(function () use ($stream) {
                while (!$stream->eof()) {
                    echo $stream->read(8192);
                }
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="SPES-Application-Form.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);

        } catch (\Exception $e) {
            Log::error('Flask DOCX render failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate application form via Flask',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    /**
     * Generate and download filled SPES Application Form as PDF using Laravel only
     */
    public function downloadFilledApplicationFormPdf(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required and must be valid',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');

            // Get user
            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found'], 404);
            }

            // Get current SPES batch (ongoing)
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json(['success' => false, 'message' => 'No ongoing academic year'], 404);
            }

            // Gather complete application data (use left joins to avoid blocking when some tables are empty)
            $applicationData = DB::table('spes_new_applicant_tbl')
                ->leftJoin('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                ->leftJoin('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
                ->leftJoin('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
                ->leftJoin('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
                ->leftJoin('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
                ->leftJoin('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                ->leftJoin('elementary_info_tbl', 'education_info_tbl.elementary_id', '=', 'elementary_info_tbl.elementary_id')
                ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                ->leftJoin('techvoc_info_tbl', 'education_info_tbl.techvoc_id', '=', 'techvoc_info_tbl.techvoc_id')
                ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                ->leftJoin('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                ->leftJoin('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                ->leftJoin('skills_tbl', 'spes_info_tbl.spes_info_id', '=', 'skills_tbl.spes_info_id')
                ->leftJoin('socmed_tbl', 'spes_info_tbl.spes_info_id', '=', 'socmed_tbl.spes_info_id')
                ->select([
                    'personal_info_tbl.firstname',
                    'personal_info_tbl.middle',
                    'personal_info_tbl.lastname',
                    'personal_info_tbl.suffix',
                    'personal_info_tbl.birthdate',
                    'personal_info_tbl.birthplace',
                    'personal_info_tbl.citizenship',

                    'email_tbl.email',
                    'contact_tbl.phone',
                    'address_tbl.house_no',
                    'address_tbl.barangay',
                    'address_tbl.municipality',
                    'address_tbl.province',
                    'address_tbl.postal_code',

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

                    'gsis_tbl.firstname as gsis_firstname',
                    'gsis_tbl.middle as gsis_middle',
                    'gsis_tbl.lastname as gsis_lastname',
                    'gsis_tbl.suffix as gsis_suffix',
                    'gsis_tbl.relationship',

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

                    'skills_tbl.skill',
                    'socmed_tbl.socmed_name',
                    'socmed_tbl.socmed',
                ])
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if (!$applicationData) {
                return response()->json(['success' => false, 'message' => 'No application found'], 404);
            }

            // Build placeholders for DOCX template
            $birthdate = $applicationData->birthdate ? Carbon::parse($applicationData->birthdate)->format('m/d/Y') : '';
            $presentAddress = $this->joinAddress([
                $applicationData->house_no ?? null,
                $applicationData->barangay ?? null,
                $applicationData->municipality ?? null,
                $applicationData->province ?? null,
                $applicationData->postal_code ?? null,
            ]);

            $fatherSuffix = strtolower($applicationData->father_suffix ?? '') === 'none' ? '' : ($applicationData->father_suffix ?? '');
            $motherSuffix = strtolower($applicationData->mother_suffix ?? '') === 'none' ? '' : ($applicationData->mother_suffix ?? '');
            $fatherFullName = trim(implode(' ', array_filter([
                $applicationData->father_firstname ?? '',
                $applicationData->father_middle ?? '',
                $applicationData->father_lastname ?? '',
                $fatherSuffix,
            ])));
            $motherFullName = trim(implode(' ', array_filter([
                $applicationData->mother_firstname ?? '',
                $applicationData->mother_middle ?? '',
                $applicationData->mother_lastname ?? '',
                $motherSuffix,
            ])));

            // Build GSIS beneficiary full name from individual columns
            $gsisSuffix = ($applicationData->gsis_suffix ?? '') === 'None' ? '' : ($applicationData->gsis_suffix ?? '');
            $gsisFullName = trim(implode(' ', array_filter([
                $applicationData->gsis_firstname ?? '',
                $applicationData->gsis_middle ?? '',
                $applicationData->gsis_lastname ?? '',
                $gsisSuffix,
            ])));

            $placeholders = [
                'firstname' => trim(($applicationData->firstname ?? '') . ' ' . (($applicationData->suffix ?? '') ?: '')),
                'middlename' => $applicationData->middle ?? '',
                'lastname' => $applicationData->lastname ?? '',
                'gsis_beneficiary' => trim($gsisFullName . (isset($applicationData->relationship) ? ' ' . $applicationData->relationship : '')),
                'birthdate' => $birthdate,
                'birthplace' => $applicationData->birthplace ?? '',
                'citizenship' => $applicationData->citizenship ?? '',
                'phone' => $applicationData->phone ?? '',
                'email' => $applicationData->email ?? '',
                'socmed' => trim(($applicationData->socmed_name ?? '') . ' ' . ($applicationData->socmed ?? '')),
                'present_address' => $presentAddress,
                'permanent_address' => $presentAddress,
                'father_name' => trim($fatherFullName . (($applicationData->father_contact ?? '') ? (' ' . $applicationData->father_contact) : '')),
                'father_occupation' => $applicationData->father_occupation ?? '',
                'mother_name' => trim($motherFullName . (($applicationData->mother_contact ?? '') ? (' ' . $applicationData->mother_contact) : '')),
                'mother_occupation' => $applicationData->mother_occupation ?? '',
                'elementary' => $applicationData->elementary_school ?? '',
                'elem_degree' => $applicationData->elementary_degree ?? '',
                'elem_lvl' => $applicationData->elementary_year_lvl ?? '',
                'elem_date' => $applicationData->elementary_date_attended ?? '',
                'secondary' => $applicationData->secondary_school ?? '',
                'sec_degree' => $applicationData->secondary_degree ?? '',
                'sec_lvl' => $applicationData->secondary_year_lvl ?? '',
                'sec_date' => $applicationData->secondary_date_attended ?? '',
                'tertiary' => $applicationData->tertiary_school ?? '',
                'tert_degree' => $applicationData->tertiary_degree ?? '',
                'tert_lvl' => $applicationData->tertiary_year_lvl ?? '',
                'tert_date' => $applicationData->tertiary_date_attended ?? '',
                'techvoc' => $applicationData->techvoc_school ?? '',
                'tv_degree' => $applicationData->techvoc_degree ?? '',
                'tv_lvl' => $applicationData->techvoc_year_lvl ?? '',
                'tv_date' => $applicationData->techvoc_date_attended ?? '',
                'skills' => $applicationData->skill ?? '',
            ];

            // Resolve template path
            $relativeTemplate = 'documents/APPLICATION-FORM-SPES-FORM-2.docx';
            $templatePath = $this->resolveDocumentPath($relativeTemplate);
            if (!$templatePath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template not found',
                    'error' => 'APPLICATION-FORM-SPES-FORM-2.docx is missing'
                ], 404);
            }

            // Prepare a working copy of the template and convert {{key}} -> ${key}
            $workingDocx = $this->makeLaravelCompatibleTemplate($templatePath, array_keys($placeholders));

            // Fill placeholders using PhpWord TemplateProcessor
            $processor = new TemplateProcessor($workingDocx);
            foreach ($placeholders as $key => $value) {
                $processor->setValue($key, $value ?? '');
            }

            $tmpDir = storage_path('app/tmp');
            if (!is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }

            $filledDocx = $tmpDir . '/SPES_Application_Filled_' . uniqid() . '.docx';
            $processor->saveAs($filledDocx);

            // Convert to PDF using PhpWord's PDF renderer (TCPDF)
            Settings::setPdfRendererName(Settings::PDF_RENDERER_TCPDF);
            Settings::setPdfRendererPath(base_path('vendor/tecnickcom/tcpdf'));

            $phpWord = IOFactory::load($filledDocx, 'Word2007');
            $pdfPath = $tmpDir . '/SPES_Application_' . uniqid() . '.pdf';
            $pdfWriter = IOFactory::createWriter($phpWord, 'PDF');
            $pdfWriter->save($pdfPath);

            $pdfBytes = file_get_contents($pdfPath);
            return Response::make($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="SPES-Application-Form.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);

        } catch (\Throwable $e) {
            Log::error('Failed to generate filled application PDF (Laravel): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate PDF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate and download filled SPES Application Form as PDF using HTML + Dompdf
     */
    public function downloadApplicationFormPdfHtml(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required and must be valid',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');

            // Get user
            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found'], 404);
            }

            // Get current SPES batch (ongoing)
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json(['success' => false, 'message' => 'No ongoing academic year'], 404);
            }

            // Gather application data (left joins)
            $applicationData = DB::table('spes_new_applicant_tbl')
                ->leftJoin('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                ->leftJoin('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
                ->leftJoin('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
                ->leftJoin('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
                ->leftJoin('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
                ->leftJoin('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                ->leftJoin('elementary_info_tbl', 'education_info_tbl.elementary_id', '=', 'elementary_info_tbl.elementary_id')
                ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                ->leftJoin('techvoc_info_tbl', 'education_info_tbl.techvoc_id', '=', 'techvoc_info_tbl.techvoc_id')
                ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                ->leftJoin('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
                ->leftJoin('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
                ->leftJoin('skills_tbl', 'spes_info_tbl.spes_info_id', '=', 'skills_tbl.spes_info_id')
                ->leftJoin('socmed_tbl', 'spes_info_tbl.spes_info_id', '=', 'socmed_tbl.spes_info_id')
                ->select([
                    'personal_info_tbl.firstname',
                    'personal_info_tbl.middle',
                    'personal_info_tbl.lastname',
                    'personal_info_tbl.suffix',
                    'personal_info_tbl.birthdate',
                    'personal_info_tbl.birthplace',
                    'personal_info_tbl.citizenship',

                    'email_tbl.email',
                    'contact_tbl.phone',
                    'address_tbl.house_no',
                    'address_tbl.barangay',
                    'address_tbl.municipality',
                    'address_tbl.province',
                    'address_tbl.postal_code',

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

                    'gsis_tbl.firstname as gsis_firstname',
                    'gsis_tbl.middle as gsis_middle',
                    'gsis_tbl.lastname as gsis_lastname',
                    'gsis_tbl.suffix as gsis_suffix',
                    'gsis_tbl.relationship',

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

                    'skills_tbl.skill',
                    'socmed_tbl.socmed_name',
                    'socmed_tbl.socmed',
                ])
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if (!$applicationData) {
                return response()->json(['success' => false, 'message' => 'No application found'], 404);
            }

            // Build placeholders for HTML template
            $birthdate = $applicationData->birthdate ? Carbon::parse($applicationData->birthdate)->format('m/d/Y') : '';
            $presentAddress = $this->joinAddress([
                $applicationData->house_no ?? null,
                $applicationData->barangay ?? null,
                $applicationData->municipality ?? null,
                $applicationData->province ?? null,
                $applicationData->postal_code ?? null,
            ]);

            $fatherFullName = trim(implode(' ', array_filter([
                $applicationData->father_firstname ?? '',
                $applicationData->father_middle ?? '',
                $applicationData->father_lastname ?? '',
                $applicationData->father_suffix ?? '',
            ])));
            $motherFullName = trim(implode(' ', array_filter([
                $applicationData->mother_firstname ?? '',
                $applicationData->mother_middle ?? '',
                $applicationData->mother_lastname ?? '',
                $applicationData->mother_suffix ?? '',
            ])));

            $gsisSuffix = ($applicationData->gsis_suffix ?? '') === 'None' ? '' : ($applicationData->gsis_suffix ?? '');
            $gsisFullName = trim(implode(' ', array_filter([
                $applicationData->gsis_firstname ?? '',
                $applicationData->gsis_middle ?? '',
                $applicationData->gsis_lastname ?? '',
                $gsisSuffix,
            ])));

            $suffix = strtolower($applicationData->suffix ?? '') === 'none' ? '' : ($applicationData->suffix ?? '');
            $middleRaw = strtolower($applicationData->middle ?? '') === 'none' ? '' : ($applicationData->middle ?? '');
            $middleInitial = $middleRaw !== '' ? strtoupper(substr(trim($middleRaw), 0, 1)) . '.' : '';
            $fullnameBuilt = trim(implode(' ', array_filter([
                $applicationData->firstname ?? '',
                $middleInitial,
                $applicationData->lastname ?? '',
                $suffix,
            ])));
            $fullname = strtoupper($fullnameBuilt);
            $socmedName = strtolower($applicationData->socmed_name ?? '') === 'none' ? '' : ($applicationData->socmed_name ?? '');
            $socmedHandle = strtolower($applicationData->socmed ?? '') === 'none' ? '' : ($applicationData->socmed ?? '');
            $socParts = [];
            if ($socmedName !== '') { $socParts[] = $socmedName; }
            if ($socmedHandle !== '') { $socParts[] = $socmedHandle; }
            $socmed = implode(' - ', $socParts);

            $techvocSchool = strtolower($applicationData->techvoc_school ?? '') === 'none' ? '' : ($applicationData->techvoc_school ?? '');
            $techvocDegree = strtolower($applicationData->techvoc_degree ?? '') === 'none' ? '' : ($applicationData->techvoc_degree ?? '');
            $techvocLevel = strtolower($applicationData->techvoc_year_lvl ?? '') === 'none' ? '' : ($applicationData->techvoc_year_lvl ?? '');
            $techvocDate = strtolower($applicationData->techvoc_date_attended ?? '') === 'none' ? '' : ($applicationData->techvoc_date_attended ?? '');

            $data = [
                'firstname' => trim(($applicationData->firstname ?? '') . ' ' . $suffix),
                'middlename' => $applicationData->middle ?? '',
                'lastname' => $applicationData->lastname ?? '',
                'gsis_beneficiary' => trim($gsisFullName . (isset($applicationData->relationship) ? ' ' . $applicationData->relationship : '')),
                'birthdate' => $birthdate,
                'birthplace' => $applicationData->birthplace ?? '',
                'citizenship' => $applicationData->citizenship ?? '',
                'phone' => $applicationData->phone ?? '',
                'email' => $applicationData->email ?? '',
                'socmed' => $socmed,
                'present_address' => $presentAddress,
                'permanent_address' => $presentAddress,
                'fullname' => $fullname,
                'father_name' => trim($fatherFullName . (($applicationData->father_contact ?? '') ? (' ' . $applicationData->father_contact) : '')),
                'father_occupation' => $applicationData->father_occupation ?? '',
                'mother_name' => trim($motherFullName . (($applicationData->mother_contact ?? '') ? (' ' . $applicationData->mother_contact) : '')),
                'mother_occupation' => $applicationData->mother_occupation ?? '',
                'elementary' => $applicationData->elementary_school ?? '',
                'elem_degree' => $applicationData->elementary_degree ?? '',
                'elem_lvl' => $applicationData->elementary_year_lvl ?? '',
                'elem_date' => $applicationData->elementary_date_attended ?? '',
                'secondary' => $applicationData->secondary_school ?? '',
                'sec_degree' => $applicationData->secondary_degree ?? '',
                'sec_lvl' => $applicationData->secondary_year_lvl ?? '',
                'sec_date' => $applicationData->secondary_date_attended ?? '',
                'tertiary' => $applicationData->tertiary_school ?? '',
                'tert_degree' => $applicationData->tertiary_degree ?? '',
                'tert_lvl' => $applicationData->tertiary_year_lvl ?? '',
                'tert_date' => $applicationData->tertiary_date_attended ?? '',
                'techvoc' => $techvocSchool,
                'tv_degree' => $techvocDegree,
                'tv_lvl' => $techvocLevel,
                'tv_date' => $techvocDate,
                'skills' => $applicationData->skill ?? '',
            ];

            // Render HTML view and convert to PDF via Dompdf
            $pdf = Pdf::loadView('documents.application_form', ['data' => $data])
                ->setPaper('A4');

            return $pdf->download('SPES-Application-Form.pdf');

        } catch (\Exception $e) {
            Log::error('Failed to generate HTML PDF: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate PDF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function joinAddress(array $parts): string
    {
        $filtered = array_filter($parts, function ($p) {
            return $p !== null && trim($p) !== '';
        });
        return implode(', ', $filtered);
    }

    private function postToFlaskRender(Request $request, array $payload, bool $stream = false)
    {
        $derived = 'http://' . $request->getHost() . ':5000';
        $envUrl = env('FLASK_BACKEND_URL');

        $candidates = [$derived];
        if (is_string($envUrl) && trim($envUrl) !== '' && trim($envUrl) !== trim($derived)) {
            $candidates[] = trim($envUrl);
        }

        $lastException = null;
        foreach ($candidates as $base) {
            $renderUrl = rtrim($base, '/') . '/api/documents/render-pdf';
            try {
                $http = Http::timeout(60);
                if ($stream) {
                    $http = $http->withOptions(['stream' => true]);
                }
                return $http->post($renderUrl, $payload);
            } catch (\Exception $e) {
                $lastException = $e;
            }
        }

        throw $lastException ?: new \RuntimeException('Flask rendering failed');
    }

    /**
     * Download SPES Application Form
     */
    public function downloadApplicationForm(Request $request)
    {
        try {
            $filePath = 'documents/APPLICATION-FORM-SPES-FORM-2.docx';
            $fileName = 'SPES Application Form.docx';

            return $this->downloadDocument($filePath, $fileName);
        } catch (\Exception $e) {
            Log::error('Failed to download application form: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to download application form',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download Certificate of Employment
     */
    public function downloadCertificateOfEmployment(Request $request)
    {
        try {
            $filePath = 'documents/CERTIFICATE-OF-EMPLOYMENT.doc';
            $fileName = 'Certificate of Employment.doc';

            return $this->downloadDocument($filePath, $fileName);
        } catch (\Exception $e) {
            Log::error('Failed to download certificate of employment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to download certificate of employment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download School Certification
     */
    public function downloadSchoolCertification(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'nullable|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid parameters',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');

            // Get user
            $user = null;
            if (!empty($email)) {
                $user = DB::table('users')->where('email', $email)->first();
                if (!$user) {
                    Log::warning('School Certification requested with email but user not found: ' . $email);
                }
            }

            // Get current SPES batch (ongoing)
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            // If no ongoing academic year, continue with defaults

            // Gather personal, education, and address
            $row = null;
            if ($user && $academicYear) {
                $row = DB::table('spes_new_applicant_tbl')
                    ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                    ->join('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                    ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                    ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                    ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->select([
                        'personal_info_tbl.firstname',
                        'personal_info_tbl.middle',
                        'personal_info_tbl.lastname',
                        'personal_info_tbl.suffix',
                        'secondary_info_tbl.school as secondary_school',
                        'tertiary_info_tbl.school as tertiary_school',
                        'address_tbl.municipality',
                        'address_tbl.province',
                    ])
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                    ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                    ->first();
                if (!$row) {
                    $row = DB::table('spes_tbl')
                        ->leftJoin('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                        ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                        ->leftJoin('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                        ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                        ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                        ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                        ->select([
                            'personal_info_tbl.firstname',
                            'personal_info_tbl.middle',
                            'personal_info_tbl.lastname',
                            'personal_info_tbl.suffix',
                            'secondary_info_tbl.school as secondary_school',
                            'tertiary_info_tbl.school as tertiary_school',
                            'address_tbl.municipality',
                            'address_tbl.province',
                        ])
                        ->where('spes_info_tbl.user_id', $user->user_id)
                        ->first();
                }
            }

            // Build defaults if data unavailable

            // Build fullname (omit suffix when 'None')
            $fullname = '';
            if ($row) {
                $suffixRaw = $row->suffix ?? '';
                $suffix = strtolower($suffixRaw) === 'none' ? '' : $suffixRaw;
                $middleRaw = $row->middle ?? '';
                $middle = strtolower($middleRaw) === 'none' ? '' : $middleRaw;
                $middleInitial = $middle !== '' ? strtoupper(substr(trim($middle), 0, 1)) . '.' : '';
                $fullnameBuilt = trim(implode(' ', array_filter([
                    $row->firstname ?? '',
                    $middleInitial,
                    $row->lastname ?? '',
                    $suffix,
                ])));
                $fullname = strtoupper($fullnameBuilt);
            } else if ($user) {
                $fullname = strtoupper(trim(implode(' ', array_filter([
                    $user->firstname ?? '',
                    $user->lastname ?? '',
                ]))));
            }

            // School: prefer tertiary school if present, else secondary
            $school = '';
            if ($row) {
                $school = trim(($row->tertiary_school ?? '')) !== ''
                    ? ($row->tertiary_school ?? '')
                    : ($row->secondary_school ?? '');
                $school = strtoupper($school);
            }

            $municipality = $row->municipality ?? '';
            $province = $row->province ?? '';
            if (trim($municipality) === '' && trim($province) === '') {
                $municipality = 'Bay';
                $province = 'Laguna';
            }

            // Build nested structure like Application Form so Flask normalizer can compute and not blank out aliases
            $personalFirst = $row->firstname ?? ($user->firstname ?? '');
            $personalMiddle = $row->middle ?? '';
            $personalLast = $row->lastname ?? ($user->lastname ?? '');
            $personalSuffix = ($row->suffix ?? '') === 'None' ? '' : ($row->suffix ?? '');

            // Date placeholders
            $now = Carbon::now();
            $day = (string) $now->day;
            $month = $now->format('F');
            $year = (string) $now->year;

            // School year derived from SPES batch year (e.g., SPES-AY-2025 -> 2024-2025)
            $schoolYear = '';
            $batchStr = $academicYear->spes_batch ?? '';
            if (!empty($batchStr) && preg_match('/(\d{4})$/', $batchStr, $m)) {
                $batchYear = (int) $m[1];
                $schoolYear = ($batchYear - 1) . '-' . $batchYear;
            } else {
                $schoolYear = ($now->year - 1) . '-' . $now->year;
            }

            $payload = [
                'template' => 'SCHOOL-CERTIFICATION-2025.docx',
                'data' => [
                    // Nested blocks for normalizer
                    'personal' => [
                        'firstName' => $personalFirst,
                        'middleName' => $personalMiddle,
                        'lastName' => $personalLast,
                        'suffix' => $personalSuffix,
                    ],
                    'contact' => [
                        'municipality' => $municipality,
                        'province' => $province,
                    ],
                    'education' => [
                        'secondary' => [
                            'school' => $row->secondary_school ?? '',
                        ],
                        'tertiary' => [
                            'school' => $row->tertiary_school ?? '',
                        ],
                    ],
                    // Top-level aliases used by the template
                    'fullname' => $fullname,
                    'school' => $school,
                    'municipality' => $municipality,
                    'province' => $province,
                    'day' => $day,
                    'month' => $month,
                    'year' => $year,
                    'school_year' => $schoolYear,
                ],
                'filename' => 'School-Certification.pdf',
                'download' => true,
            ];

            if ($request->boolean('debug')) {
                Log::info('School Certification debug payload', [
                    'payload' => $payload,
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'Debug payload for School Certification rendering',
                    'payload' => $payload,
                ], 200);
            }

            $response = $this->postToFlaskRender($request, $payload);
            if (!$response->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Flask rendering failed',
                    'error' => $response->json('error') ?? $response->body(),
                ], 500);
            }

            $pdfBytes = $response->body();
            return Response::make($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="School-Certification.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to generate School Certification via Flask: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate School Certification',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function downloadLetterOfVerification(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'nullable|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid parameters',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');

            $user = null;
            if (!empty($email)) {
                $user = DB::table('users')->where('email', $email)->first();
                if (!$user) {
                    Log::warning('Letter of Verification requested with email but user not found: ' . $email);
                }
            }

            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            $row = null;
            if ($user && $academicYear) {
                $row = DB::table('spes_new_applicant_tbl')
                    ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                    ->join('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                    ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                    ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                    ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->select([
                        'personal_info_tbl.firstname',
                        'personal_info_tbl.middle',
                        'personal_info_tbl.lastname',
                        'personal_info_tbl.suffix',
                        'secondary_info_tbl.school as secondary_school',
                        'tertiary_info_tbl.school as tertiary_school',
                        'address_tbl.municipality',
                        'address_tbl.province',
                    ])
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                    ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                    ->first();

                if (!$row) {
                    $row = DB::table('spes_tbl')
                        ->leftJoin('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                        ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                        ->leftJoin('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
                        ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
                        ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
                        ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                        ->select([
                            'personal_info_tbl.firstname',
                            'personal_info_tbl.middle',
                            'personal_info_tbl.lastname',
                            'personal_info_tbl.suffix',
                            'secondary_info_tbl.school as secondary_school',
                            'tertiary_info_tbl.school as tertiary_school',
                            'address_tbl.municipality',
                            'address_tbl.province',
                        ])
                        ->where('spes_info_tbl.user_id', $user->user_id)
                        ->first();
                }
            }

            $fullname = '';
            if ($row) {
                $suffixRaw = $row->suffix ?? '';
                $suffix = strtolower($suffixRaw) === 'none' ? '' : $suffixRaw;
                $middleRaw = $row->middle ?? '';
                $middle = strtolower($middleRaw) === 'none' ? '' : $middleRaw;
                $middleInitial = $middle !== '' ? strtoupper(substr(trim($middle), 0, 1)) . '.' : '';
                $fullnameBuilt = trim(implode(' ', array_filter([
                    $row->firstname ?? '',
                    $middleInitial,
                    $row->lastname ?? '',
                    $suffix,
                ])));
                $fullname = strtoupper($fullnameBuilt);
            } elseif ($user) {
                $fullname = strtoupper(trim(implode(' ', array_filter([
                    $user->firstname ?? '',
                    $user->lastname ?? '',
                ]))));
            }

            $school = '';
            if ($row) {
                $school = trim(($row->tertiary_school ?? '')) !== ''
                    ? ($row->tertiary_school ?? '')
                    : ($row->secondary_school ?? '');
                $school = strtoupper($school);
            }

            $municipality = $row->municipality ?? '';
            $province = $row->province ?? '';
            if (trim($municipality) === '' && trim($province) === '') {
                $municipality = 'Bay';
                $province = 'Laguna';
            }

            $now = Carbon::now();
            $date = $now->format('F d, Y');
            $day = (string) $now->day;
            $month = $now->format('F');
            $year = (string) $now->year;

            $schoolYear = '';
            $batchStr = $academicYear->spes_batch ?? '';
            if (!empty($batchStr) && preg_match('/(\d{4})$/', $batchStr, $m)) {
                $batchYear = (int) $m[1];
                $schoolYear = ($batchYear - 1) . '-' . $batchYear;
            } else {
                $schoolYear = ($now->year - 1) . '-' . $now->year;
            }

            $personalFirst = $row->firstname ?? ($user->firstname ?? '');
            $personalMiddle = $row->middle ?? '';
            $personalLast = $row->lastname ?? ($user->lastname ?? '');
            $personalSuffix = ($row->suffix ?? '') === 'None' ? '' : ($row->suffix ?? '');

            $adminName = '';
            $adminPosition = '';
            $adminUser = DB::table('users')
                ->where('role', 'Admin')
                ->where('status', 'Active')
                ->orderBy('created_at', 'asc')
                ->first();
            if ($adminUser) {
                $adminName = strtoupper(trim(implode(' ', array_filter([
                    $adminUser->firstname ?? '',
                    $adminUser->lastname ?? '',
                ]))));
                $adminPosition = (string) DB::table('admin_personalinfo_tbl')
                    ->where('user_id', $adminUser->user_id)
                    ->value('position');
            }

            $semester = '1st and 2nd';

            $payload = [
                'template' => 'Letter-of-Verification.docx',
                'data' => [
                    'personal' => [
                        'firstName' => $personalFirst,
                        'middleName' => $personalMiddle,
                        'lastName' => $personalLast,
                        'suffix' => $personalSuffix,
                    ],
                    'contact' => [
                        'municipality' => $municipality,
                        'province' => $province,
                    ],
                    'education' => [
                        'secondary' => [
                            'school' => $row->secondary_school ?? '',
                        ],
                        'tertiary' => [
                            'school' => $row->tertiary_school ?? '',
                        ],
                    ],
                    'fullname' => $fullname,
                    'school' => $school,
                    'school_name' => $school,
                    'date' => $date,
                    'semester' => $semester,
                    'admin_name' => $adminName,
                    'position' => $adminPosition,
                    'municipality' => $municipality,
                    'province' => $province,
                    'day' => $day,
                    'month' => $month,
                    'year' => $year,
                    'school_year' => $schoolYear,
                    'spes_batch' => $batchStr,
                ],
                'filename' => 'Letter-of-Verification.pdf',
                'download' => true,
            ];

            if ($request->boolean('debug')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Debug payload for Letter of Verification rendering',
                    'payload' => $payload,
                ], 200);
            }

            $response = $this->postToFlaskRender($request, $payload);
            if (!$response->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Flask rendering failed',
                    'error' => $response->json('error') ?? $response->body(),
                ], 500);
            }

            $pdfBytes = $response->body();
            return Response::make($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Letter-of-Verification.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to generate Letter of Verification via Flask: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Letter of Verification',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download Rules and Undertaking
     */
    public function downloadRulesAndUndertaking(Request $request)
    {
        try {
            $filePath = 'documents/RULES-AND-UNDERTAKING.docx';
            $fileName = 'Rules and Undertaking.docx';

            return $this->downloadDocument($filePath, $fileName);
        } catch (\Exception $e) {
            Log::error('Failed to download rules and undertaking: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to download rules and undertaking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download SPES Requirements Checklist
     */
    public function downloadRequirementsChecklist(Request $request)
    {
        try {
            $filePath = 'documents/SPES-REQUIREMENTS-CHECKLIST.docx';
            $fileName = 'SPES Requirements Checklist.docx';

            return $this->downloadDocument($filePath, $fileName);
        } catch (\Exception $e) {
            Log::error('Failed to download requirements checklist: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to download requirements checklist',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download SPES Provincial Endorsement Renewal
     */
    public function downloadProvincialEndorsement(Request $request)
    {
        try {
            $filePath = 'documents/SPES-PROVL.-ENDORSEMENT-RENEWAL-2025.docx';
            $fileName = 'SPES Provincial Endorsement Renewal 2025.docx';

            return $this->downloadDocument($filePath, $fileName);
        } catch (\Exception $e) {
            Log::error('Failed to download provincial endorsement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to download provincial endorsement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate and download Rules and Undertaking via Flask DOCX renderer.
     * Fills placeholders: {{ fullname }}, {{ gsis_name }}, {{ age }}, {{ municipality }}
     */
    public function downloadRulesAndUndertakingPdfDocxFlask(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is required and must be valid',
                    'errors' => $validator->errors()
                ], 422);
            }

            $email = $request->input('email');

            // Get user
            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found'], 404);
            }

            // Get current SPES batch (ongoing)
            $academicYear = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json(['success' => false, 'message' => 'No ongoing academic year'], 404);
            }

            // Gather data: personal (for fullname, birthdate), address (municipality), GSIS (fullname)
            $row = DB::table('spes_new_applicant_tbl')
                ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                ->join('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
                ->join('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
                ->leftJoin('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
                ->leftJoin('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
                ->join('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                ->select([
                    'personal_info_tbl.firstname',
                    'personal_info_tbl.middle',
                    'personal_info_tbl.lastname',
                    'personal_info_tbl.suffix',
                    'personal_info_tbl.birthdate',
                    'address_tbl.municipality',
                    'address_tbl.province',
                    'gsis_tbl.firstname as gsis_firstname',
                    'gsis_tbl.middle as gsis_middle',
                    'gsis_tbl.lastname as gsis_lastname',
                    'gsis_tbl.suffix as gsis_suffix',
                    'father_info_tbl.firstname as father_firstname',
                    'father_info_tbl.middle as father_middle',
                    'father_info_tbl.lastname as father_lastname',
                    'father_info_tbl.suffix as father_suffix',
                    'mother_info_tbl.firstname as mother_firstname',
                    'mother_info_tbl.middle as mother_middle',
                    'mother_info_tbl.lastname as mother_lastname',
                    'mother_info_tbl.suffix as mother_suffix',
                ])
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.spes_batch_id', $academicYear->spes_batch_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if (!$row) {
                $row = DB::table('spes_tbl')
                    ->leftJoin('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                    ->leftJoin('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
                    ->leftJoin('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
                    ->leftJoin('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
                    ->leftJoin('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
                    ->leftJoin('address_tbl', 'spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->select([
                        'personal_info_tbl.firstname',
                        'personal_info_tbl.middle',
                        'personal_info_tbl.lastname',
                        'personal_info_tbl.suffix',
                        'personal_info_tbl.birthdate',
                        'address_tbl.municipality',
                        'address_tbl.province',
                        'gsis_tbl.firstname as gsis_firstname',
                        'gsis_tbl.middle as gsis_middle',
                        'gsis_tbl.lastname as gsis_lastname',
                        'gsis_tbl.suffix as gsis_suffix',
                        'father_info_tbl.firstname as father_firstname',
                        'father_info_tbl.middle as father_middle',
                        'father_info_tbl.lastname as father_lastname',
                        'father_info_tbl.suffix as father_suffix',
                        'mother_info_tbl.firstname as mother_firstname',
                        'mother_info_tbl.middle as mother_middle',
                        'mother_info_tbl.lastname as mother_lastname',
                        'mother_info_tbl.suffix as mother_suffix',
                    ])
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->first();
            }

            // Fullname with middle initial and suffix (omit 'None'), uppercased
            $suffixRaw = $row->suffix ?? '';
            $suffix = strtolower($suffixRaw) === 'none' ? '' : $suffixRaw;
            $middleRaw = $row->middle ?? '';
            $middle = strtolower($middleRaw) === 'none' ? '' : $middleRaw;
            $middleInitial = $middle !== '' ? strtoupper(substr(trim($middle), 0, 1)) . '.' : '';
            $firstnameVal = $row->firstname ?? ($user->firstname ?? '');
            $lastnameVal = $row->lastname ?? ($user->lastname ?? '');
            $fullnameBuilt = trim(implode(' ', array_filter([
                $firstnameVal,
                $middleInitial,
                $lastnameVal,
                $suffix,
            ])));
            $fullname = strtoupper($fullnameBuilt);

            // GSIS/Parent full name construction with priority: Father > Mother > Guardian (GSIS)
            $buildName = function($fname, $mname, $lname, $suffix) {
                $suf = strtolower($suffix ?? '') === 'none' ? '' : ($suffix ?? '');
                $mid = strtolower($mname ?? '') === 'none' ? '' : ($mname ?? '');
                $mi = $mid !== '' ? strtoupper(substr(trim($mid), 0, 1)) . '.' : '';
                $built = trim(implode(' ', array_filter([
                    $fname ?? '',
                    $mi,
                    $lname ?? '',
                    $suf,
                ])));
                return strtoupper($built);
            };

            $fatherName = $buildName($row->father_firstname ?? '', $row->father_middle ?? '', $row->father_lastname ?? '', $row->father_suffix ?? '');
            $motherName = $buildName($row->mother_firstname ?? '', $row->mother_middle ?? '', $row->mother_lastname ?? '', $row->mother_suffix ?? '');
            $guardianName = $buildName($row->gsis_firstname ?? '', $row->gsis_middle ?? '', $row->gsis_lastname ?? '', $row->gsis_suffix ?? '');

            $gsisFullName = '';
            if (!empty($fatherName)) {
                $gsisFullName = $fatherName;
            } elseif (!empty($motherName)) {
                $gsisFullName = $motherName;
            } else {
                $gsisFullName = $guardianName;
            }

            // Age from birthdate
            $age = '';
            if (!empty($row->birthdate)) {
                try {
                    $age = Carbon::parse($row->birthdate)->age;
                } catch (\Throwable $e) {
                    $age = '';
                }
            }

            $now = Carbon::now();
            $day = (string)$now->day;
            $month = $now->format('F');
            $year = (string)$now->year;
            $spesBatchStr = $academicYear->spes_batch ?? '';
            $spesYear = $year;
            if (!empty($spesBatchStr)) {
                if (preg_match('/(\d{4})$/', $spesBatchStr, $m)) {
                    $spesYear = $m[1];
                }
            }

            // Build nested data so normalizer also provides aliases
            $municipalityVal = $row->municipality ?? '';
            $provinceVal = $row->province ?? '';
            if (trim($municipalityVal) === '' && trim($provinceVal) === '') {
                $municipalityVal = 'Bay';
                $provinceVal = 'Laguna';
            }

            $payload = [
                'template' => 'RULES-AND-UNDERTAKING.docx',
                'data' => [
                    'personal' => [
                        'firstName' => $firstnameVal,
                        'middleName' => $middle,
                        'lastName' => $lastnameVal,
                        'suffix' => $suffix,
                        'birthdate' => $row->birthdate ?? '',
                    ],
                    'contact' => [
                        'municipality' => $municipalityVal,
                        'province' => $provinceVal,
                    ],
                    'family' => [
                        'gsisName' => $gsisFullName,
                    ],
                    // Top-level placeholders required by the template
                    'fullname' => $fullname,
                    'gsis_name' => $gsisFullName,
                    'age' => (string)$age,
                    'municipality' => trim($municipalityVal . ' ' . $provinceVal),
                    'day' => $day,
                    'month' => $month,
                    'year' => $year,
                    'spes_year' => $spesYear,
                ],
                'filename' => 'Rules-and-Undertaking.pdf',
                'download' => true,
            ];

            $response = $this->postToFlaskRender($request, $payload);
            if (!$response->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Flask rendering failed',
                    'error' => $response->json('error') ?? $response->body(),
                ], 500);
            }

            $pdfBytes = $response->body();
            return Response::make($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Rules-and-Undertaking.pdf"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate Rules and Undertaking via Flask: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Rules and Undertaking',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Get list of available documents
     */
    public function getDocumentsList(Request $request)
    {
        try {
            $documents = [
                [
                    'id' => 'application_form',
                    'name' => 'SPES Application Form',
                    'filename' => 'APPLICATION-FORM-SPES-FORM-2.docx',
                    'description' => 'Official SPES scholarship application form',
                    'download_url' => route('api.documents.application-form')
                ],
                [
                    'id' => 'certificate_employment',
                    'name' => 'Certificate of Employment',
                    'filename' => 'Certificate-of-Employment.pdf',
                    'description' => 'Employment certificate (PDF) rendered from DOCX',
                    'download_url' => route('api.documents.certificate-employment')
                ],
                [
                    'id' => 'school_certification',
                    'name' => 'School Certification',
                    'filename' => 'SCHOOL-CERTIFICATION-2025.doc',
                    'description' => 'School certification document for 2025',
                    'download_url' => route('api.documents.school-certification')
                ],
                [
                    'id' => 'letter_of_verification',
                    'name' => 'Letter of Verification',
                    'filename' => 'Letter-of-Verification.pdf',
                    'description' => 'Letter of verification (PDF) rendered from DOCX',
                    'download_url' => route('api.documents.letter-of-verification')
                ],
                [
                    'id' => 'rules_undertaking',
                    'name' => 'Rules and Undertaking',
                    'filename' => 'RULES-AND-UNDERTAKING.docx',
                    'description' => 'Rules and undertaking document for SPES program',
                    'download_url' => route('api.documents.rules-undertaking')
                ],
                [
                    'id' => 'requirements_checklist',
                    'name' => 'SPES Requirements Checklist',
                    'filename' => 'SPES-REQUIREMENTS-CHECKLIST.docx',
                    'description' => 'Complete checklist of all required documents',
                    'download_url' => route('api.documents.requirements-checklist')
                ],
                [
                    'id' => 'provincial_endorsement',
                    'name' => 'Provincial Endorsement Renewal',
                    'filename' => 'SPES-PROVL.-ENDORSEMENT-RENEWAL-2025.docx',
                    'description' => 'SPES provincial endorsement renewal for 2025',
                    'download_url' => route('api.documents.provincial-endorsement')
                ]
            ];

            return response()->json([
                'success' => true,
                'message' => 'Documents list retrieved successfully',
                'data' => [
                    'documents' => $documents,
                    'total_count' => count($documents)
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to get documents list: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve documents list',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to handle document downloads
     */
    private function downloadDocument($filePath, $fileName)
    {
        $source = null;

        // Prefer Storage, then Public. Do NOT fall back to goscan_app assets.
        $storagePath = storage_path('app/public/' . $filePath);
        if (file_exists($storagePath)) {
            $fullPath = $storagePath;
            $source = 'storage';
        } else {
            $publicPath = public_path($filePath);
            if (file_exists($publicPath)) {
                $fullPath = $publicPath;
                $source = 'public';
            } else {
                Log::warning("Document not found in storage or public: {$filePath}");
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found',
                    'error' => 'The requested document is not available in storage or public documents'
                ], 404);
            }
        }

        try {
            $fileContents = file_get_contents($fullPath);
            $fileSize = filesize($fullPath);
            $mimeType = mime_content_type($fullPath);

            Log::info("Document downloaded successfully from {$source}: {$fileName}");

            return Response::make($fileContents, 200, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Content-Length' => $fileSize,
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Document-Source' => $source ?? 'unknown'
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to read document file from {$source}: {$filePath}. Error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to download document',
                'error' => 'Unable to read the document file'
            ], 500);
        }
    }

    /**
     * Resolve a document path by checking storage, public, and goscan assets
     */
    private function resolveDocumentPath(string $relativePath): ?string
    {
        $locations = [
            storage_path('app/public/' . $relativePath),
            public_path($relativePath),
            base_path('../goscan_app/assets/' . $relativePath)
        ];

        foreach ($locations as $loc) {
            if (file_exists($loc)) {
                return $loc;
            }
        }
        return null;
    }

    /**
     * Create a working DOCX with placeholders converted from {{key}} to ${key}
     */
    private function makeLaravelCompatibleTemplate(string $sourceDocx, array $keys): string
    {
        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $workingDocx = $tmpDir . '/SPES_Application_Template_' . uniqid() . '.docx';
        copy($sourceDocx, $workingDocx);

        $zip = new \ZipArchive();
        if ($zip->open($workingDocx) !== true) {
            return $sourceDocx; // fallback
        }

        $patternFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('/^word\/(document|header\d+|footer\d+)\.xml$/', $name)) {
                $patternFiles[] = $name;
            }
        }

        foreach ($patternFiles as $name) {
            $xml = $zip->getFromName($name);
            if ($xml === false) { continue; }
            foreach ($keys as $k) {
                // Replace both spaced and unspaced Jinja-style tags
                $xml = str_replace('{{ ' . $k . ' }}', '${' . $k . '}', $xml);
                $xml = str_replace('{{' . $k . '}}', '${' . $k . '}', $xml);
            }
            $zip->addFromString($name, $xml);
        }

        $zip->close();
        return $workingDocx;
    }

    /**
     * Check document availability
     */
    public function checkDocumentAvailability(Request $request)
    {
        try {
            $request->validate([
                'document_id' => 'required|string|in:application_form,certificate_employment,school_certification,letter_of_verification,rules_undertaking,requirements_checklist,provincial_endorsement'
            ]);

            $documentPaths = [
                'application_form' => 'documents/APPLICATION-FORM-SPES-FORM-2.docx',
                'certificate_employment' => 'documents/CERTIFICATE-OF-EMPLOYMENT.doc',
                'school_certification' => 'documents/SCHOOL-CERTIFICATION-2025.doc',
                'letter_of_verification' => 'backend/app/blueprints/document/Letter-of-Verification.docx',
                'rules_undertaking' => 'documents/RULES-AND-UNDERTAKING.docx',
                'requirements_checklist' => 'documents/SPES-REQUIREMENTS-CHECKLIST.docx',
                'provincial_endorsement' => 'documents/SPES-PROVL.-ENDORSEMENT-RENEWAL-2025.docx'
            ];

            $documentId = $request->document_id;
            $filePath = $documentPaths[$documentId];

            // Check multiple possible locations
            $locations = [
                storage_path('app/public/' . $filePath),
                public_path($filePath),
                base_path('../goscan_app/assets/' . $filePath),
                base_path('../' . $filePath)
            ];

            $isAvailable = false;
            $foundLocation = null;

            foreach ($locations as $location) {
                if (file_exists($location)) {
                    $isAvailable = true;
                    $foundLocation = $location;
                    break;
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'document_id' => $documentId,
                    'is_available' => $isAvailable,
                    'file_path' => $filePath,
                    'found_at' => $foundLocation
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to check document availability: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to check document availability',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark a document as submitted for an applicant
     */
    public function markDocumentAsSubmitted(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'document_type' => 'required|string|in:application_form,employment_cert,school_cert,letter_of_verification,rules_undertaking,requirements_checklist',
                'folder' => 'required|string|in:folder1,folder2,folder3,folder4'
            ]);

            // Get user by email
            $user = DB::table('users')->where('email', $request->email)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Get current academic year
            $academicYear = DB::table('academic_year_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$academicYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'No ongoing academic year found'
                ], 404);
            }

            // Find the applicant
            $applicant = DB::table('spes_new_applicant_tbl')
                ->join('scholar_info_tbl', 'spes_new_applicant_tbl.scholar_info_id', '=', 'scholar_info_tbl.scholar_info_id')
                ->where('scholar_info_tbl.user_id', $user->user_id)
                ->where('spes_new_applicant_tbl.academic_year_id', $academicYear->academic_year_id)
                ->where('spes_new_applicant_tbl.status', '!=', 'Archived')
                ->first();

            if (!$applicant) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active application found for this user'
                ], 404);
            }

            // Get or create requirements record
            $requirementRecord = DB::table('spes_requirement_tbl')
                ->where('applicant_id', $applicant->applicant_id)
                ->first();

            if (!$requirementRecord) {
                // Create default requirements
                $this->createDefaultRequirements($applicant->applicant_id);
                $requirementRecord = DB::table('spes_requirement_tbl')
                    ->where('applicant_id', $applicant->applicant_id)
                    ->first();
            }

            $folder = $request->folder;
            $documentType = $request->document_type;

            // Update the specific document in the specific folder
            $folderTable = $folder . '_tbl';
            $folderIdColumn = $folder . '_id';

            // Map document types to database columns
            $documentColumnMap = [
                'application_form' => 'application_form',
                'employment_cert' => 'employment_cert',
                'school_cert' => 'school_cert',
                'letter_of_verification' => 'letter_of_verification',
                'rules_undertaking' => 'rules_undertaking', // This might not exist in folder tables
                'requirements_checklist' => 'requirements_checklist' // This might not exist in folder tables
            ];

            $documentColumn = $documentColumnMap[$documentType] ?? $documentType;

            // Check if the column exists in the folder table
            $tableColumns = DB::getSchemaBuilder()->getColumnListing($folderTable);

            if (!in_array($documentColumn, $tableColumns)) {
                // If the column doesn't exist, we'll handle it differently
                // For now, we'll just return success since rules_undertaking and requirements_checklist
                // are general templates, not specific folder documents
                return response()->json([
                    'success' => true,
                    'message' => 'Document marked as downloaded'
                ]);
            }

            // Update the document status to 'Submitted'
            DB::table($folderTable)
                ->where($folderIdColumn, $requirementRecord->{$folderIdColumn})
                ->update([
                    $documentColumn => 'Submitted',
                    'updated_at' => now()
                ]);

            // Recalculate folder status
            $folderData = DB::table($folderTable)
                ->where($folderIdColumn, $requirementRecord->{$folderIdColumn})
                ->first();

            $folderRequirements = (array) $folderData;
            unset($folderRequirements[$folderIdColumn], $folderRequirements['created_at'], $folderRequirements['updated_at']);

            $newFolderStatus = $this->calculateFolderStatus($folderRequirements);

            // Update the folder status in requirements table
            DB::table('spes_requirement_tbl')
                ->where('applicant_id', $applicant->applicant_id)
                ->update([
                    $folder . '_status' => $newFolderStatus,
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Document marked as submitted successfully',
                'folder_status' => $newFolderStatus
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to mark document as submitted: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark document as submitted',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate folder completion status
     */
    private function calculateFolderStatus($folderRequirements)
    {
        $total = count($folderRequirements);
        $submitted = 0;

        foreach ($folderRequirements as $status) {
            if ($status === 'Submitted') {
                $submitted++;
            }
        }

        return $submitted === $total ? 'Complete' : 'Incomplete';
    }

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
                'letter_of_verification' => 'Not Submitted',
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
}
