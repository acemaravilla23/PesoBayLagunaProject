<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;

class GoScanController extends Controller
{
    /**
     * Get the status of all documents for the current user
     */
    public function getUserDocumentsStatus(Request $request)
    {
        try {
            $email = $request->input('email');

            if (!$email) {
                 return response()->json([
                    'success' => false,
                    'message' => 'Email is required',
                ], 400);
            }

            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                ], 404);
            }

            $spesBatch = DB::table('spes_batch_tbl')
                ->orderByRaw("CASE WHEN status = 'Ongoing' THEN 0 ELSE 1 END")
                ->orderByDesc('spes_batch_id')
                ->first();
            $spesBatchId = $spesBatch ? $spesBatch->spes_batch_id : null;

            // Determine whether user is SPES or Applicant for current batch
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            $spesId = null;
            $applicantId = null;

            if ($spesInfo) {
                $spes = DB::table('spes_tbl')
                    ->where('spes_info_id', $spesInfo->spes_info_id)
                    ->where('status', '!=', 'Archived')
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($spes) {
                    $spesId = $spes->spes_id;
                }
            }
            // Fallback: try join by user_id
            if (!$spesId) {
                $spes = DB::table('spes_tbl')
                    ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_tbl.status', '!=', 'Archived')
                    ->orderBy('spes_tbl.created_at', 'desc')
                    ->select('spes_tbl.spes_id')
                    ->first();
                if ($spes) {
                    $spesId = $spes->spes_id;
                }
            }

            if (!$spesId && $spesBatch) {
                $spesInfoId = $spesInfo ? $spesInfo->spes_info_id : null;
                $application = DB::table('spes_new_applicant_tbl')
                    ->where('spes_info_id', $spesInfoId)
                    ->where('spes_batch_id', $spesBatch->spes_batch_id)
                    ->where('status', '!=', 'Archived')
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($application) {
                    $applicantId = $application->applicant_id;
                }
            }

            if (!$spesId && !$applicantId) {
                return response()->json([
                    'success' => true,
                    'message' => 'No active SPES or Applicant record found',
                    'data' => [],
                ], 200);
            }

            $query = DB::table('spes_document_tbl');
            if ($spesId) {
                $query->where('spes_id', $spesId);
            } else {
                $query->where('applicant_id', $applicantId);
            }

            // Filter by availment_id if passed, otherwise get all?
            // Usually we want all documents for the current context.
            // If availment_id is provided, filter by it.
            $availmentId = $request->input('availment_id');
            if ($availmentId) {
                $query->where('availment_id', $availmentId);
            }

            $documents = $query
                ->orderByDesc('spes_document_id')
                ->get();

            $documentStatuses = [];
            foreach ($documents as $doc) {
                if (isset($documentStatuses[$doc->document_type])) {
                    continue;
                }
                $documentStatuses[$doc->document_type] = [
                    'status' => $doc->status,
                    'confidence_score' => $doc->confidence_score,
                    'results' => $doc->results,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $documentStatuses,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch document statuses',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Initialize or get existing SPES document record for scanning
     *
     * Triggers on Start Scanning. Creates a spes_document_tbl record only if
     * one does not already exist for the same applicant_id OR spes_id + document_type + availment_id.
     */
    public function initDocumentRecord(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'document_type' => 'required|in:1st_sem_regform,2nd_sem_regform,1st_sem_cog,brgy_indigency,letter_of_verification',
                'availment_id' => 'nullable|integer|exists:spes_availment_tbl,availment_id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $email = $request->input('email');
            $documentType = $request->input('document_type');
            $availmentId = $request->input('availment_id');

            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                ], 404);
            }

            $spesBatch = DB::table('spes_batch_tbl')
                ->orderByRaw("CASE WHEN status = 'Ongoing' THEN 0 ELSE 1 END")
                ->orderByDesc('spes_batch_id')
                ->first();
            $spesBatchId = $spesBatch ? $spesBatch->spes_batch_id : null;

            // Determine whether user is SPES or Applicant for current batch
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            $spesId = null;
            $applicantId = null;

            if ($spesInfo) {
                $spes = DB::table('spes_tbl')
                    ->where('spes_info_id', $spesInfo->spes_info_id)
                    ->where('status', '!=', 'Archived')
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($spes) {
                    $spesId = $spes->spes_id;
                }
            }
            // Fallback: try join by user_id in case spes_info lookup failed
            if (!$spesId) {
                $spes = DB::table('spes_tbl')
                    ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_tbl.status', '!=', 'Archived')
                    ->orderBy('spes_tbl.created_at', 'desc')
                    ->select('spes_tbl.spes_id')
                    ->first();
                if ($spes) {
                    $spesId = $spes->spes_id;
                }
            }

            if (!$spesId && $spesBatch) {
                $spesInfoId = $spesInfo ? $spesInfo->spes_info_id : null;
                $application = DB::table('spes_new_applicant_tbl')
                    ->where('spes_info_id', $spesInfoId)
                    ->where('spes_batch_id', $spesBatch->spes_batch_id)
                    ->where('status', '!=', 'Archived')
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($application) {
                    $applicantId = $application->applicant_id;
                }
            }

            if (!$spesId && !$applicantId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES or Applicant record found for current batch',
                ], 404);
            }

            // Database-safe check for existing record
            $query = DB::table('spes_document_tbl')->where('document_type', $documentType);
            if ($spesId) {
                $query->where('spes_id', $spesId)->whereNull('applicant_id');
            } else {
                $query->where('applicant_id', $applicantId)->whereNull('spes_id');
            }
            if ($availmentId) {
                $query->where('availment_id', $availmentId);
            } else {
                $query->whereNull('availment_id');
            }

            $existing = $query->first();
            if ($existing) {
                return response()->json([
                    'success' => true,
                    'message' => 'Existing document record found',
                    'data' => [
                        'spes_document_id' => $existing->spes_document_id,
                        'existed' => true,
                    ],
                ], 200);
            }

            // Insert new record only after Start Scanning - REMOVED AS PER REQUEST
            // The user requested to remove the function where it inserts into the database when clicking start scanning.

            /*
            $insertData = [
                'spes_id' => $spesId,
                'applicant_id' => $applicantId,
                'availment_id' => $availmentId,
                'document_type' => $documentType,
                'captured_document' => '',
                'processed_document' => '',
                'confidence_score' => null,
                'status' => 'Pending',
                'results' => 'Pending',
                'reason' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $newId = DB::table('spes_document_tbl')->insertGetId($insertData);

            return response()->json([
                'success' => true,
                'message' => 'Document record initialized',
                'data' => [
                    'spes_document_id' => $newId,
                    'existed' => false,
                ],
            ], 201);
            */

            return response()->json([
                'success' => true,
                'message' => 'Document record check passed. No record created.',
                'data' => [
                    'spes_document_id' => null,
                    'existed' => false,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize document record',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Submit processed document to database
     */
    public function submitDocument(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'document_type' => 'required|in:1st_sem_regform,2nd_sem_regform,1st_sem_cog,brgy_indigency,letter_of_verification',
                'captured_document' => 'nullable|string',
                'processed_document' => 'nullable|string',
                'captured_image_base64' => 'nullable|string',
                'processed_image_base64' => 'nullable|string',
                'confidence_score' => 'required|numeric',
                'results' => 'required|in:Pending,High Confidence,Medium Confidence,Low Confidence',
                'reason' => 'nullable|string',
                'availment_id' => 'nullable|integer|exists:spes_availment_tbl,availment_id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $email = $request->input('email');
            $documentType = $request->input('document_type');
            $availmentId = $request->input('availment_id');
            $capturedDocument = $request->input('captured_document') ?? '';
            $processedDocument = $request->input('processed_document') ?? '';
            $capturedImageBase64 = $request->input('captured_image_base64') ?? '';
            $processedImageBase64 = $request->input('processed_image_base64') ?? '';
            $confidenceScore = $request->input('confidence_score');
            $results = $request->input('results');
            $reason = $request->input('reason') ?? '';

            if ($documentType === 'letter_of_verification') {
                $results = 'Pending';
                $reason = '';
            }

            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                ], 404);
            }

            $spesBatch = DB::table('spes_batch_tbl')
                ->orderByRaw("CASE WHEN status = 'Ongoing' THEN 0 ELSE 1 END")
                ->orderByDesc('spes_batch_id')
                ->first();
            $spesBatchId = $spesBatch ? $spesBatch->spes_batch_id : null;

            // Determine whether user is SPES or Applicant for current batch
            $spesInfo = DB::table('spes_info_tbl')->where('user_id', $user->user_id)->first();
            $spesId = null;
            $applicantId = null;

            if ($spesInfo) {
                $spes = DB::table('spes_tbl')
                    ->where('spes_info_id', $spesInfo->spes_info_id)
                    ->where('status', '!=', 'Archived')
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($spes) {
                    $spesId = $spes->spes_id;
                }
            }
            // Fallback: try join by user_id
            if (!$spesId) {
                $spes = DB::table('spes_tbl')
                    ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->where('spes_info_tbl.user_id', $user->user_id)
                    ->where('spes_tbl.status', '!=', 'Archived')
                    ->orderBy('spes_tbl.created_at', 'desc')
                    ->select('spes_tbl.spes_id')
                    ->first();
                if ($spes) {
                    $spesId = $spes->spes_id;
                }
            }

            if (!$spesId && $spesBatch) {
                $spesInfoId = $spesInfo ? $spesInfo->spes_info_id : null;
                $application = DB::table('spes_new_applicant_tbl')
                    ->where('spes_info_id', $spesInfoId)
                    ->where('spes_batch_id', $spesBatch->spes_batch_id)
                    ->where('status', '!=', 'Archived')
                    ->orderBy('created_at', 'desc')
                    ->first();
                if ($application) {
                    $applicantId = $application->applicant_id;
                }
            }

            if (!$spesId && !$applicantId) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES or Applicant record found for current batch',
                ], 404);
            }

            // Save images from base64 into public/uploads paths
            $capturedPathRel = '';
            $processedPathRel = '';

            $docDirMap = [
                '1st_sem_regform' => '1st_sem_regform',
                '2nd_sem_regform' => '2nd_sem_regform',
                '1st_sem_cog' => '1st_sem_cog',
                'brgy_indigency' => 'brgy_indigency',
                'letter_of_verification' => 'letter_of_verification',
            ];
            $typeSlug = $docDirMap[$documentType] ?? Str::slug($documentType);

            $publicUploads = public_path('uploads');
            $origDir = $publicUploads . DIRECTORY_SEPARATOR . 'documents' . DIRECTORY_SEPARATOR . $typeSlug;
            $procDir = $publicUploads . DIRECTORY_SEPARATOR . 'processed_docs' . DIRECTORY_SEPARATOR . $typeSlug;
            if (!is_dir($origDir)) {
                if (!mkdir($origDir, 0755, true) && !is_dir($origDir)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to create directory for original documents',
                    ], 500);
                }
            }
            if (!is_dir($procDir)) {
                if (!mkdir($procDir, 0755, true) && !is_dir($procDir)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to create directory for processed documents',
                    ], 500);
                }
            }

            $makeFilename = function (string $prefix = 'doc', string $mime = 'image/png') use ($typeSlug, $spesId, $applicantId): string {
                $ext = 'png';
                if (str_contains($mime, 'jpeg') || str_contains($mime, 'jpg')) $ext = 'jpg';
                elseif (str_contains($mime, 'pdf')) $ext = 'pdf';
                $who = $spesId ? "spes{$spesId}" : "app{$applicantId}";
                return "{$typeSlug}_{$who}_" . time() . "_" . Str::random(6) . ".{$ext}";
            };

            $stripHeaderAndDecode = function (string $b64) {
                if (!$b64) return [null, null];
                $mime = 'image/png';
                if (preg_match('/^data:(.*?);base64,/', $b64, $m)) {
                    $mime = $m[1] ?? $mime;
                    $b64 = preg_replace('/^data:.*;base64,/', '', $b64);
                }
                $data = base64_decode($b64, true);
                if ($data === false) return [null, null];
                return [$mime, $data];
            };

            if (!empty($capturedImageBase64)) {
                [$mime, $data] = $stripHeaderAndDecode($capturedImageBase64);
                if ($data) {
                    $fname = $makeFilename('captured', $mime ?? 'image/png');
                    $abs = $origDir . DIRECTORY_SEPARATOR . $fname;
                    $bytes = @file_put_contents($abs, $data);
                    if ($bytes === false) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to write captured image',
                        ], 500);
                    }
                    $capturedPathRel = 'uploads/documents/' . $typeSlug . '/' . $fname;
                }
            }
            if (!empty($processedImageBase64)) {
                [$mime, $data] = $stripHeaderAndDecode($processedImageBase64);
                if ($data) {
                    $fname = $makeFilename('processed', $mime ?? 'image/png');
                    $abs = $procDir . DIRECTORY_SEPARATOR . $fname;
                    $bytes = @file_put_contents($abs, $data);
                    if ($bytes === false) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to write processed image',
                        ], 500);
                    }
                    $processedPathRel = 'uploads/processed_docs/' . $typeSlug . '/' . $fname;
                }
            }

            // Fallback to provided string paths if base64 not provided
            if (empty($capturedPathRel) && !empty($capturedDocument)) {
                $capturedPathRel = $capturedDocument;
            }
            if (empty($processedPathRel) && !empty($processedDocument)) {
                $processedPathRel = $processedDocument;
            }

            // Prepare insert data
            $status = 'Uploaded';
            if (in_array($results, ['Medium Confidence', 'Low Confidence'])) {
                $status = 'Need Manual Review';
            }

            $insertData = [
                'spes_id' => $spesId,
                'applicant_id' => $applicantId,
                'availment_id' => $availmentId,
                'spes_batch_id' => $spesBatchId,
                'document_type' => $documentType,
                'captured_document' => $capturedPathRel,
                'processed_document' => $processedPathRel,
                'confidence_score' => $confidenceScore,
                'status' => $status,
                'results' => $results,
                'reason' => $reason,
                'verified_at' => null,
                'verified_by_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Check if record already exists to update instead of insert (optional, but good practice to avoid duplicates if re-submitting)
             $query = DB::table('spes_document_tbl')->where('document_type', $documentType);
            if ($spesId) {
                $query->where('spes_id', $spesId)->whereNull('applicant_id');
            } else {
                $query->where('applicant_id', $applicantId)->whereNull('spes_id');
            }
            if ($availmentId) {
                $query->where('availment_id', $availmentId);
            } else {
                $query->whereNull('availment_id');
            }
            if ($spesBatchId) {
                $query->where('spes_batch_id', $spesBatchId);
            } else {
                $query->whereNull('spes_batch_id');
            }

            $existing = $query->orderByDesc('spes_document_id')->first();

            if ($existing) {
                DB::table('spes_document_tbl')
                    ->where('spes_document_id', $existing->spes_document_id)
                    ->update($insertData);
                $newId = $existing->spes_document_id;
                $action = 'updated';
            } else {
                $newId = DB::table('spes_document_tbl')->insertGetId($insertData);
                $action = 'created';
            }

            if ($documentType === 'letter_of_verification') {
                if ($spesId) {
                    $renewalReq = DB::table('renewal_requirement_tbl')
                        ->where('spes_id', $spesId)
                        ->first();
                    if ($renewalReq && !empty($renewalReq->renewal_folder2_id)) {
                        DB::table('renewal_folder2_tbl')
                            ->where('renewal_folder2_id', $renewalReq->renewal_folder2_id)
                            ->update([
                                'letter_of_verification' => 'Submitted',
                                'updated_at' => now(),
                            ]);
                    }
                } elseif ($applicantId) {
                    $req = DB::table('spes_requirement_tbl')
                        ->where('applicant_id', $applicantId)
                        ->first();
                    if ($req && !empty($req->folder2_id)) {
                        DB::table('folder2_tbl')
                            ->where('folder2_id', $req->folder2_id)
                            ->update([
                                'letter_of_verification' => 'Submitted',
                                'updated_at' => now(),
                            ]);
                    }
                }
            }

            // Notify admins if manual review is needed
            if ($status === 'Need Manual Review') {
                $userName = $user->firstname . ' ' . $user->lastname;

                // Format document type to be human readable
                $documentTypeMap = [
                    '1st_sem_regform' => '1st Semester Certificate of Registration',
                    '2nd_sem_regform' => '2nd Semester Certificate of Registration',
                    '1st_sem_cog' => '1st Semester Certificate of Grades',
                    'brgy_indigency' => 'Barangay Indigency',
                    'letter_of_verification' => 'Letter of Verification',
                ];
                $formattedType = $documentTypeMap[$documentType] ?? ucwords(str_replace('_', ' ', $documentType));

                $this->notifyAdmins(
                    'Document Needs Review',
                    "A document submitted by {$userName} ({$email}) requires manual review.\n\nDocument Type: {$formattedType},\nConfidence: {$confidenceScore}%\n,Status: {$status}",
                    'Warning'
                );
            }

            return response()->json([
                'success' => true,
                'message' => "Document record $action successfully",
                'data' => [
                    'spes_document_id' => $newId,
                    'spes_batch_id' => $spesBatchId,
                    'captured_document' => $insertData['captured_document'],
                    'processed_document' => $insertData['processed_document'],
                ],
            ], 200); // 201 if created, but using 200 for generic success

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit document',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available document templates
     */
    public function getTemplates()
    {
        try {
            $templates = DB::table('goscan_document_templates_tbl')
                ->where('is_active', true)
                ->select('template_id', 'template_name', 'template_type', 'description', 'required_fields')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Templates retrieved successfully',
                'templates' => $templates
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve templates',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new scan session
     */
    public function createScanSession(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_id' => 'nullable|exists:users,user_id',
                'document_type' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $sessionToken = Str::random(64);

            $sessionId = DB::table('goscan_scan_sessions_tbl')->insertGetId([
                'session_token' => $sessionToken,
                'user_id' => $request->user_id,
                'document_type' => $request->document_type,
                'status' => 'processing',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Scan session created successfully',
                'data' => [
                    'session_id' => $sessionId,
                    'session_token' => $sessionToken,
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create scan session',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update scan session with processing results
     */
    public function updateScanSession(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'session_token' => 'required|string',
                'status' => 'required|in:processing,completed,failed,saved',
                'extracted_data' => 'nullable|array',
                'processing_metadata' => 'nullable|array',
                'confidence_score' => 'nullable|numeric|between:0,100',
                'template_match_score' => 'nullable|numeric|between:0,100',
                'error_message' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = [
                'status' => $request->status,
                'updated_at' => now(),
            ];

            if ($request->has('extracted_data')) {
                $updateData['extracted_data'] = json_encode($request->extracted_data);
            }

            if ($request->has('processing_metadata')) {
                $updateData['processing_metadata'] = json_encode($request->processing_metadata);
            }

            if ($request->has('confidence_score')) {
                $updateData['confidence_score'] = $request->confidence_score;
            }

            if ($request->has('template_match_score')) {
                $updateData['template_match_score'] = $request->template_match_score;
            }

            if ($request->has('error_message')) {
                $updateData['error_message'] = $request->error_message;
            }

            if ($request->status === 'completed' || $request->status === 'failed') {
                $updateData['processed_at'] = now();
            }

            $updated = DB::table('goscan_scan_sessions_tbl')
                ->where('session_token', $request->session_token)
                ->update($updateData);

            if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Scan session updated successfully'
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update scan session',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save extracted fields to database
     */
    public function saveExtractedFields(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'session_token' => 'required|string',
                'fields' => 'required|array',
                'fields.*.field_name' => 'required|string',
                'fields.*.field_value' => 'required|string',
                'fields.*.confidence_score' => 'required|numeric|between:0,100',
                'fields.*.is_required' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get session ID
            $session = DB::table('goscan_scan_sessions_tbl')
                ->where('session_token', $request->session_token)
                ->first();

            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found'
                ], 404);
            }

            // Delete existing fields for this session
            DB::table('goscan_extracted_fields_tbl')
                ->where('session_id', $session->session_id)
                ->delete();

            // Insert new fields
            $fieldsToInsert = [];
            foreach ($request->fields as $field) {
                $fieldsToInsert[] = [
                    'session_id' => $session->session_id,
                    'field_name' => $field['field_name'],
                    'field_value' => $field['field_value'],
                    'confidence_score' => $field['confidence_score'],
                    'is_required' => $field['is_required'] ?? false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('goscan_extracted_fields_tbl')->insert($fieldsToInsert);

            return response()->json([
                'success' => true,
                'message' => 'Extracted fields saved successfully',
                'data' => [
                    'session_id' => $session->session_id,
                    'fields_count' => count($fieldsToInsert)
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save extracted fields',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get scan session details
     */
    public function getScanSession(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'session_token' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $session = DB::table('goscan_scan_sessions_tbl')
                ->where('session_token', $request->session_token)
                ->first();

            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found'
                ], 404);
            }

            // Get extracted fields
            $fields = DB::table('goscan_extracted_fields_tbl')
                ->where('session_id', $session->session_id)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Scan session retrieved successfully',
                'data' => [
                    'session' => $session,
                    'extracted_fields' => $fields
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve scan session',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's scan history
     */
    public function getScanHistory(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:users,user_id',
                'limit' => 'nullable|integer|min:1|max:100',
                'offset' => 'nullable|integer|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $limit = $request->limit ?? 20;
            $offset = $request->offset ?? 0;

            $sessions = DB::table('goscan_scan_sessions_tbl')
                ->where('user_id', $request->user_id)
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->offset($offset)
                ->get();

            $totalCount = DB::table('goscan_scan_sessions_tbl')
                ->where('user_id', $request->user_id)
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'Scan history retrieved successfully',
                'data' => [
                    'sessions' => $sessions,
                    'total_count' => $totalCount,
                    'limit' => $limit,
                    'offset' => $offset
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve scan history',
                'error' => $e->getMessage()
            ], 500);
        }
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
            Log::error('Failed to notify admins: ' . $e->getMessage());
        }
    }
}
