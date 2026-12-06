<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use Carbon\Carbon;

class ScholarController extends Controller
{
    // ================================================================================================
    // GET DASHBOARD ANALYTICS
    // ================================================================================================

    /**
     * Get SPES dashboard analytics
     */
    public function getDashboardAnalytics(Request $request)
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
            $spes = DB::table('spes_tbl')
                ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->select('spes_tbl.*')
                ->first();

            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES record found for this user'
                ], 404);
            }

            // Get SPES availment record
            $spesAvailment = DB::table('spes_availment_tbl')
                ->where('spes_id', $spes->spes_id)
                ->first();

            // Determine current availment and status
            $currentAvailment = '';
            $currentStatus = '';
            $isProgramCompleted = false;

            if ($spesAvailment) {
                // Check 4th availment first
                if ($spesAvailment->{'4th_availment_id'}) {
                    $fourthAvailment = DB::table('4th_availment_tbl')
                        ->where('4th_availment_id', $spesAvailment->{'4th_availment_id'})
                        ->first();
                    if ($fourthAvailment) {
                        $currentAvailment = '4th Availment';
                        $currentStatus = $fourthAvailment->status;
                        if ($fourthAvailment->status === 'Completed') {
                            $isProgramCompleted = true;
                        }
                    }
                }
                // Check 3rd availment
                elseif ($spesAvailment->{'3rd_availment_id'}) {
                    $thirdAvailment = DB::table('3rd_availment_tbl')
                        ->where('3rd_availment_id', $spesAvailment->{'3rd_availment_id'})
                        ->first();
                    if ($thirdAvailment) {
                        $currentAvailment = '3rd Availment';
                        $currentStatus = $thirdAvailment->status;
                    }
                }
                // Check 2nd availment
                elseif ($spesAvailment->{'2nd_availment_id'}) {
                    $secondAvailment = DB::table('2nd_availment_tbl')
                        ->where('2nd_availment_id', $spesAvailment->{'2nd_availment_id'})
                        ->first();
                    if ($secondAvailment) {
                        $currentAvailment = '2nd Availment';
                        $currentStatus = $secondAvailment->status;
                    }
                }
                // Check 1st availment
                elseif ($spesAvailment->{'1st_availment_id'}) {
                    $firstAvailment = DB::table('1st_availment_tbl')
                        ->where('1st_availment_id', $spesAvailment->{'1st_availment_id'})
                        ->first();
                    if ($firstAvailment) {
                        $currentAvailment = '1st Availment';
                        $currentStatus = $firstAvailment->status;
                    }
                }
            }

            // Get deployments count for this SPES
            $deploymentsCount = DB::table('deployment_tbl')
                ->where('spes_id', $spes->spes_id)
                ->where('status', 'Deployed')
                ->count();

            // Calculate document analytics based on availment
            $documentAnalytics = $this->getDocumentAnalytics($currentAvailment, $spes->spes_info_id, $spes->spes_id);

            // Get analytics
            $analytics = [
                'deployments_count' => $deploymentsCount,
                'scanned_documents' => 0,  // No longer tracked
                'incomplete_documents' => $documentAnalytics['incomplete_documents'],
                'complete_documents' => $documentAnalytics['complete_documents'],
            ];

            // Get renewal information (only for 2nd, 3rd, 4th availments AND only if renewal dates exist)
            $renewalInfo = null;
            // Only fetch renewal info if they are in 2nd, 3rd, or 4th availment
            if (in_array($currentAvailment, ['2nd Availment', '3rd Availment', '4th Availment'])) {
                // For renewal, we need to look for the NEXT academic year's batch
                $currentBatch = DB::table('spes_batch_tbl')->where('spes_batch_id', $spes->spes_batch_id)->first();
                if ($currentBatch) {
                    // Extract current academic year (e.g., "2025" from "SPES-AY-2025")
                    preg_match('/(\d{4})$/', $currentBatch->spes_batch, $matches);
                    if (isset($matches[1])) {
                        $currentYear = (int)$matches[1];
                        $nextYear = $currentYear + 1;

                        // Look for renewal dates for the next academic year
                        $nextBatch = DB::table('spes_batch_tbl')
                            ->where('spes_batch', 'LIKE', "%$nextYear")
                            ->first();

                        if ($nextBatch) {
                            $tempRenewalInfo = $this->getRenewalInfo($nextBatch->spes_batch_id, $spes->district);
                            // Only return renewal info if it actually has renewal dates
                            if ($tempRenewalInfo && $tempRenewalInfo['has_renewal'] === true) {
                                $renewalInfo = $tempRenewalInfo;
                            }
                        }
                    }
                }
            }

            // Include user's renewal decision from spes_tbl.status when applicable
            $renewalDecision = in_array($spes->status, ['For Renewal', 'Paused Renewal', 'Continued Renewal']) ? $spes->status : null;

            return response()->json([
                'success' => true,
                'data' => [
                    'classification' => $spes->classification,
                    'current_availment' => $currentAvailment,
                    'current_status' => $currentStatus,
                    'spes_status' => $spes->status, // Added spes_status
                    'is_program_completed' => $isProgramCompleted,
                    'analytics' => $analytics,
                    'renewal_info' => $renewalInfo,
                    'renewal_decision' => $renewalDecision
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading dashboard analytics: ' . $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // SET RENEWAL DECISION (For Renewal or Paused Renewal)
    // ================================================================================================

    /**
     * Allow SPES to set renewal decision.
     * Normalizes common inputs to match DB enum values.
     */
    public function setRenewalDecision(Request $request)
    {
        try {
            $email = $request->input('email');
            $decision = $request->input('decision');

            if (!$email || !$decision) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email and decision are required'
                ], 422);
            }

            $user = DB::table('users')->where('email', $email)->first();
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found'], 404);
            }

            $spes = DB::table('spes_tbl')
                ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->select('spes_tbl.spes_id', 'spes_tbl.status')
                ->first();

            if (!$spes) {
                return response()->json(['success' => false, 'message' => 'SPES record not found'], 404);
            }

            // Normalize decision strings to match enum values
            $normalized = $this->normalizeRenewalDecision($decision);

            if ($normalized === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid decision provided',
                ], 422);
            }

            // Update the status with normalized value
            $result = DB::table('spes_tbl')
                ->where('spes_id', $spes->spes_id)
                ->update([
                    'status' => $normalized,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Renewal decision saved successfully',
                'decision' => $normalized,
                'updated_rows' => $result
            ], 200);

        } catch (\Exception $e) {
            error_log('setRenewalDecision Error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Failed to set renewal decision: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Map incoming decision strings to allowed enum values.
     */
    private function normalizeRenewalDecision(?string $decision): ?string
    {
        if (!$decision) return null;
        $d = strtolower(trim($decision));

        // Continue variants → "Continued Renewal"
        $continueVariants = [
            'continue',
            'continue renewal',
            'applied renewal',
            'for renewal',
            'continued renewal',
        ];

        // Pause variants → "Paused Renewal"
        $pauseVariants = [
            'pause',
            'pause renewal',
            'paused renewal',
        ];

        if (in_array($d, $continueVariants, true)) {
            return 'Continued Renewal';
        }
        if (in_array($d, $pauseVariants, true)) {
            return 'Paused Renewal';
        }

        // Allow passthrough if already valid enum
        $allowed = [
            'Ongoing', 'Completed', 'Paused Renewal', 'Continued Renewal',
            'For Verification', 'For Renewal', 'Contract Signing', 'Contract Signed', 'Archived'
        ];
        foreach ($allowed as $a) {
            if ($d === strtolower($a)) return $a;
        }

        return null;
    }

    // ================================================================================================
    // GET AVAILMENTS
    // ================================================================================================

    /**
     * Get SPES availments
     */
    public function getAvailments(Request $request)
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
            $spes = DB::table('spes_tbl')
                ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->select('spes_tbl.*')
                ->first();

            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES record found for this user'
                ], 404);
            }

            // Get availment data
            $availments = [];
            $classification = $spes->classification;

            // Get spes_availment_tbl record for this SPES
            $spesAvailment = DB::table('spes_availment_tbl')
                ->where('spes_id', $spes->spes_id)
                ->first();

            if (!$spesAvailment) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'classification' => $classification,
                        'availments' => []
                    ]
                ], 200);
            }

            // Get 1st availment
            if ($spesAvailment->{'1st_availment_id'}) {
                $firstAvailment = DB::table('1st_availment_tbl')
                    ->join('spes_batch_tbl', '1st_availment_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
                    ->where('1st_availment_tbl.1st_availment_id', $spesAvailment->{'1st_availment_id'})
                    ->select(
                        '1st_availment_tbl.*',
                        'spes_batch_tbl.spes_batch',
                        'spes_batch_tbl.start_date',
                        'spes_batch_tbl.end_date'
                    )
                    ->first();

                if ($firstAvailment) {
                    $availments[] = [
                        'availment' => '1st Availment',
                        'academic_year' => $firstAvailment->spes_batch,
                        'status' => $firstAvailment->status,
                        'avail_from' => $this->formatDate($firstAvailment->start_date),
                        'avail_to' => $this->formatDate($firstAvailment->end_date),
                        'classification' => $classification,
                    ];
                }
            }

            // Get 2nd availment
            if ($spesAvailment->{'2nd_availment_id'}) {
                $secondAvailment = DB::table('2nd_availment_tbl')
                    ->join('spes_batch_tbl', '2nd_availment_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
                    ->where('2nd_availment_tbl.2nd_availment_id', $spesAvailment->{'2nd_availment_id'})
                    ->select(
                        '2nd_availment_tbl.*',
                        'spes_batch_tbl.spes_batch',
                        'spes_batch_tbl.start_date',
                        'spes_batch_tbl.end_date'
                    )
                    ->first();

                if ($secondAvailment) {
                    $availments[] = [
                        'availment' => '2nd Availment',
                        'academic_year' => $secondAvailment->spes_batch,
                        'status' => $secondAvailment->status,
                        'avail_from' => $this->formatDate($secondAvailment->start_date),
                        'avail_to' => $this->formatDate($secondAvailment->end_date),
                        'classification' => $classification,
                    ];
                }
            }

            // Get 3rd availment (College only)
            if ($classification === 'College' && $spesAvailment->{'3rd_availment_id'}) {
                    $thirdAvailment = DB::table('3rd_availment_tbl')
                    ->join('spes_batch_tbl', '3rd_availment_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
                        ->where('3rd_availment_tbl.3rd_availment_id', $spesAvailment->{'3rd_availment_id'})
                        ->select(
                            '3rd_availment_tbl.*',
                        'spes_batch_tbl.spes_batch',
                        'spes_batch_tbl.start_date',
                        'spes_batch_tbl.end_date'
                        )
                        ->first();

                    if ($thirdAvailment) {
                        $availments[] = [
                            'availment' => '3rd Availment',
                        'academic_year' => $thirdAvailment->spes_batch,
                            'status' => $thirdAvailment->status,
                        'avail_from' => $this->formatDate($thirdAvailment->start_date),
                        'avail_to' => $this->formatDate($thirdAvailment->end_date),
                            'classification' => $classification,
                        ];
                    }
                }

            // Get 4th availment (College only)
            if ($classification === 'College' && $spesAvailment->{'4th_availment_id'}) {
                    $fourthAvailment = DB::table('4th_availment_tbl')
                    ->join('spes_batch_tbl', '4th_availment_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
                        ->where('4th_availment_tbl.4th_availment_id', $spesAvailment->{'4th_availment_id'})
                        ->select(
                            '4th_availment_tbl.*',
                        'spes_batch_tbl.spes_batch',
                        'spes_batch_tbl.start_date',
                        'spes_batch_tbl.end_date'
                        )
                        ->first();

                    if ($fourthAvailment) {
                        $availments[] = [
                            'availment' => '4th Availment',
                        'academic_year' => $fourthAvailment->spes_batch,
                            'status' => $fourthAvailment->status,
                        'avail_from' => $this->formatDate($fourthAvailment->start_date),
                        'avail_to' => $this->formatDate($fourthAvailment->end_date),
                            'classification' => $classification,
                        ];
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'classification' => $classification,
                    'availments' => $availments
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading availments: ' . $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // GET DEPLOYMENTS (replaces getAllowances)
    // ================================================================================================

    /**
     * Get SPES deployment history
     */
    public function getDeployments(Request $request)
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
            $spes = DB::table('spes_tbl')
                ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->select('spes_tbl.*')
                ->first();

            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES record found for this user'
                ], 404);
            }

            // Get deployment records
            $deployments = DB::table('deployment_tbl')
                ->leftJoin('organization_tbl', 'deployment_tbl.org_id', '=', 'organization_tbl.org_id')
                ->leftJoin('spes_batch_tbl', 'deployment_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
                ->leftJoin('spes_availment_tbl', 'deployment_tbl.spes_id', '=', 'spes_availment_tbl.spes_id')
                ->leftJoin('1st_availment_tbl', 'spes_availment_tbl.1st_availment_id', '=', '1st_availment_tbl.1st_availment_id')
                ->leftJoin('2nd_availment_tbl', 'spes_availment_tbl.2nd_availment_id', '=', '2nd_availment_tbl.2nd_availment_id')
                ->leftJoin('3rd_availment_tbl', 'spes_availment_tbl.3rd_availment_id', '=', '3rd_availment_tbl.3rd_availment_id')
                ->leftJoin('4th_availment_tbl', 'spes_availment_tbl.4th_availment_id', '=', '4th_availment_tbl.4th_availment_id')
                ->where('deployment_tbl.spes_id', $spes->spes_id)
                ->select(
                    'deployment_tbl.*',
                    'organization_tbl.org_name',
                    'organization_tbl.address',
                    'organization_tbl.org_type',
                    'organization_tbl.contact_person',
                    'organization_tbl.contact_number as org_contact',
                    'spes_batch_tbl.spes_batch',
                    DB::raw('CASE
                        WHEN deployment_tbl.spes_batch_id = 1st_availment_tbl.spes_batch_id THEN "1st Availment"
                        WHEN deployment_tbl.spes_batch_id = 2nd_availment_tbl.spes_batch_id THEN "2nd Availment"
                        WHEN deployment_tbl.spes_batch_id = 3rd_availment_tbl.spes_batch_id THEN "3rd Availment"
                        WHEN deployment_tbl.spes_batch_id = 4th_availment_tbl.spes_batch_id THEN "4th Availment"
                        ELSE "Unknown"
                    END as availment_label')
                )
                ->orderBy('deployment_tbl.created_at', 'desc')
                ->get();

            $formattedDeployments = [];
            foreach ($deployments as $deployment) {
                $formattedDeployments[] = [
                    'deployment_id' => $deployment->deployment_id,
                    'spes_batch' => $deployment->spes_batch ?? 'N/A',
                    'availment' => $deployment->availment_label,
                    'status' => $deployment->status,
                    'organization' => $deployment->org_name ?? 'To Be Assigned',
                    'org_type' => $deployment->org_type ?? 'N/A',
                    'org_address' => $deployment->address ?? 'N/A',
                    'contact_person' => $deployment->supervisor_name ?? 'N/A',
                    'contact_number' => $deployment->supervisor_contact ?? 'N/A',
                    'position' => $deployment->position_title ?? 'To Be Assigned',
                    'department' => $deployment->department ?? 'N/A',
                    'start_date' => $this->formatDate($deployment->start_date),
                    'end_date' => $this->formatDate($deployment->end_date),
                    'work_schedule' => $deployment->work_schedule ?? 'N/A',
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'deployments' => $formattedDeployments
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading deployments: ' . $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // GET ANNOUNCEMENTS
    // ================================================================================================

    /**
     * Get published announcements for SPES
     */
    public function getAnnouncements(Request $request)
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

            $email = $request->email;

            // Get SPES user's district
            $spes = DB::table('users')
                ->join('spes_info_tbl', 'users.user_id', '=', 'spes_info_tbl.user_id')
                ->join('spes_tbl', 'spes_info_tbl.spes_info_id', '=', 'spes_tbl.spes_info_id')
                ->where('users.email', $email)
                ->where('users.role', 'SPES')
                ->select('spes_tbl.district')
                ->first();

            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'message' => 'SPES record not found'
                ], 404);
            }

            $userDistrict = $spes->district;
            error_log("Getting announcements for SPES user in {$userDistrict} district");

            // Get announcements filtered by district
            // Show: 'All' district announcements + user's specific district announcements
            $announcements = DB::table('announcements_tbl')
                ->where('status', 'Published')
                ->where(function($query) {
                    $query->where('target_audience', 'All')
                          ->orWhere('target_audience', 'SPES');
                })
                ->where(function($query) use ($userDistrict) {
                    $query->where('district', 'All')
                          ->orWhere('district', $userDistrict); // Only show announcements for user's district
                })
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            error_log("Found " . count($announcements) . " announcements for {$userDistrict} district");

            $formattedAnnouncements = [];
            foreach ($announcements as $announcement) {
                // Check if announcement is less than 7 days old
                $createdDate = Carbon::parse($announcement->created_at);
                $isNew = $createdDate->diffInDays(Carbon::now()) <= 7;

                $formattedAnnouncements[] = [
                    'announcement_id' => $announcement->announcement_id,
                    'title' => $announcement->title,
                    'content' => $announcement->content,
                    'district' => $announcement->district,
                    'created_at' => $this->formatDate($announcement->created_at),
                    'is_new' => $isNew
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'announcements' => $formattedAnnouncements
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading announcements: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get renewal information for SPES dashboard
     */
    private function getRenewalInfo($spesBatchId, $district)
    {
        try {
            $batchRow = DB::table('spes_batch_tbl')->where('spes_batch_id', $spesBatchId)->first();
            $batchName = $batchRow ? $batchRow->spes_batch : null;
            // Get renewal dates for the SPES batch
            $renewalDates = DB::table('renewal_date_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->orderBy('district')
                ->orderBy('batch')
                ->get();

            if ($renewalDates->isEmpty()) {
                return [
                    'has_renewal' => false,
                    'message' => 'No renewal application available at this time.'
                ];
            }

            $renewalInfo = [];
            foreach ($renewalDates as $renewal) {
                // Use database status directly to avoid device date affecting UI
                // Original date-based logic kept for reference:
                // $today = Carbon::today();
                // $from = Carbon::parse($renewal->renewal_date_from);
                // $to = Carbon::parse($renewal->renewal_date_to);
                // $actualStatus = 'Closed';
                // if ($today->gte($from) && $today->lte($to)) {
                //     $actualStatus = 'Open';
                // }
                $actualStatus = $renewal->status;

                $renewalInfo[] = [
                    'spes_batch' => $batchName,
                    'batch' => $renewal->batch,
                    'district' => $renewal->district,
                    'from_date' => $this->formatDate($renewal->renewal_date_from),
                    'to_date' => $this->formatDate($renewal->renewal_date_to),
                    'status' => $actualStatus,
                    'database_status' => $renewal->status
                ];
            }

            return [
                'has_renewal' => true,
                'renewal_dates' => $renewalInfo
            ];

        } catch (\Exception $e) {
            return [
                'has_renewal' => false,
                'message' => 'Error loading renewal information.'
            ];
        }
    }

    // ================================================================================================
    // GET REQUIREMENTS STATUS (keeping for compatibility, but may not be used)
    // ================================================================================================

    /**
     * Get requirements status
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
            $spes = DB::table('spes_tbl')
                ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_info_tbl.user_id', $user->user_id)
                ->select('spes_tbl.*')
                ->first();

            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SPES record found for this user'
                ], 404);
            }

            // Get SPES availment record to determine current availment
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
                return $this->getApplicationRequirements($spes->spes_info_id);
            } else {
                // For 2nd, 3rd, 4th availment, get renewal requirements
                return $this->getRenewalRequirements($spes->spes_id);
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

    private function getDocumentAnalytics($currentAvailment, $spesInfoId, $spesId)
    {
        $incompleteDocuments = 0;
        $completeDocuments = 0;

        if ($currentAvailment === '1st Availment') {
            // For 1st availment, get application requirements
            $analytics = $this->getApplicationDocumentAnalytics($spesInfoId);
            $incompleteDocuments = $analytics['incomplete'];
            $completeDocuments = $analytics['complete'];
        } else {
            // For 2nd, 3rd, 4th availment, get renewal requirements
            $analytics = $this->getRenewalDocumentAnalytics($spesId);
            $incompleteDocuments = $analytics['incomplete'];
            $completeDocuments = $analytics['complete'];
        }

        return [
            'incomplete_documents' => $incompleteDocuments,
            'complete_documents' => $completeDocuments,
        ];
    }

    private function getApplicationDocumentAnalytics($spesInfoId)
    {
        // Get current academic year
        $academicYear = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->first();

        if (!$academicYear) {
            return ['incomplete' => 0, 'complete' => 0];
        }

        // Get application using spes_info_id and spes_batch_id
        $application = DB::table('spes_new_applicant_tbl')
            ->where('spes_info_id', $spesInfoId)
            ->where('spes_batch_id', $academicYear->spes_batch_id)
            ->first();

        if (!$application) {
            return ['incomplete' => 0, 'complete' => 0];
        }

        // Get requirements using applicant_id
        $requirements = DB::table('spes_requirement_tbl')
            ->where('applicant_id', $application->applicant_id)
            ->first();

        if (!$requirements) {
            return ['incomplete' => 0, 'complete' => 0];
        }

        // Get folder data using correct primary keys
        $folder1 = DB::table('folder1_tbl')->where('folder1_id', $requirements->folder1_id)->first();
        $folder2 = DB::table('folder2_tbl')->where('folder2_id', $requirements->folder2_id)->first();
        $folder3 = DB::table('folder3_tbl')->where('folder3_id', $requirements->folder3_id)->first();
        $folder4 = DB::table('folder4_tbl')->where('folder4_id', $requirements->folder4_id)->first();

        $incomplete = 0;
        $complete = 0;

        // Check folder1
        if ($folder1) {
            $folder1Fields = ['application_form', 'employment_cert', 'school_cert'];
            foreach ($folder1Fields as $field) {
                if (in_array($folder1->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        // Check folder2
        if ($folder2) {
            $folder2Fields = ['1st_sem_regform', '2nd_sem_regform', '1st_sem_cog', '1st_quarter_cog', '1st_quarter_coe'];
            foreach ($folder2Fields as $field) {
                if (in_array($folder2->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        // Check folder3
        if ($folder3) {
            $folder3Fields = ['brgy_indigency', 'birth_cert'];
            foreach ($folder3Fields as $field) {
                if (in_array($folder3->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        // Check folder4
        if ($folder4) {
            $folder4Fields = ['application_form', 'coe', 'school_cert', '1st_sem_regform', '2nd_sem_regform', 'brgy_indigency', '1st_sem_cog', '1st_quarter_cog', '1st_quarter_coe', 'birth_cert'];
            foreach ($folder4Fields as $field) {
                if (in_array($folder4->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        return ['incomplete' => $incomplete, 'complete' => $complete];
    }

    private function getRenewalDocumentAnalytics($spesId)
    {
        // Get renewal requirements
        $requirements = DB::table('renewal_requirement_tbl')
            ->where('spes_id', $spesId)
            ->first();

        if (!$requirements) {
            return ['incomplete' => 0, 'complete' => 0];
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

        $incomplete = 0;
        $complete = 0;

        // Check folder1
        if ($folder1) {
            $folder1Fields = ['application_form', 'employment_cert', 'school_cert'];
            foreach ($folder1Fields as $field) {
                if (in_array($folder1->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        // Check folder2
        if ($folder2) {
            $folder2Fields = ['1st_sem_regform', '2nd_sem_regform', '1st_sem_cog', '1st_quarter_cog', '1st_quarter_coe'];
            foreach ($folder2Fields as $field) {
                if (in_array($folder2->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        // Check folder3
        if ($folder3) {
            $folder3Fields = ['birth_cert', 'brgy_indigency'];
            foreach ($folder3Fields as $field) {
                if (in_array($folder3->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        // Check folder4
        if ($folder4) {
            $folder4Fields = ['endorsement_renewal', 'application_form', 'coe', 'school_cert', '1st_sem_regform', '2nd_sem_regform', 'brgy_indigency', '1st_sem_cog', '1st_quarter_cog', '1st_quarter_coe', 'birth_cert'];
            foreach ($folder4Fields as $field) {
                if (in_array($folder4->$field, ['Submitted', 'Under Review', 'Approved'])) {
                    $complete++;
                } else {
                    $incomplete++;
                }
            }
        }

        return ['incomplete' => $incomplete, 'complete' => $complete];
    }

    // ================================================================================================
    // HELPER METHODS
    // ================================================================================================

    /**
     * Format date to readable format
     */
    private function formatDate($date)
    {
        if (!$date) {
            return 'N/A';
        }

        try {
            return Carbon::parse($date)->format('F d, Y');
        } catch (\Exception $e) {
            return $date;
        }
    }
}
