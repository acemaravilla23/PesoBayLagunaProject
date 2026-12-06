<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;



class SpesBatchController extends Controller
{
    /**
     * Determines the current orientation status based on the scheduled date.
     */
    private function getOrientationStatus($scheduleDate)
    {
        $today = Carbon::today();
        $schedule = Carbon::parse($scheduleDate);
        if ($schedule->isToday()) {
            return 'Ongoing';
        } elseif ($schedule->isFuture()) {
             return 'Pending';
        } else {
            return 'Pending';
        }
    }

    /**
     * Determines whether a date range is Pending, Open, or Closed based on today.
     */
    private function getApplicationDateStatus($fromDate, $toDate)
    {
        $today = Carbon::today();
        $from = Carbon::parse($fromDate);
        $to = Carbon::parse($toDate);
        if ($today->lt($from)) {
            return 'Pending';
        } elseif ($today->gte($from) && $today->lte($to)) {
            return 'Open';
        } else {
             return 'Closed';
        }

    }

    /**
     * Auto-updates orientation records that fall on today.
     */
    private function updateOrientationStatuses()
    {
        $today = Carbon::today();

        // Update orientations that should be 'Ongoing' (today's date)
        DB::table('spes_orientation_tbl')
            ->whereDate('orientation_schedule', $today)
            ->where('results', 'Pending')
            ->update([
                'results' => 'Ongoing',
                'updated_at' => now(),
            ]);
    }

    /**
     * Displays the SPES Batch management page and loads:
     * - current ongoing batch
     * - application/renewal dates (grouped by district and batch)
     * - orientation schedules (grouped by district)
     */
    public function index()
    {
        // Update orientation statuses based on current date
        $this->updateOrientationStatuses();

        // Get all SPES batches
        $spesBatches = DB::table('spes_batch_tbl')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get current ongoing batch
        $ongoingBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->orderBy('created_at', 'desc')
            ->first();

        // Get ALL application dates for ongoing batch (grouped by district and batch)
        $applicationDates = [];
        $renewalDates = [];
        $orientationDate = null;

        if ($ongoingBatch) {
            // Get ALL application dates for this SPES batch, grouped by district and batch
            // Priority: Open status first, then most recent by created_at
            $allApplicationDates = DB::table('application_date_tbl')
                ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
                ->orderBy('district')
                ->orderBy('batch')
                ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc')
                ->get();

            // Group by district, then by batch, and add current applicant count
            $applicationDates = $allApplicationDates->groupBy('district')->map(function ($districtDates, $district) use ($ongoingBatch) {
                return $districtDates->groupBy('batch')->map(function ($batchDates, $batch) use ($district, $ongoingBatch) {
                    $appDate = $batchDates->first(); // Get the Open status first, or most recent if no Open

                    // Determine actual status based on date range and database status
                    if ($appDate) {
                        $dateBasedStatus = $this->getApplicationDateStatus($appDate->application_date_from, $appDate->application_date_to);

                        // If database status is "Closed" and it's manually closed, keep it closed
                        // Otherwise use date-based status
                        if ($appDate->status === 'Closed' && $dateBasedStatus === 'Open') {
                            // Check if it was manually closed (updated_at is different from created_at)
                            $createdAt = Carbon::parse($appDate->created_at);
                            $updatedAt = Carbon::parse($appDate->updated_at);
                            if ($updatedAt->gt($createdAt)) {
                                $appDate->actual_status = 'Closed'; // Manually closed
                            } else {
                                $appDate->actual_status = $dateBasedStatus; // Use date-based
                            }
                        } else {
                            $appDate->actual_status = $dateBasedStatus;
                        }
                    }

                    return $appDate;
                });
            });

            // Get ALL renewal dates for this SPES batch, grouped by district and batch
            // Priority: Open status first, then most recent by created_at
            $allRenewalDates = DB::table('renewal_date_tbl')
                ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
                ->orderBy('district')
                ->orderBy('batch')
                ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc')
                ->get();

            // Group by district, then by batch
            $renewalDates = $allRenewalDates->groupBy('district')->map(function ($districtDates) {
                return $districtDates->groupBy('batch')->map(function ($batchDates) {
                    $renewalDate = $batchDates->first(); // Get the Open status first, or most recent if no Open

                    // Determine actual status based on date range and database status
                    if ($renewalDate) {
                        $dateBasedStatus = $this->getApplicationDateStatus($renewalDate->renewal_date_from, $renewalDate->renewal_date_to);

                        // If database status is "Closed" and it's manually closed, keep it closed
                        // Otherwise use date-based status
                        if ($renewalDate->status === 'Closed' && $dateBasedStatus === 'Open') {
                            // Check if it was manually closed (updated_at is different from created_at)
                            $createdAt = Carbon::parse($renewalDate->created_at);
                            $updatedAt = Carbon::parse($renewalDate->updated_at);
                            if ($updatedAt->gt($createdAt)) {
                                $renewalDate->actual_status = 'Closed'; // Manually closed
                            } else {
                                $renewalDate->actual_status = $dateBasedStatus; // Use date-based
                            }
                        } else {
                            $renewalDate->actual_status = $dateBasedStatus;
                        }
                    }

                    return $renewalDate;
                });
            });

            // Get orientation dates for this batch (grouped by district)
            $allOrientationDates = DB::table('spes_orientation_tbl')
                ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
                ->orderBy('updated_at', 'desc')
                ->get();

            // Group by district
            $orientationDate = $allOrientationDates->groupBy('district')->map(function ($districtDates) {
                return $districtDates->first(); // Get the first (or only) orientation date for each district
            });
        }

        return Inertia::render('Admin/SpesBatch', [
            'spesBatches' => $spesBatches,
            'ongoingBatch' => $ongoingBatch,
            'applicationDates' => $applicationDates,
            'renewalDates' => $renewalDates,
            'orientationDate' => $orientationDate,
        ]);
    }

    /**
     * Starts a new SPES batch (only one ongoing batch is allowed).
     */
    public function startNewBatch(Request $request)
    {
        try {
            $request->validate([
                'year' => 'required|integer|min:2022',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date',
            ]);

            $year = $request->input('year');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $spesBatch = "SPES-AY-{$year}";

            // Validate that start_date and end_date are in the same year as the batch year
            $startYear = intval(date('Y', strtotime($startDate)));
            $endYear = intval(date('Y', strtotime($endDate)));

            if ($startYear !== $year) {
                return response()->json([
                    'success' => false,
                    'message' => "Start date must be in year {$year} to match the batch {$spesBatch}."
                ]);
            }

            if ($endYear !== $year) {
                return response()->json([
                    'success' => false,
                    'message' => "End date must be in year {$year} to match the batch {$spesBatch}."
                ]);
            }

            // Check if batch already exists
            $existingBatch = DB::table('spes_batch_tbl')
                ->where('spes_batch', $spesBatch)
                ->first();

            if ($existingBatch) {
                if ($existingBatch->status === 'Completed') {
                    return response()->json([
                        'success' => false,
                        'message' => "{$spesBatch} has already ended and cannot be reused."
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => "{$spesBatch} is already ongoing."
                    ]);
                }
            }

            // Get the latest batch year to prevent creating older batches
            $latestBatch = DB::table('spes_batch_tbl')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($latestBatch) {
                // Extract year from latest batch (e.g., "SPES-AY-2025" -> 2025)
                preg_match('/SPES-AY-(\d{4})/', $latestBatch->spes_batch, $matches);
                if (isset($matches[1])) {
                    $latestYear = intval($matches[1]);

                    if ($year < $latestYear) {
                        return response()->json([
                            'success' => false,
                            'message' => "Cannot create {$spesBatch}. The latest batch is {$latestBatch->spes_batch}. New batches must have year {$latestYear} or higher to avoid confusion."
                        ]);
                    }
                }
            }

            // Create new SPES batch
            DB::table('spes_batch_tbl')->insertGetId([
                'spes_batch' => $spesBatch,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'Ongoing',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $this->ensureGroupConversation($spesBatch, $this->getActorUserId());

            return response()->json([
                'success' => true,
                'message' => "New SPES batch {$spesBatch} started successfully!"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to start new batch: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ends the current SPES batch:
     * - closes stale application/renewal dates
     * - prevents ending if there are active periods or non-final applicant statuses
     * - completes/terminates deployments
     * - advances SPES availments (creates placeholders for renewal)
     * - archives final availments and marks the batch as completed
     */
    public function endBatch(Request $request)
    {
        try {
            $request->validate([
                'spes_batch' => 'required|string'
            ]);

            $spesBatch = $request->input('spes_batch');
            $today = Carbon::today();

            // Get the batch record
            $batchRecord = DB::table('spes_batch_tbl')
                ->where('spes_batch', $spesBatch)
                ->first();

            if (!$batchRecord) {
                return response()->json([
                    'success' => false,
                    'message' => "SPES batch {$spesBatch} not found."
                ]);
            }

            if ($batchRecord->status === 'Completed') {
                return response()->json([
                    'success' => false,
                    'message' => "{$spesBatch} has already been completed."
                ]);
            }

            // Check if there are any active (Open) application dates.
            // Some records may still be marked as "Open" even if the date range already ended.
            // Only block ending the batch if the period is truly open based on the date range.
            $openApplicationDates = DB::table('application_date_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->where('status', 'Open')
                ->get();

            $activeApplicationDates = $openApplicationDates->filter(function ($row) use ($today) {
                $from = Carbon::parse($row->application_date_from);
                $to = Carbon::parse($row->application_date_to);
                return $today->gte($from) && $today->lte($to);
            });

            $staleApplicationDateIds = $openApplicationDates
                ->reject(function ($row) use ($today) {
                    $from = Carbon::parse($row->application_date_from);
                    $to = Carbon::parse($row->application_date_to);
                    return $today->gte($from) && $today->lte($to);
                })
                ->pluck('application_date_id');

            if ($staleApplicationDateIds->count() > 0) {
                DB::table('application_date_tbl')
                    ->whereIn('application_date_id', $staleApplicationDateIds)
                    ->update([
                        'status' => 'Closed',
                        'updated_at' => now(),
                    ]);
            }

            if ($activeApplicationDates->count() > 0) {
                $districts = $activeApplicationDates->pluck('district')->unique()->values()->join(', ');
                return response()->json([
                    'success' => false,
                    'message' => "Cannot end batch {$spesBatch} because there are still active application periods for: {$districts}. Please close all application periods before ending the batch."
                ]);
            }

            // Check if there are any active (Open) renewal dates (date-range aware).
            $openRenewalDates = DB::table('renewal_date_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->where('status', 'Open')
                ->get();

            $activeRenewalDates = $openRenewalDates->filter(function ($row) use ($today) {
                $from = Carbon::parse($row->renewal_date_from);
                $to = Carbon::parse($row->renewal_date_to);
                return $today->gte($from) && $today->lte($to);
            });

            $staleRenewalDateIds = $openRenewalDates
                ->reject(function ($row) use ($today) {
                    $from = Carbon::parse($row->renewal_date_from);
                    $to = Carbon::parse($row->renewal_date_to);
                    return $today->gte($from) && $today->lte($to);
                })
                ->pluck('renewal_date_id');

            if ($staleRenewalDateIds->count() > 0) {
                DB::table('renewal_date_tbl')
                    ->whereIn('renewal_date_id', $staleRenewalDateIds)
                    ->update([
                        'status' => 'Closed',
                        'updated_at' => now(),
                    ]);
            }

            if ($activeRenewalDates->count() > 0) {
                $districts = $activeRenewalDates->pluck('district')->unique()->values()->join(', ');
                return response()->json([
                    'success' => false,
                    'message' => "Cannot end batch {$spesBatch} because there are still active renewal periods for: {$districts}. Please close all renewal periods before ending the batch."
                ]);
            }

            // Get all applicants for this SPES batch
            $allApplicants = DB::table('spes_new_applicant_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->get();

            // Check for non-final statuses in applicants
            $statusCounts = $allApplicants->groupBy('status')->map->count();
            $nonFinalStatuses = ['Pending', 'For Examination', 'Scheduled Examination', 'For Interview', 'Scheduled Interview', 'For Verification'];
            $nonFinalApplicants = [];

            foreach ($nonFinalStatuses as $status) {
                $count = (int) ($statusCounts instanceof \Illuminate\Support\Collection ? $statusCounts->get($status, 0) : 0);
                if ($count > 0) {
                    $nonFinalApplicants[] = $status . ' (' . $count . ')';
                }
            }

            if (!empty($nonFinalApplicants)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You still have applicants in: ' . implode(', ', $nonFinalApplicants) . '. Cannot end batch.'
                ]);
            }

            // Check for approved applicants that haven't been converted to SPES yet
            $approvedCount = $statusCounts['Approved'] ?? 0;
            if ($approvedCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must convert ' . $approvedCount . ' approved applicants to SPES first before ending batch.'
                ]);
            }

            // Archive rejected applicants and process SPES availments
            $result = DB::transaction(function () use ($batchRecord, $spesBatch) {
                $archivedApplicants = 0;
                $completedSpes = 0;
                $archivedSpes = 0;
                $completedDeployments = 0;

                // 1. Archive rejected applicants
                $archivedApplicants = DB::table('spes_new_applicant_tbl')
                    ->where('spes_batch_id', $batchRecord->spes_batch_id)
                    ->where('status', 'Rejected')
                    ->update(['status' => 'Archived']);

                // 2. Complete all deployed SPES deployments for this batch
                $completedDeployments = DB::table('deployment_tbl')
                    ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                    ->where('spes_tbl.spes_batch_id', $batchRecord->spes_batch_id)
                    ->where('deployment_tbl.status', 'Deployed')
                    ->update([
                        'deployment_tbl.status' => 'Completed',
                        'deployment_tbl.end_date' => now(),
                        'deployment_tbl.updated_at' => now()
                    ]);


                // 2b. Terminate all undeployed SPES deployments for this batch
                $terminatedDeployments = DB::table('deployment_tbl')
                    ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                    ->where('spes_tbl.spes_batch_id', $batchRecord->spes_batch_id)
                    ->where('deployment_tbl.status', 'Undeployed')
                    ->update([
                        'deployment_tbl.status' => 'Terminated',
                        'deployment_tbl.end_date' => now(),
                        'deployment_tbl.updated_at' => now()
                    ]);


                // 3. Require another ongoing batch to advance SPES to
                // User must manually create the next batch BEFORE ending the current batch
                $nextOngoingBatch = DB::table('spes_batch_tbl')
                    ->where('status', 'Ongoing')
                    ->where('spes_batch_id', '!=', $batchRecord->spes_batch_id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                // If there is no next ongoing batch, proceed and keep placeholders in the current batch.
                // They will be re-anchored to the next batch during renewal completion.


                // 4. Handle SPES Management - Get all SPES with any active 'Ongoing' sub‑availment
                // Some records may not have the main spes_availment_tbl.status set to 'Ongoing',
                // but one of the sub‑availment status fields can still be 'Ongoing'. Include those too.
                $spesWithOngoingAvailment = DB::table('spes_tbl')
                    ->join('spes_availment_tbl', 'spes_tbl.spes_id', '=', 'spes_availment_tbl.spes_id')
                    // Join child availment tables to detect ongoing directly in child when parent flags are inconsistent
                    ->leftJoin('1st_availment_tbl as a1', 'spes_availment_tbl.1st_availment_id', '=', 'a1.1st_availment_id')
                    ->leftJoin('2nd_availment_tbl as a2', 'spes_availment_tbl.2nd_availment_id', '=', 'a2.2nd_availment_id')
                    ->leftJoin('3rd_availment_tbl as a3', 'spes_availment_tbl.3rd_availment_id', '=', 'a3.3rd_availment_id')
                    ->leftJoin('4th_availment_tbl as a4', 'spes_availment_tbl.4th_availment_id', '=', 'a4.4th_availment_id')
                    ->where('spes_tbl.spes_batch_id', $batchRecord->spes_batch_id)
                    ->where(function ($q) {
                        $q->where('spes_availment_tbl.status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.1st_availment_status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.2nd_availment_status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.3rd_availment_status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.4th_availment_status', 'Ongoing')
                          // Fallback: detect ongoing directly from child tables
                          ->orWhere('a1.status', 'Ongoing')
                          ->orWhere('a2.status', 'Ongoing')
                          ->orWhere('a3.status', 'Ongoing')
                          ->orWhere('a4.status', 'Ongoing');
                    })
                    ->select(
                        'spes_tbl.*',
                        'spes_availment_tbl.availment_id',
                        'spes_availment_tbl.classification as availment_classification',
                        'spes_availment_tbl.1st_availment_id',
                        'spes_availment_tbl.1st_availment_status',
                        'spes_availment_tbl.2nd_availment_id',
                        'spes_availment_tbl.2nd_availment_status',
                        'spes_availment_tbl.3rd_availment_id',
                        'spes_availment_tbl.3rd_availment_status',
                        'spes_availment_tbl.4th_availment_id',
                        'spes_availment_tbl.4th_availment_status',
                        'spes_availment_tbl.status as availment_status',
                        // Expose child statuses for detection fallback
                        DB::raw('a1.status as child_1st_status'),
                        DB::raw('a2.status as child_2nd_status'),
                        DB::raw('a3.status as child_3rd_status'),
                        DB::raw('a4.status as child_4th_status')
                    )
                    ->get();

                // Disable foreign key checks for processing
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');

                try {
                    foreach ($spesWithOngoingAvailment as $spes) {

                        // Determine current availment
                        $currentAvailment = null;
                        $isFinalAvailment = false;

                        if ($spes->{'1st_availment_status'} === 'Ongoing' || ($spes->child_1st_status ?? null) === 'Ongoing') {
                            $currentAvailment = '1st';
                        } elseif ($spes->{'2nd_availment_status'} === 'Ongoing' || ($spes->child_2nd_status ?? null) === 'Ongoing') {
                            $currentAvailment = '2nd';
                        } elseif ($spes->{'3rd_availment_status'} === 'Ongoing' || ($spes->child_3rd_status ?? null) === 'Ongoing') {
                            $currentAvailment = '3rd';
                        } elseif ($spes->{'4th_availment_status'} === 'Ongoing' || ($spes->child_4th_status ?? null) === 'Ongoing') {
                            $currentAvailment = '4th';
                        }

                        if (!$currentAvailment) {
                            continue;
                        }


                        // Check if this is the final availment
                        // 4th availment is final for ALL SPES regardless of classification
                        if ($currentAvailment === '4th') {
                            $isFinalAvailment = true;
                        }

                        if ($isFinalAvailment) {
                            // Complete the current availment
                            $availmentStatusField = $currentAvailment . '_availment_status';
                            DB::table('spes_availment_tbl')
                                ->where('availment_id', $spes->availment_id)
                                ->update([
                                    $availmentStatusField => 'Completed',
                                    'status' => 'Archived',
                                    'updated_at' => now()
                                ]);

                            // Update individual availment table record
                            $availmentTable = $currentAvailment . '_availment_tbl';
                            $availmentIdField = $currentAvailment . '_availment_id';
                            $currentAvailmentId = $spes->{$availmentIdField};

                            if ($currentAvailmentId) {
                                DB::table($availmentTable)
                                    ->where($availmentIdField, $currentAvailmentId)
                                    ->update([
                                        'status' => 'Completed',
                                        'spes_batch_id' => $batchRecord->spes_batch_id,
                                        'updated_at' => now()
                                    ]);
                            }

                            // Archive SPES record
                            DB::table('spes_tbl')
                                ->where('spes_id', $spes->spes_id)
                                ->update(['status' => 'Archived']);

                            // Archive user account
                            DB::table('users')
                                ->where('user_id', $spes->user_id)
                                ->update(['status' => 'Archived']);

                            $archivedSpes++;
                        } else {

                            // Advance to next availment
                            $nextAvailmentMap = [
                                '1st' => '2nd',
                                '2nd' => '3rd',
                                '3rd' => '4th'
                            ];

                            $nextAvailment = $nextAvailmentMap[$currentAvailment] ?? null;

                            if ($nextAvailment) {
                                // Create next availment record (doesn't need a next batch to exist)
                                $nextAvailmentTable = $nextAvailment . '_availment_tbl';
                                $nextAvailmentIdField = $nextAvailment . '_availment_id';

                                // Use next ongoing batch if available; otherwise, keep in current batch
                                $nextBatchId = $nextOngoingBatch ? $nextOngoingBatch->spes_batch_id : $batchRecord->spes_batch_id;

                                // Create placeholder for next availment with null dates (set during Continue Renewal)
                                $nextAvailmentId = DB::table($nextAvailmentTable)->insertGetId([
                                    'spes_id' => $spes->spes_id,
                                    'spes_batch_id' => $nextBatchId, // Move to next batch if available
                                    'avail_from' => null,
                                    'avail_to' => null,
                                    'status' => 'For Renewal',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);


                                // Update spes_availment_tbl
                                $currentStatusField = $currentAvailment . '_availment_status';
                                $nextStatusField = $nextAvailment . '_availment_status';

                                $parentUpdated = DB::table('spes_availment_tbl')
                                    ->where('availment_id', $spes->availment_id)
                                    ->update([
                                        $currentStatusField => 'Completed',
                                        $nextAvailmentIdField => $nextAvailmentId,
                                        $nextStatusField => 'For Renewal',
                                        'status' => 'For Renewal',
                                        'updated_at' => now()
                                    ]);


                                // Update current availment table record to Completed
                                $currentAvailmentTable = $currentAvailment . '_availment_tbl';
                                $currentAvailmentIdField = $currentAvailment . '_availment_id';
                                $currentAvailmentId = $spes->{$currentAvailmentIdField};

                                    if ($currentAvailmentId) {
                                        $childCurrentUpdated = DB::table($currentAvailmentTable)
                                            ->where($currentAvailmentIdField, $currentAvailmentId)
                                            ->update([
                                                'status' => 'Completed',
                                                'spes_batch_id' => $batchRecord->spes_batch_id,
                                                'updated_at' => now()
                                            ]);
                                    }

                                // NOTE: Deployment placeholder will be created during renewal process
                                // NOT during batch ending, to avoid duplicate deployments


                                // Create renewal requirements
                                $this->createOrUpdateRenewalRequirements($spes->spes_id);

                                // Update SPES status to For Renewal and move to next batch if available
                                $spesTableUpdated = DB::table('spes_tbl')
                                    ->where('spes_id', $spes->spes_id)
                                    ->update([
                                        'status' => 'For Renewal',
                                        'spes_batch_id' => $nextBatchId, // Move to next batch
                                        'updated_at' => now()
                                    ]);


                                $completedSpes++;
                            }
                        }
                    }

                    // Handle Paused Renewal SPES: do NOT advance availment; only set status back to 'For Renewal'
                    // IMPORTANT: This only updates spes_tbl.status, NO changes to availment tables (spes_availment_tbl, *_availment_tbl)
                    // Move Paused Renewal scholars to the next ongoing batch if available; otherwise, keep in current batch
                    $targetBatchId = $nextOngoingBatch ? $nextOngoingBatch->spes_batch_id : $batchRecord->spes_batch_id;

                    // Direct bulk update: Change ALL Paused Renewal to For Renewal and anchor to target batch
                    $pausedUpdated = DB::table('spes_tbl')
                        ->where('status', 'Paused Renewal')
                        ->update([
                            'status' => 'For Renewal',
                            'spes_batch_id' => $targetBatchId,
                            'updated_at' => now()
                        ]);

                    // Also normalize availment-level status for paused SPES back to 'For Renewal' (without advancing)
                    // 1) Get the affected SPES IDs (those moved from Paused Renewal -> For Renewal)
                    $pausedSpesIds = DB::table('spes_tbl')
                        ->where('spes_batch_id', $targetBatchId)
                        ->where('status', 'For Renewal') // after the update above
                        ->pluck('spes_id');

                    if ($pausedSpesIds->isNotEmpty()) {
                        // 2) Ensure the main availment record is 'For Renewal' (if it was set to 'Paused Renewal')
                        $availmentMainReset = DB::table('spes_availment_tbl')
                            ->whereIn('spes_id', $pausedSpesIds)
                            ->where('status', 'Paused Renewal')
                            ->update([
                                'status' => 'For Renewal',
                                'updated_at' => now(),
                            ]);

                        // 3) Ensure any paused sub-availment status fields are reset to 'For Renewal'
                        $firstReset = DB::table('spes_availment_tbl')
                            ->whereIn('spes_id', $pausedSpesIds)
                            ->where('1st_availment_status', 'Paused Renewal')
                            ->update([
                                '1st_availment_status' => 'For Renewal',
                                'updated_at' => now(),
                            ]);

                        $secondReset = DB::table('spes_availment_tbl')
                            ->whereIn('spes_id', $pausedSpesIds)
                            ->where('2nd_availment_status', 'Paused Renewal')
                            ->update([
                                '2nd_availment_status' => 'For Renewal',
                                'updated_at' => now(),
                            ]);

                        $thirdReset = DB::table('spes_availment_tbl')
                            ->whereIn('spes_id', $pausedSpesIds)
                            ->where('3rd_availment_status', 'Paused Renewal')
                            ->update([
                                '3rd_availment_status' => 'For Renewal',
                                'updated_at' => now(),
                            ]);

                        $fourthReset = DB::table('spes_availment_tbl')
                            ->whereIn('spes_id', $pausedSpesIds)
                            ->where('4th_availment_status', 'Paused Renewal')
                            ->update([
                                '4th_availment_status' => 'For Renewal',
                                'updated_at' => now(),
                            ]);

                    }

                } catch (\Exception $e) {
                    throw $e;
                } finally {
                    DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                }

                // Mark current batch as completed
                DB::table('spes_batch_tbl')
                    ->where('spes_batch_id', $batchRecord->spes_batch_id)
                    ->update([
                        'status' => 'Completed',
                        'updated_at' => now()
                    ]);

                return [
                    'archivedApplicants' => $archivedApplicants,
                    'completedSpes' => $completedSpes,
                    'archivedSpes' => $archivedSpes,
                    'completedDeployments' => $completedDeployments,
                    'terminatedDeployments' => $terminatedDeployments,
                ];
            });

            // Archive announcements for this batch
            DB::table('announcements_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->update([
                    'status' => 'Archived',
                    'updated_at' => now()
                ]);

            // Build success message
            $message = "SPES batch {$spesBatch} ended successfully.";

            return response()->json([
                'success' => true,
                'message' => $message
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to end batch: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create or update renewal requirements for a SPES
     */
    private function createOrUpdateRenewalRequirements($spesId)
    {
        try {

            // Check if SPES already has renewal requirements
            $existingRequirements = DB::table('renewal_requirement_tbl')
                ->where('spes_id', $spesId)
                ->first();

            if ($existingRequirements) {

                // Update existing requirements to Incomplete status
                DB::table('renewal_requirement_tbl')
                    ->where('spes_id', $spesId)
                    ->update([
                        'renewal_folder1_status' => 'Incomplete',
                        'renewal_folder2_status' => 'Incomplete',
                        'renewal_folder3_status' => 'Incomplete',
                        'renewal_folder4_status' => 'Incomplete',
                        'due_date' => now()->addDays(30),
                        'updated_at' => now()
                    ]);

                // Update individual folder records to Not Submitted
                $this->updateRenewalFoldersToNotSubmitted($existingRequirements);

            } else {

                // Create new renewal folder records
                $folder1Id = $this->createRenewalFolder1();
                $folder2Id = $this->createRenewalFolder2();
                $folder3Id = $this->createRenewalFolder3();
                $folder4Id = $this->createRenewalFolder4();

                // Create renewal requirements record
                DB::table('renewal_requirement_tbl')->insert([
                    'spes_id' => $spesId,
                    'renewal_folder1_id' => $folder1Id,
                    'renewal_folder1_status' => 'Incomplete',
                    'renewal_folder2_id' => $folder2Id,
                    'renewal_folder2_status' => 'Incomplete',
                    'renewal_folder3_id' => $folder3Id,
                    'renewal_folder3_status' => 'Incomplete',
                    'renewal_folder4_id' => $folder4Id,
                    'renewal_folder4_status' => 'Incomplete',
                    'due_date' => now()->addDays(30),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);


            }

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Create renewal folder1 record
     */
    private function createRenewalFolder1()
    {
        return DB::table('renewal_folder1_tbl')->insertGetId([
            'application_form' => 'Not Submitted',
            'employment_cert' => 'Not Submitted',
            'school_cert' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Create renewal folder2 record
     */
    private function createRenewalFolder2()
    {
        return DB::table('renewal_folder2_tbl')->insertGetId([
            '1st_sem_regform' => 'Not Submitted',
            '2nd_sem_regform' => 'Not Submitted',
            '1st_sem_cog' => 'Not Submitted',
            '1st_quarter_cog' => 'Not Submitted',
            '1st_quarter_coe' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Create renewal folder3 record
     */
    private function createRenewalFolder3()
    {
        return DB::table('renewal_folder3_tbl')->insertGetId([
            'birth_cert' => 'Not Submitted',
            'brgy_indigency' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Create renewal folder4 record
     */
    private function createRenewalFolder4()
    {
        return DB::table('renewal_folder4_tbl')->insertGetId([
            'endorsement_renewal' => 'Not Submitted',
            'application_form' => 'Not Submitted',
            'coe' => 'Not Submitted',
            'school_cert' => 'Not Submitted',
            '1st_sem_regform' => 'Not Submitted',
            '2nd_sem_regform' => 'Not Submitted',
            'brgy_indigency' => 'Not Submitted',
            '1st_sem_cog' => 'Not Submitted',
            '1st_quarter_cog' => 'Not Submitted',
            '1st_quarter_coe' => 'Not Submitted',
            'birth_cert' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Update existing renewal folder records to Not Submitted status
     */
    private function updateRenewalFoldersToNotSubmitted($requirements)
    {
        // Update folder1
        if ($requirements->renewal_folder1_id) {
            DB::table('renewal_folder1_tbl')
                ->where('renewal_folder1_id', $requirements->renewal_folder1_id)
                ->update([
                    'application_form' => 'Not Submitted',
                    'employment_cert' => 'Not Submitted',
                    'school_cert' => 'Not Submitted',
                    'updated_at' => now()
                ]);
        }

        // Update folder2
        if ($requirements->renewal_folder2_id) {
            DB::table('renewal_folder2_tbl')
                ->where('renewal_folder2_id', $requirements->renewal_folder2_id)
                ->update([
                    '1st_sem_regform' => 'Not Submitted',
                    '2nd_sem_regform' => 'Not Submitted',
                    '1st_sem_cog' => 'Not Submitted',
                    '1st_quarter_cog' => 'Not Submitted',
                    '1st_quarter_coe' => 'Not Submitted',
                    'updated_at' => now()
                ]);
        }

        // Update folder3
        if ($requirements->renewal_folder3_id) {
            DB::table('renewal_folder3_tbl')
                ->where('renewal_folder3_id', $requirements->renewal_folder3_id)
                ->update([
                    'birth_cert' => 'Not Submitted',
                    'brgy_indigency' => 'Not Submitted',
                    'updated_at' => now()
                ]);
        }

        // Update folder4
        if ($requirements->renewal_folder4_id) {
            DB::table('renewal_folder4_tbl')
                ->where('renewal_folder4_id', $requirements->renewal_folder4_id)
                ->update([
                    'endorsement_renewal' => 'Not Submitted',
                    'application_form' => 'Not Submitted',
                    'coe' => 'Not Submitted',
                    'school_cert' => 'Not Submitted',
                    '1st_sem_regform' => 'Not Submitted',
                    '2nd_sem_regform' => 'Not Submitted',
                    'brgy_indigency' => 'Not Submitted',
                    '1st_sem_cog' => 'Not Submitted',
                    '1st_quarter_cog' => 'Not Submitted',
                    '1st_quarter_coe' => 'Not Submitted',
                    'birth_cert' => 'Not Submitted',
                    'updated_at' => now()
                ]);
        }
    }

    /**
     * Get batch statistics for display
     */
    public function getBatchStatistics(Request $request)
    {
        try {
            $spesBatch = $request->input('spes_batch');

            if (!$spesBatch) {
                return response()->json([
                    'success' => false,
                    'message' => 'SPES batch is required'
                ]);
            }

            // Get the batch record
            $batchRecord = DB::table('spes_batch_tbl')
                ->where('spes_batch', $spesBatch)
                ->first();

            if (!$batchRecord) {
                return response()->json([
                    'success' => false,
                    'message' => 'SPES batch not found'
                ]);
            }

            $statistics = [];

            // Get counts for this batch
            // Count SPES students who are for renewal (status = 'For Renewal')
            $totalRenewalSpes = DB::table('spes_availment_tbl')
                ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                ->where('spes_tbl.spes_batch_id', $batchRecord->spes_batch_id)
                ->where('spes_availment_tbl.status', 'For Renewal')
                ->count();

            $totalApplicants = DB::table('spes_new_applicant_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->count();

            $pendingApplicants = DB::table('spes_new_applicant_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->where('status', 'Pending')
                ->count();

            $approvedApplicants = DB::table('spes_new_applicant_tbl')
                ->where('spes_batch_id', $batchRecord->spes_batch_id)
                ->where('status', 'Approved')
                ->count();

            return response()->json([
                'success' => true,
                'statistics' => [
                    'total_renewal_spes' => $totalRenewalSpes,
                    'total_applicants' => $totalApplicants,
                    'pending_applicants' => $pendingApplicants,
                    'approved_applicants' => $approvedApplicants,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get batch statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Set or update application dates for SPES batch
     */
    public function setApplicationDates(Request $request)
    {
        try {

            $request->validate([
                'spes_batch_id' => 'required|integer|exists:spes_batch_tbl,spes_batch_id',
                'dates' => 'required|array|min:1',
                'dates.0.district' => 'required|in:Local,Provincial',
                'dates.0.batch' => 'required|string|max:10',
                'dates.0.application_date_from' => 'required|date',
                'dates.0.application_date_to' => 'required|date|after:dates.0.application_date_from',
                'is_reopen' => 'boolean',
                'reopen_mode' => 'nullable|in:extend,nextbatch',
            ]);

            // Check if batch already exists for this district and SPES batch
            $spesBatchId = $request->input('spes_batch_id');
            $dates = $request->input('dates');
            $isReopen = $request->input('is_reopen', false);
            $reopenMode = $request->input('reopen_mode', null);

            // Only check for duplicates if not reopening
            if (!$isReopen) {
                foreach ($dates as $dateConfig) {
                    $existingBatch = DB::table('application_date_tbl')
                        ->where('spes_batch_id', $spesBatchId)
                        ->where('district', $dateConfig['district'])
                        ->where('batch', $dateConfig['batch'])
                        ->first();

                    if ($existingBatch) {
                        return response()->json([
                            'success' => false,
                            'message' => "Batch '{$dateConfig['batch']}' already exists for {$dateConfig['district']} district in this SPES batch. Please choose a different batch number or use 'Reopen Application' to extend/update existing batches."
                        ], 422);
                    }
                }
            }

            DB::transaction(function () use ($spesBatchId, $dates, $isReopen, $reopenMode) {
                foreach ($dates as $dateConfig) {
                    if ($isReopen && $reopenMode === 'nextbatch') {
                        // NEXT BATCH: Close existing and create NEW record with incremented batch
                        // First, close any existing Open application dates for this district
                        DB::table('application_date_tbl')
                            ->where('spes_batch_id', $spesBatchId)
                            ->where('district', $dateConfig['district'])
                            ->where('status', 'Open')
                            ->update([
                                'status' => 'Closed',
                                'updated_at' => now(),
                            ]);

                        // Insert NEW application date record with next batch
                        DB::table('application_date_tbl')->insert([
                            'spes_batch_id' => $spesBatchId,
                            'batch' => $dateConfig['batch'], // Already incremented in frontend
                            'district' => $dateConfig['district'],
                            'application_date_from' => $dateConfig['application_date_from'],
                            'application_date_to' => $dateConfig['application_date_to'],
                            'status' => $this->getApplicationDateStatus($dateConfig['application_date_from'], $dateConfig['application_date_to']),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Close any existing Open renewal dates and create NEW renewal date
                        DB::table('renewal_date_tbl')
                            ->where('spes_batch_id', $spesBatchId)
                            ->where('district', $dateConfig['district'])
                            ->where('status', 'Open')
                            ->update([
                                'status' => 'Closed',
                                'updated_at' => now(),
                            ]);

                        DB::table('renewal_date_tbl')->insert([
                            'spes_batch_id' => $spesBatchId,
                            'batch' => $dateConfig['batch'], // Same incremented batch
                            'district' => $dateConfig['district'],
                            'renewal_date_from' => $dateConfig['application_date_from'],
                            'renewal_date_to' => $dateConfig['application_date_to'],
                            'status' => $this->getApplicationDateStatus($dateConfig['application_date_from'], $dateConfig['application_date_to']),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else if ($isReopen && $reopenMode === 'extend') {
                        // EXTEND: Close existing and create NEW record with SAME batch
                        // First, close any existing Open application dates for this district
                        DB::table('application_date_tbl')
                            ->where('spes_batch_id', $spesBatchId)
                            ->where('district', $dateConfig['district'])
                            ->where('status', 'Open')
                            ->update([
                                'status' => 'Closed',
                                'updated_at' => now(),
                            ]);

                        // Insert NEW application date record with same batch
                        DB::table('application_date_tbl')->insert([
                            'spes_batch_id' => $spesBatchId,
                            'batch' => $dateConfig['batch'], // Same batch number
                            'district' => $dateConfig['district'],
                            'application_date_from' => $dateConfig['application_date_from'],
                            'application_date_to' => $dateConfig['application_date_to'],
                            'status' => 'Open',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Close any existing Open renewal dates and create NEW renewal date
                        DB::table('renewal_date_tbl')
                            ->where('spes_batch_id', $spesBatchId)
                            ->where('district', $dateConfig['district'])
                            ->where('status', 'Open')
                            ->update([
                                'status' => 'Closed',
                                'updated_at' => now(),
                            ]);

                        DB::table('renewal_date_tbl')->insert([
                            'spes_batch_id' => $spesBatchId,
                            'batch' => $dateConfig['batch'], // Same batch number
                            'district' => $dateConfig['district'],
                            'renewal_date_from' => $dateConfig['application_date_from'],
                            'renewal_date_to' => $dateConfig['application_date_to'],
                            'status' => 'Open',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        // NORMAL CREATE: Always create new record (duplicate check already done above)
                        DB::table('application_date_tbl')->insert([
                            'spes_batch_id' => $spesBatchId,
                            'batch' => $dateConfig['batch'],
                            'district' => $dateConfig['district'],
                            'application_date_from' => $dateConfig['application_date_from'],
                            'application_date_to' => $dateConfig['application_date_to'],
                            'status' => $this->getApplicationDateStatus($dateConfig['application_date_from'], $dateConfig['application_date_to']),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Also create new renewal date with the same dates
                        DB::table('renewal_date_tbl')->insert([
                            'spes_batch_id' => $spesBatchId,
                            'batch' => $dateConfig['batch'],
                            'district' => $dateConfig['district'],
                            'renewal_date_from' => $dateConfig['application_date_from'],
                            'renewal_date_to' => $dateConfig['application_date_to'],
                            'status' => $this->getApplicationDateStatus($dateConfig['application_date_from'], $dateConfig['application_date_to']),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });

            // Create announcements for each district
            $this->createApplicationDateAnnouncements($spesBatchId, $dates);

            // Create notifications for SPES about renewal dates
            $this->createRenewalDateNotifications($spesBatchId, $dates);

            foreach (collect($dates)->pluck('district')->unique()->values() as $district) {
                $this->ensureDistrictApplicationGroup((int) $spesBatchId, (string) $district, $this->getActorUserId());
            }

            return response()->json([
                'success' => true,
                'message' => 'Application dates set successfully!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to set application dates: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update existing application dates for a specific district and batch
     */
    public function updateApplicationDates(Request $request)
    {
        try {
            $request->validate([
                'spes_batch_id' => 'required|integer|exists:spes_batch_tbl,spes_batch_id',
                'district' => 'required|in:Local,Provincial',
                'batch' => 'required|string|max:10',
                'application_date_from' => 'required|date',
                'application_date_to' => 'required|date|after:application_date_from',
            ]);

            $spesBatchId = $request->input('spes_batch_id');
            $district = $request->input('district');
            $batch = $request->input('batch');
            $applicationDateFrom = $request->input('application_date_from');
            $applicationDateTo = $request->input('application_date_to');

            DB::beginTransaction();

            // Check if the application date record exists
            $existingApplicationDate = DB::table('application_date_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->where('batch', $batch)
                ->first();

            if (!$existingApplicationDate) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Application date record not found for {$district} {$batch}."
                ], 404);
            }

            // Update application date
            DB::table('application_date_tbl')
                ->where('application_date_id', $existingApplicationDate->application_date_id)
                ->update([
                    'application_date_from' => $applicationDateFrom,
                    'application_date_to' => $applicationDateTo,
                    'status' => $this->getApplicationDateStatus($applicationDateFrom, $applicationDateTo),
                    'updated_at' => now(),
                ]);

            // Update corresponding renewal date
            $existingRenewalDate = DB::table('renewal_date_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->where('batch', $batch)
                ->first();

            if ($existingRenewalDate) {
                DB::table('renewal_date_tbl')
                    ->where('renewal_date_id', $existingRenewalDate->renewal_date_id)
                    ->update([
                        'renewal_date_from' => $applicationDateFrom,
                        'renewal_date_to' => $applicationDateTo,
                        'status' => $this->getApplicationDateStatus($applicationDateFrom, $applicationDateTo),
                        'updated_at' => now(),
                    ]);
            }

            // Create announcements for the updated dates
            $dates = [[
                'district' => $district,
                'batch' => $batch,
                'application_date_from' => $applicationDateFrom,
                'application_date_to' => $applicationDateTo,
            ]];

            $this->createApplicationDateAnnouncements($spesBatchId, $dates);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Application dates updated successfully for {$district} {$batch}!"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update application dates: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Set or update orientation date for SPES batch
     */
    public function setOrientationDate(Request $request)
    {
        try {
            $request->validate([
                'spes_batch_id' => 'required|integer|exists:spes_batch_tbl,spes_batch_id',
                'orientation_schedule' => 'required|date',
                'orientation_location' => 'required|string|max:255',
                'orientation_building' => 'nullable|string|max:255',
                'orientation_room' => 'nullable|string|max:255',
                'district' => 'required|in:Local,Provincial',
                'include_renewals' => 'nullable|boolean',
            ]);

            $spesBatchId = $request->input('spes_batch_id');
            $district = $request->input('district');
            $includeRenewals = $request->input('include_renewals', false);

            $hasApplicationDate = DB::table('application_date_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->exists();
            if (!$hasApplicationDate) {
                return response()->json([
                    'success' => false,
                    'type' => 'info',
                    'message' => "Cannot set orientation date. Please set an application date for {$district} district first."
                ], 200);
            }

            // Check if application period is closed for this district
            $applicationDate = DB::table('application_date_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->where('status', 'Open')
                ->first();

            if ($applicationDate) {
                return response()->json([
                    'success' => false,
                    'type' => 'info',
                    'message' => "Cannot set orientation date. The application period for {$district} district is still open. Please close the application period first."
                ], 200);
            }

            DB::beginTransaction();

            // 1. Set orientation for approved applicants
            // Get all approved applicants for this batch and district
            $approvedApplicants = DB::table('spes_new_applicant_tbl')
                ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_new_applicant_tbl.spes_batch_id', $spesBatchId)
                ->where('spes_new_applicant_tbl.district', $district)
                ->where('spes_new_applicant_tbl.status', 'Approved')
                ->select('spes_info_tbl.spes_info_id')
                ->distinct()
                ->get();



            $affectedCount = 0;

            // Set orientation for each approved applicant
            foreach ($approvedApplicants as $applicant) {

                $existing = DB::table('spes_orientation_tbl')
                    ->where('spes_info_id', $applicant->spes_info_id)
                    ->where('spes_batch_id', $spesBatchId)
                    ->where('district', $district)
                    ->first();

                if ($existing) {
                    // Determine status based on schedule date
                    $status = $this->getOrientationStatus($request->input('orientation_schedule'));

                    // Update existing
                    DB::table('spes_orientation_tbl')
                        ->where('orientation_id', $existing->orientation_id)
                        ->update([
                            'orientation_schedule' => $request->input('orientation_schedule'),
                            'orientation_location' => $request->input('orientation_location'),
                            'orientation_building' => $request->input('orientation_building'),
                            'orientation_room' => $request->input('orientation_room'),
                            'results' => $status,
                            'updated_at' => now(),
                        ]);

                } else {
                    // Determine status based on schedule date
                    $status = $this->getOrientationStatus($request->input('orientation_schedule'));

                    // Create new
                    $insertedId = DB::table('spes_orientation_tbl')->insertGetId([
                        'spes_info_id' => $applicant->spes_info_id,
                        'spes_batch_id' => $spesBatchId,
                        'district' => $district,
                        'orientation_schedule' => $request->input('orientation_schedule'),
                        'orientation_location' => $request->input('orientation_location'),
                        'orientation_building' => $request->input('orientation_building'),
                        'orientation_room' => $request->input('orientation_room'),
                        'results' => $status,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                }
                $affectedCount++;
            }



            $renewalCount = 0;

            // 2. If include_renewals is checked, set orientation for "For Renewal" SPES scholars
            if ($includeRenewals) {

                // Get all SPES scholars with "For Renewal" status in the specified district
                $renewalScholars = DB::table('spes_availment_tbl')
                    ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                    ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->where('spes_availment_tbl.status', 'For Renewal')
                    ->where('spes_tbl.district', $district)
                    ->select('spes_info_tbl.spes_info_id')
                    ->distinct()
                    ->get();

                $renewalCount = $renewalScholars->count();


                // Set orientation for each renewal scholar
                foreach ($renewalScholars as $scholar) {
                    $existingScholarOrientation = DB::table('spes_orientation_tbl')
                        ->where('spes_info_id', $scholar->spes_info_id)
                        ->where('spes_batch_id', $spesBatchId)
                        ->where('district', $district)
                        ->first();

                    if ($existingScholarOrientation) {
                        // Determine status based on schedule date
                        $status = $this->getOrientationStatus($request->input('orientation_schedule'));

                        // Update existing
                        DB::table('spes_orientation_tbl')
                            ->where('orientation_id', $existingScholarOrientation->orientation_id)
                            ->update([
                                'orientation_schedule' => $request->input('orientation_schedule'),
                                'orientation_location' => $request->input('orientation_location'),
                                'orientation_building' => $request->input('orientation_building'),
                                'orientation_room' => $request->input('orientation_room'),
                                'results' => $status,
                                'updated_at' => now(),
                            ]);

                    } else {
                        // Determine status based on schedule date
                        $status = $this->getOrientationStatus($request->input('orientation_schedule'));

                        // Create new
                        $insertedId = DB::table('spes_orientation_tbl')->insertGetId([
                            'spes_info_id' => $scholar->spes_info_id,
                            'spes_batch_id' => $spesBatchId,
                            'district' => $district,
                            'orientation_schedule' => $request->input('orientation_schedule'),
                            'orientation_location' => $request->input('orientation_location'),
                            'orientation_building' => $request->input('orientation_building'),
                            'orientation_room' => $request->input('orientation_room'),
                            'results' => $status,
                            'created_at' => now(),
                            'updated_at' => now(),
                            ]);

                    }
                }

                $affectedCount += $renewalCount;
            }



            // Check if there are any SPES to set orientation for
            if ($affectedCount === 0) {
                DB::rollBack();

                // Get more specific information about why no records were found
                $approvedCount = DB::table('spes_new_applicant_tbl')
                    ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->where('spes_new_applicant_tbl.spes_batch_id', $spesBatchId)
                    ->where('spes_new_applicant_tbl.district', $district)
                    ->where('spes_new_applicant_tbl.status', 'Approved')
                    ->count();

                $renewalCount = DB::table('spes_tbl')
                    ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->join('spes_availment_tbl', 'spes_tbl.spes_id', '=', 'spes_availment_tbl.spes_id')
                    ->where('spes_tbl.spes_batch_id', $spesBatchId)
                    ->where('spes_tbl.district', $district)
                    ->where('spes_tbl.status', 'For Renewal')
                    ->count();

                $message = "No SPES scholars found for {$district} district. ";
                $message .= "Found {$approvedCount} approved applicants and {$renewalCount} renewal SPES scholars. ";
                $message .= "Make sure you have approved applicants or renewal SPES scholars before setting orientation date.";

                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'debug_info' => [
                        'batch_id' => $spesBatchId,
                        'district' => $district,
                        'approved_applicants' => $approvedCount,
                        'renewal_scholars' => $renewalCount,
                        'include_renewals' => $includeRenewals
                    ]
                ], 400);
            }

            DB::commit();

            // Create orientation announcement for the district
            $this->createOrientationDateAnnouncement($spesBatchId, $district, $request->input('orientation_schedule'), $request->input('orientation_location'), $request->input('orientation_building'), $request->input('orientation_room'));

            $this->ensureDistrictApplicationGroup((int) $spesBatchId, (string) $district, $this->getActorUserId());
            $this->sendOrientationMessageToDistrictGroup(
                (int) $spesBatchId,
                (string) $district,
                (string) $request->input('orientation_schedule'),
                (string) $request->input('orientation_location'),
                $request->input('orientation_building'),
                $request->input('orientation_room'),
                $this->getActorUserId()
            );

            $message = $includeRenewals
                ? "Orientation date set successfully for approved applicants and {$renewalCount} renewal SPES scholar(s)!"
                : 'Orientation date set successfully for approved applicants!';

            return response()->json([
                'success' => true,
                'message' => $message
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to set orientation date: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark orientation as done for a district
     */
    public function markOrientationAsDone(Request $request)
    {
        try {
            $spesBatchId = $request->input('spes_batch_id');
            $district = $request->input('district');

            // Simple update - just change the status
            $updatedCount = DB::table('spes_orientation_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->whereIn('results', ['Pending', 'Ongoing'])
                ->update([
                    'results' => 'Done'
                ]);

            return response()->json([
                'success' => true,
                'message' => "Orientation marked as done for {$district} district. {$updatedCount} records updated.",
                'updated_count' => $updatedCount
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark orientation as done: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Close application date for a district
     */
    public function closeApplicationDate(Request $request)
    {
        try {
            $request->validate([
                'application_date_id' => 'required|integer|exists:application_date_tbl,application_date_id',
                'district' => 'required|in:Local,Provincial',
            ]);

            $applicationDateId = $request->input('application_date_id');
            $district = $request->input('district');

            // Update application date status to Closed
            DB::table('application_date_tbl')
                ->where('application_date_id', $applicationDateId)
                ->update([
                    'status' => 'Closed',
                    'updated_at' => now(),
                ]);

            // Also close corresponding renewal date
            $applicationDate = DB::table('application_date_tbl')
                ->where('application_date_id', $applicationDateId)
                ->first();

            if ($applicationDate) {
                DB::table('renewal_date_tbl')
                    ->where('spes_batch_id', $applicationDate->spes_batch_id)
                    ->where('district', $district)
                    ->update([
                        'status' => 'Closed',
                        'updated_at' => now(),
                    ]);
            }

            return response()->json([
                'success' => true,
                'message' => "Application period for {$district} district closed successfully!"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to close application period: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create announcements for application dates
     */
    private function createApplicationDateAnnouncements($spesBatchId, $dates)
    {
        try {
            // Get SPES batch info
            $spesBatch = DB::table('spes_batch_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->first();

            if (!$spesBatch) return;

            foreach ($dates as $dateConfig) {
                $district = $dateConfig['district'];
                $batch = $dateConfig['batch'];
                $fromDate = Carbon::parse($dateConfig['application_date_from'])->format('F j, Y');
                $toDate = Carbon::parse($dateConfig['application_date_to'])->format('F j, Y');

                $title = "SPES Application Period Open - {$spesBatch->spes_batch} ({$district} District)";
                $content = "The SPES application period is now open for {$district} District - {$batch}!\n\n";
                $content .= "📅 Application Period: {$fromDate} to {$toDate}\n";
                $content .= "🏢 District: {$district}\n";
                $content .= "📋 Batch: {$batch}\n";
                $content .= "Interested applicants can now submit their applications. Please ensure you have all required documents ready.\n\n";
                $content .= "For more information, visit the PESO office or check our official announcements.";

                // Determine status based on dates
                $publishDate = Carbon::parse($dateConfig['application_date_from']);
                $expiryDate = Carbon::parse($dateConfig['application_date_to']);
                $today = Carbon::today();
                $currentYear = $today->year;

                $status = 'Published';
                $isPublished = true;

                // If expiry date has passed, archive it
                if ($expiryDate->isPast()) {
                    $status = 'Archived';
                    $isPublished = false;
                }
                // If publish date is in the future but same year, keep it published
                elseif ($publishDate->year === $currentYear && ($publishDate->isFuture() || $publishDate->isToday())) {
                    $status = 'Published';
                    $isPublished = true;
                }

                // Check if application announcement already exists for this batch and district
                $existingApplicationAnnouncement = DB::table('announcements_tbl')
                    ->where('announcement_type', 'Application')
                    ->where('spes_batch_id', $spesBatchId)
                    ->where('district', $district)
                    ->where('target_audience', 'Applicants')
                    ->first();

                if ($existingApplicationAnnouncement) {
                    // Update existing announcement
                    DB::table('announcements_tbl')
                        ->where('announcement_id', $existingApplicationAnnouncement->announcement_id)
                        ->update([
                            'title' => $title,
                            'content' => $content,
                            'priority' => 'High',
                            'publish_date' => $dateConfig['application_date_from'],
                            'expiry_date' => $dateConfig['application_date_to'],
                            'is_published' => $isPublished,
                            'status' => $status,
                            'updated_at' => now(),
                        ]);
                } else {
                    // Create new application announcement
                    DB::table('announcements_tbl')->insert([
                        'title' => $title,
                        'content' => $content,
                        'announcement_type' => 'Application',
                        'target_audience' => 'Applicants',
                        'spes_batch_id' => $spesBatchId,
                        'district' => $district,
                        'priority' => 'High',
                        'publish_date' => $dateConfig['application_date_from'],
                        'expiry_date' => $dateConfig['application_date_to'],
                        'is_published' => $isPublished,
                        'status' => $status,
                        'created_by' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Check if renewal announcement already exists for this batch and district
                $existingRenewalAnnouncement = DB::table('announcements_tbl')
                    ->where('announcement_type', 'Application')
                    ->where('spes_batch_id', $spesBatchId)
                    ->where('district', $district)
                    ->where('target_audience', 'SPES')
                    ->first();

                $renewalTitle = "SPES Renewal Period Open - {$spesBatch->spes_batch} ({$district} District)";
                $renewalContent = "The SPES renewal period is now open for {$district} District - {$batch}!\n\n";
                $renewalContent .= "📅 Renewal Period: {$fromDate} to {$toDate}\n";
                $renewalContent .= "🏢 District: {$district}\n";
                $renewalContent .= "📋 Batch: {$batch}\n";
                $renewalContent .= "Current SPES scholars can now apply for renewal. Please ensure you have completed your current availment requirements.\n\n";
                $renewalContent .= "For more information, visit the PESO office or check our official announcements.";

                if ($existingRenewalAnnouncement) {
                    // Update existing renewal announcement
                    DB::table('announcements_tbl')
                        ->where('announcement_id', $existingRenewalAnnouncement->announcement_id)
                        ->update([
                            'title' => $renewalTitle,
                            'content' => $renewalContent,
                            'priority' => 'High',
                            'publish_date' => $dateConfig['application_date_from'],
                            'expiry_date' => $dateConfig['application_date_to'],
                            'is_published' => $isPublished,
                            'status' => $status,
                            'updated_at' => now(),
                        ]);
                } else {
                    // Create new renewal announcement
                    DB::table('announcements_tbl')->insert([
                        'title' => $renewalTitle,
                        'content' => $renewalContent,
                        'announcement_type' => 'Application',
                        'target_audience' => 'SPES',
                        'spes_batch_id' => $spesBatchId,
                        'district' => $district,
                        'priority' => 'High',
                        'publish_date' => $dateConfig['application_date_from'],
                        'expiry_date' => $dateConfig['application_date_to'],
                        'is_published' => $isPublished,
                        'status' => $status,
                        'created_by' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Silent fail - announcement creation is not critical
        }
    }

    /**
     * Create announcement for orientation date
     */
    private function createOrientationDateAnnouncement($spesBatchId, $district, $schedule, $location, $building, $room)
    {
        try {
            // Get SPES batch info
            $spesBatch = DB::table('spes_batch_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->first();

            if (!$spesBatch) return;

            $scheduleDate = Carbon::parse($schedule)->format('F j, Y \a\t g:i A');
            $locationText = $building ? "{$location} - {$building}" : $location;
            if ($room) {
                $locationText .= " (Room: {$room})";
            }

            $title = "SPES Orientation Schedule - {$spesBatch->spes_batch} ({$district} District)";
            $content = "Orientation schedule has been set for {$district} District!\n\n";
            $content .= "📅 Date & Time: {$scheduleDate}\n";
            $content .= "📍 Location: {$locationText}\n";
            $content .= "🏢 District: {$district}\n";
            $content .= "📋 Batch: {$spesBatch->spes_batch}\n\n";
            $content .= "All approved applicants and renewal SPES scholars are required to attend the orientation. Please arrive on time and bring a valid ID.\n\n";
            $content .= "For any questions or concerns, please contact the PESO office.";

            // Determine status based on dates
            $scheduleDate = Carbon::parse($schedule);
            $today = Carbon::today();
            $currentYear = $today->year;

            $status = 'Published';
            $isPublished = true;

            // If schedule date has passed, archive it
            if ($scheduleDate->isPast()) {
                $status = 'Archived';
                $isPublished = false;
            }
            // If schedule date is in the future but same year, keep it published
            elseif ($scheduleDate->year === $currentYear && ($scheduleDate->isFuture() || $scheduleDate->isToday())) {
                $status = 'Published';
                $isPublished = true;
            }

            // Check if orientation announcement already exists for this batch and district
            $existingOrientationAnnouncement = DB::table('announcements_tbl')
                ->where('announcement_type', 'Orientation')
                ->where('spes_batch_id', $spesBatchId)
                ->where('district', $district)
                ->where('target_audience', 'SPES')
                ->first();

            if ($existingOrientationAnnouncement) {
                // Update existing orientation announcement
                DB::table('announcements_tbl')
                    ->where('announcement_id', $existingOrientationAnnouncement->announcement_id)
                    ->update([
                        'title' => $title,
                        'content' => $content,
                        'priority' => 'High',
                        'publish_date' => $schedule,
                        'expiry_date' => $schedule,
                        'is_published' => $isPublished,
                        'status' => $status,
                        'updated_at' => now(),
                    ]);
            } else {
                // Create new orientation announcement
                DB::table('announcements_tbl')->insert([
                    'title' => $title,
                    'content' => $content,
                    'announcement_type' => 'Orientation',
                    'target_audience' => 'SPES',
                    'spes_batch_id' => $spesBatchId,
                    'district' => $district,
                    'priority' => 'High',
                    'publish_date' => $schedule,
                    'expiry_date' => $schedule,
                    'is_published' => $isPublished,
                    'status' => $status,
                    'created_by' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            // Silent fail - announcement creation is not critical
        }
    }

    /**
     * Create notifications for SPES about renewal dates
     */
    private function createRenewalDateNotifications($spesBatchId, $dates)
    {
        try {
            // Get SPES batch info
            $spesBatch = DB::table('spes_batch_tbl')
                ->where('spes_batch_id', $spesBatchId)
                ->first();

            if (!$spesBatch) return;

            foreach ($dates as $dateConfig) {
                $district = $dateConfig['district'];
                $batch = $dateConfig['batch'];
                $fromDate = Carbon::parse($dateConfig['application_date_from'])->format('F j, Y');
                $toDate = Carbon::parse($dateConfig['application_date_to'])->format('F j, Y');

                // Get all SPES users in this district with 'For Renewal' status
                // AND who are in 2nd, 3rd, or 4th availment (not 1st availment)
                $spesUsers = DB::table('users')
                    ->join('spes_tbl', 'users.spes_id', '=', 'spes_tbl.spes_id')
                    ->join('spes_availment_tbl', 'spes_tbl.spes_id', '=', 'spes_availment_tbl.spes_id')
                    ->where('users.role', 'SPES')
                    ->where('spes_tbl.district', $district)
                    ->where('spes_tbl.status', 'For Renewal')
                    ->where(function($query) {
                        // Only get SPES who have 2nd, 3rd, or 4th availment (not null)
                        $query->whereNotNull('spes_availment_tbl.2nd_availment_id')
                              ->orWhereNotNull('spes_availment_tbl.3rd_availment_id')
                              ->orWhereNotNull('spes_availment_tbl.4th_availment_id');
                    })
                    ->select('users.user_id')
                    ->distinct()
                    ->get();

                if ($spesUsers->isEmpty()) {
                    continue; // Skip if no SPES found for this district
                }

                $title = "SPES Renewal Period Open - {$spesBatch->spes_batch}";
                $message = "Good news! The SPES renewal period for {$district} District is now open!\n\n";
                $message .= "📅 Renewal Period: {$fromDate} to {$toDate}\n";
                $message .= "🏢 District: {$district}\n";
                $message .= "📋 Batch: {$batch}\n\n";
                $message .= "Please prepare and submit your renewal requirements during this period. Check the 'To Submit' section in your app for the list of required documents.\n\n";
                $message .= "Don't miss this opportunity to continue your SPES journey!";

                // Create notification for each SPES user
                $notifications = [];
                foreach ($spesUsers as $spesUser) {
                    $notifications[] = [
                        'user_id' => $spesUser->user_id,
                        'title' => $title,
                        'message' => $message,
                        'type' => 'Information',
                        'is_read' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Bulk insert notifications
                if (!empty($notifications)) {
                    DB::table('notifications_tbl')->insert($notifications);
                } else {
                }
            }

        } catch (\Exception $e) {
        }
    }

    private function getActorUserId(): int
    {
        $u = auth()->user();
        if ($u && isset($u->user_id)) {
            return (int) $u->user_id;
        }
        $id = auth()->id();
        return $id ? (int) $id : 0;
    }

    private function getUserDisplayName(int $userId): string
    {
        $u = DB::table('users')->where('user_id', $userId)->select(['firstname', 'lastname'])->first();
        if (!$u) return 'Admin';
        $name = trim(((string) ($u->firstname ?? '')) . ' ' . ((string) ($u->lastname ?? '')));
        return $name !== '' ? $name : 'Admin';
    }

    private function getAdminUserIds(): array
    {
        return DB::table('users')
            ->whereIn('role', ['Admin', 'Super Admin'])
            ->where('status', 'Active')
            ->pluck('user_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values()
            ->all();
    }

    private function getOrCreateGroupConversationId(string $title, int $createdByUserId, bool &$created): int
    {
        $existing = DB::table('chat_conversation_tbl')
            ->where('type', 'group')
            ->where('title', $title)
            ->select(['conversation_id'])
            ->first();

        if ($existing) {
            $created = false;
            return (int) $existing->conversation_id;
        }

        $created = true;
        return (int) DB::table('chat_conversation_tbl')->insertGetId([
            'type' => 'group',
            'title' => $title,
            'created_by_user_id' => $createdByUserId ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function addUsersToConversation(int $conversationId, array $userIds): void
    {
        $ids = collect($userIds)->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->values()->all();
        if (empty($ids)) return;

        $now = now();
        $rows = array_map(function ($uid) use ($conversationId, $now) {
            $row = [
                'conversation_id' => $conversationId,
                'user_id' => (int) $uid,
                'last_read_message_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                $row['archived_at'] = null;
            }
            return $row;
        }, $ids);

        DB::table('chat_participant_tbl')->insertOrIgnore($rows);
    }

    private function insertChatMessage(int $conversationId, int $senderUserId, string $body, string $type = 'text'): void
    {
        $row = [
            'conversation_id' => $conversationId,
            'sender_user_id' => $senderUserId,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('chat_message_tbl', 'type')) {
            $row['type'] = $type;
        }

        DB::table('chat_message_tbl')->insert($row);
        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update([
            'updated_at' => now(),
        ]);
    }

    private function ensureGroupConversation(string $title, int $actorUserId): int
    {
        $created = false;
        $conversationId = $this->getOrCreateGroupConversationId($title, $actorUserId, $created);

        $adminIds = $this->getAdminUserIds();
        if (!empty($adminIds)) {
            $this->addUsersToConversation($conversationId, $adminIds);
        } else if ($actorUserId) {
            $this->addUsersToConversation($conversationId, [$actorUserId]);
        }

        if ($created && $actorUserId) {
            $this->insertChatMessage($conversationId, $actorUserId, 'Admin ' . $this->getUserDisplayName($actorUserId) . ' has created the group.', 'system');
        }

        return $conversationId;
    }

    private function ensureDistrictApplicationGroup(int $spesBatchId, string $district, int $actorUserId): int
    {
        $batch = DB::table('spes_batch_tbl')->where('spes_batch_id', $spesBatchId)->value('spes_batch');
        $batchTitle = $batch ? (string) $batch : ('SPES Batch #' . $spesBatchId);

        $title = 'Application For ' . $district . ' - ' . $batchTitle;
        $conversationId = $this->ensureGroupConversation($title, $actorUserId);

        $applicantUserIds = DB::table('spes_new_applicant_tbl as a')
            ->join('spes_info_tbl as si', 'a.spes_info_id', '=', 'si.spes_info_id')
            ->where('a.spes_batch_id', $spesBatchId)
            ->where('a.district', $district)
            ->where('a.status', '!=', 'Archived')
            ->pluck('si.user_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $renewalUserIds = DB::table('spes_tbl')
            ->where('spes_batch_id', $spesBatchId)
            ->where('district', $district)
            ->where('status', '!=', 'Archived')
            ->pluck('user_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $this->addUsersToConversation($conversationId, array_merge($applicantUserIds, $renewalUserIds));

        return $conversationId;
    }

    private function sendOrientationMessageToDistrictGroup(int $spesBatchId, string $district, string $schedule, string $location, $building, $room, int $actorUserId): void
    {
        $conversationId = $this->ensureDistrictApplicationGroup($spesBatchId, $district, $actorUserId);
        if (!$conversationId) return;

        $senderId = $actorUserId;
        if (!$senderId) {
            $senderId = (int) (DB::table('users')->whereIn('role', ['Admin', 'Super Admin'])->where('status', 'Active')->orderBy('created_at', 'asc')->value('user_id') ?? 0);
        }
        if (!$senderId) return;

        $scheduleDate = Carbon::parse($schedule)->format('F j, Y \a\t g:i A');
        $locationText = trim((string) $location);
        $buildingText = trim((string) ($building ?? ''));
        $roomText = trim((string) ($room ?? ''));

        if ($buildingText !== '') {
            $locationText .= ' - ' . $buildingText;
        }
        if ($roomText !== '') {
            $locationText .= ' (Room: ' . $roomText . ')';
        }

        $batch = DB::table('spes_batch_tbl')->where('spes_batch_id', $spesBatchId)->value('spes_batch');
        $batchTitle = $batch ? (string) $batch : ('SPES Batch #' . $spesBatchId);

        $body = "Orientation Schedule - {$district} District\n\n";
        $body .= "Date & Time: {$scheduleDate}\n";
        $body .= "Location: {$locationText}\n";
        $body .= "Batch: {$batchTitle}\n\n";
        $body .= "Please attend on time and bring a valid ID.";

        $this->insertChatMessage($conversationId, $senderId, $body, 'text');
    }

    /**
     * Update announcement statuses based on current dates
     */
    public static function updateAnnouncementStatuses()
    {
        try {
            $today = Carbon::today();
            $currentYear = $today->year;

            // Update announcements that should be archived (expiry date has passed)
            DB::table('announcements_tbl')
                ->where('status', 'Published')
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '<', $today)
                ->update([
                    'status' => 'Archived',
                    'is_published' => false,
                    'updated_at' => now()
                ]);

            // Update announcements that should be published (publish date is present/future in same year)
            DB::table('announcements_tbl')
                ->where('status', 'Archived')
                ->where('publish_date', '>=', Carbon::create($currentYear, 1, 1))
                ->where('publish_date', '<=', Carbon::create($currentYear, 12, 31))
                ->where(function($query) use ($today) {
                    $query->where('expiry_date', '>=', $today)
                          ->orWhereNull('expiry_date');
                })
                ->update([
                    'status' => 'Published',
                    'is_published' => true,
                    'updated_at' => now()
                ]);

        } catch (\Exception $e) {
            // Silent fail
        }
    }
}
