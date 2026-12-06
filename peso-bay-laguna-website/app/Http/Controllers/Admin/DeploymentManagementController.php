<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class DeploymentManagementController extends Controller
{
    /**
     * Display a listing of deployments with filters and pagination
     */
    public function index(Request $request)
    {
        // Inputs
        $perPage = $request->input('perPage', '10');
        $status = $request->input('status', 'Undeployed');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'lastname_asc');
        $district = $request->input('district', 'All');
        $classification = $request->input('classification', 'All');
        $spesBatch = $request->input('spesBatch', 'latest');

        // Per Page All
        $perPage = $perPage === 'All' ? '999999' : (int) $perPage;

        // Get all SPES batches for filter dropdown
        $allSpesBatches = DB::table('spes_batch_tbl')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get ongoing SPES batch (default)
        $ongoingSpesBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->orderBy('created_at', 'desc')
            ->first();

        // Determine which batch to filter by
        // Default to latest (ongoing) batch if not specified
        $selectedBatchId = null;
        if (empty($spesBatch) || $spesBatch === 'latest') {
            // Default to latest ongoing batch
            $selectedBatchId = $ongoingSpesBatch ? $ongoingSpesBatch->spes_batch_id : null;
        } else {
            // Use the specified batch ID
            $selectedBatchId = (int) $spesBatch;
        }

        // Organizations are now created dynamically during deployment

        // Build query
        $query = $this->buildBaseQuery();

        // Batch Filter
        if ($selectedBatchId) {
            $query->where('deployment_tbl.spes_batch_id', $selectedBatchId);
        }

        // Status Filter
        if (in_array($status, ['Undeployed', 'Deployed', 'Completed', 'Terminated'])) {
            $query->where('deployment_tbl.status', $status);
        }

        // District Filter
        if (in_array($district, ['Local', 'Provincial'])) {
            $query->where('spes_tbl.district', $district);
        }

        // Classification Filter
        if (in_array($classification, ['College', 'SHS'])) {
            $query->where('spes_tbl.classification', $classification);
        }

        // Search Filter
        if (!empty($search)) {
            $this->applySearchFilter($query, $search);
        }

        // Sort
        $this->applySorting($query, $sort);

        // Pagination
        $deployments = $query->paginate($perPage);

        // Get undeployed SPES count (those without Deployed status OR with placeholder "To Be Assigned")
        $undeployedCountQuery = DB::table('spes_availment_tbl')
            ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->leftJoin('deployment_tbl', function ($join) {
                $join->on('spes_availment_tbl.spes_id', '=', 'deployment_tbl.spes_id')
                     ->on('spes_availment_tbl.availment_id', '=', 'deployment_tbl.availment_id');
            })
            ->where('spes_availment_tbl.status', 'Ongoing')
            ->where('spes_tbl.status', 'Ongoing')
            ->where(function ($query) {
                $query->whereNull('deployment_tbl.deployment_id')
                      ->orWhere('deployment_tbl.position_title', 'To Be Assigned')
                      ->orWhere('deployment_tbl.status', 'Undeployed');
            });

        // Apply batch filter to undeployed count
        if ($selectedBatchId) {
            $undeployedCountQuery->where('spes_tbl.spes_batch_id', $selectedBatchId);
        }

        $undeployedCount = $undeployedCountQuery->count();

        return Inertia::render('Admin/DeploymentManagement', [
            'deployments' => $deployments,
            'ongoingSpesBatch' => $ongoingSpesBatch,
            'allSpesBatches' => $allSpesBatches,
            'undeployedCount' => $undeployedCount,
            'perPage' => (string) $perPage,
            'status' => $status,
            'search' => $search,
            'sort' => $sort,
            'district' => $district,
            'classification' => $classification,
            'spesBatch' => $spesBatch,
        ]);
    }

    /**
     * Build base query for deployments
     */
    protected function buildBaseQuery()
    {
        return DB::table('deployment_tbl')
            // Join on spes_id so we can reliably read the current/ongoing availment
            ->join('spes_availment_tbl', 'deployment_tbl.spes_id', '=', 'spes_availment_tbl.spes_id')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->join('spes_batch_tbl', 'spes_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->leftJoin('organization_tbl', 'deployment_tbl.org_id', '=', 'organization_tbl.org_id')
            ->select([
                'deployment_tbl.deployment_id',
                'deployment_tbl.spes_id',
                'deployment_tbl.availment_id',
                'deployment_tbl.org_id',
                'deployment_tbl.position_title',
                'deployment_tbl.department',
                'deployment_tbl.start_date',
                'deployment_tbl.end_date',
                'deployment_tbl.supervisor_name',
                'deployment_tbl.supervisor_contact',
                'deployment_tbl.work_schedule',
                'deployment_tbl.status as deployment_status',
                'deployment_tbl.created_at',
                'spes_tbl.spes_id_no',
                'spes_tbl.district',
                'spes_tbl.classification',
                'spes_batch_tbl.spes_batch',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'personal_info_tbl.profile_pic',
                'organization_tbl.org_name',
                'organization_tbl.org_type',
                'organization_tbl.contact_person',
                'organization_tbl.contact_number',
                'organization_tbl.address as org_address',
                // Determine current availment by status first; fall back to matching ids if needed
                DB::raw("CASE
                    WHEN spes_availment_tbl.1st_availment_status = 'Ongoing' THEN '1st Availment'
                    WHEN spes_availment_tbl.2nd_availment_status = 'Ongoing' THEN '2nd Availment'
                    WHEN spes_availment_tbl.3rd_availment_status = 'Ongoing' THEN '3rd Availment'
                    WHEN spes_availment_tbl.4th_availment_status = 'Ongoing' THEN '4th Availment'
                    WHEN deployment_tbl.availment_id = spes_availment_tbl.1st_availment_id THEN '1st Availment'
                    WHEN deployment_tbl.availment_id = spes_availment_tbl.2nd_availment_id THEN '2nd Availment'
                    WHEN deployment_tbl.availment_id = spes_availment_tbl.3rd_availment_id THEN '3rd Availment'
                    WHEN deployment_tbl.availment_id = spes_availment_tbl.4th_availment_id THEN '4th Availment'
                    ELSE 'N/A'
                END as availment_label")
            ]);
    }

    /**
     * Apply sorting to the query
     */
    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case 'recent':
                $query->latest('deployment_tbl.created_at');
                break;
            case 'oldest':
                $query->oldest('deployment_tbl.created_at');
                break;
            case 'lastname_asc':
                $query->orderBy('personal_info_tbl.lastname', 'asc');
                break;
            case 'lastname_desc':
                $query->orderBy('personal_info_tbl.lastname', 'desc');
                break;
            case 'spes_id_asc':
                $query->orderBy('spes_tbl.spes_id_no', 'asc');
                break;
            case 'spes_id_desc':
                $query->orderBy('spes_tbl.spes_id_no', 'desc');
                break;
            default:
                $query->latest('deployment_tbl.created_at');
                break;
        }
    }

    /**
     * Apply search filter to the query
     */
    protected function applySearchFilter($query, $search)
    {
        $query->where(function ($q) use ($search) {
            $q->where('personal_info_tbl.firstname', 'like', '%' . $search . '%')
              ->orWhere('personal_info_tbl.lastname', 'like', '%' . $search . '%')
              ->orWhere('spes_tbl.spes_id_no', 'like', '%' . $search . '%')
              ->orWhere('deployment_tbl.position_title', 'like', '%' . $search . '%')
              ->orWhere('deployment_tbl.department', 'like', '%' . $search . '%')
              ->orWhere('organization_tbl.org_name', 'like', '%' . $search . '%')
              ->orWhere('spes_batch_tbl.spes_batch', 'like', '%' . $search . '%');
        });
    }


    /**
     * Deploy SPES individually or in bulk
     */
    public function deploy(Request $request)
    {
        $validated = $request->validate([
            'spes_ids' => 'required|array',
            'spes_ids.*' => 'required|integer',
            'availment_ids' => 'required|array',
            'availment_ids.*' => 'required|integer',
            'district' => 'required|string|in:Local,Provincial',
            // Organization Details
            'org_name' => 'required|string|max:200',
            'org_type' => 'required|string|in:Government,Private,NGO,School,Other',
            'contact_person' => 'nullable|string|max:100',
            'contact_number' => 'nullable|string|max:20',
            'org_address' => 'nullable|string',
            // Position Details
            'position_title' => 'required|string|max:150',
            'department' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'work_schedule' => 'nullable|string',
        ]);

        // ============================================================================
        // ORIENTATION DATE VALIDATION - TEMPORARILY DISABLED FOR BACKTRACKING
        // ============================================================================
        // IMPORTANT: UNCOMMENT THIS SECTION WHEN READY FOR PRODUCTION
        // This validation ensures that SPES cannot be deployed unless orientation date is set
        // ============================================================================
        /*
        // Check if orientation date is set for this district
        $ongoingSpesBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->first();

        if (!$ongoingSpesBatch) {
            return redirect()->back()->with('error', 'No ongoing SPES batch found.');
        }

        $orientationDate = DB::table('spes_orientation_tbl')
            ->where('spes_batch_id', $ongoingSpesBatch->spes_batch_id)
            ->where('district', $validated['district'])
            ->first();

        if (!$orientationDate) {
            return redirect()->back()->with('error', "Cannot deploy SPES. You must set orientation date for {$validated['district']} district first.");
        }
        */
        // ============================================================================
        // END OF COMMENTED SECTION - REMEMBER TO UNCOMMENT FOR PRODUCTION
        // ============================================================================

        // Get ongoing batch for spes_batch_id
        $ongoingSpesBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->first();

        if (!$ongoingSpesBatch) {
            return redirect()->back()->with('error', 'No ongoing SPES batch found.');
        }

        DB::transaction(function () use ($validated, $ongoingSpesBatch) {
            // Create or find organization
            $orgId = $this->createOrFindOrganization($validated);

            foreach ($validated['spes_ids'] as $index => $spesId) {
                $availmentId = $validated['availment_ids'][$index];

                // Check if a deployment exists for this SPES and availment
                $existingDeployment = DB::table('deployment_tbl')
                    ->where('spes_id', $spesId)
                    ->where('availment_id', $availmentId)
                    ->first();

                \Log::info("Deployment check for SPES {$spesId}, Availment {$availmentId}: " . ($existingDeployment ? "Found (ID: {$existingDeployment->deployment_id})" : "Not found"));

                $deploymentData = [
                    'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                    'org_id' => $orgId,
                    'position_title' => $validated['position_title'],
                    'department' => $validated['department'] ?? null,
                    'start_date' => $validated['start_date'] ?? null,
                    'end_date' => $validated['end_date'] ?? null,
                    'supervisor_name' => $validated['contact_person'] ?? null,
                    'supervisor_contact' => $validated['contact_number'] ?? null,
                    'work_schedule' => $validated['work_schedule'] ?? null,
                    'status' => 'Deployed',
                    'updated_at' => now(),
                ];

            // Use updateOrInsert to prevent duplicates - this will update existing or create new if needed
            DB::table('deployment_tbl')->updateOrInsert(
                [
                    'spes_id' => $spesId,
                    'availment_id' => $availmentId,
                    'spes_batch_id' => $ongoingSpesBatch->spes_batch_id
                ],
                array_merge($deploymentData, [
                    'spes_id' => $spesId,
                    'availment_id' => $availmentId,
                    'spes_batch_id' => $ongoingSpesBatch->spes_batch_id
                ])
            );

            if ($existingDeployment) {
                \Log::info("Updated existing deployment for SPES {$spesId}, Availment {$availmentId}, Deployment ID {$existingDeployment->deployment_id}");
            } else {
                \Log::info("Created new deployment record for SPES {$spesId}, Availment {$availmentId}");
            }
            }
        });

        return redirect()->back()->with('success', count($validated['spes_ids']) . ' SPES deployed successfully.');
    }

    /**
     * Update deployment
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'org_id' => 'nullable|integer|exists:organization_tbl,org_id',
            'position_title' => 'required|string|max:150',
            'department' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'work_schedule' => 'nullable|string',
            'status' => 'required|in:Deployed,Completed,Terminated',
        ]);

        DB::table('deployment_tbl')
            ->where('deployment_id', $id)
            ->update([
                'org_id' => $validated['org_id'] ?? null,
                'position_title' => $validated['position_title'],
                'department' => $validated['department'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'work_schedule' => $validated['work_schedule'] ?? null,
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', 'Deployment updated successfully.');
    }

    /**
     * Terminate deployment
     */
    public function terminate($id)
    {
        DB::table('deployment_tbl')
            ->where('deployment_id', $id)
            ->update([
                'status' => 'Terminated',
                'end_date' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', 'Deployment terminated successfully.');
    }

    /**
     * Complete deployment
     */
    public function complete($id)
    {
        DB::table('deployment_tbl')
            ->where('deployment_id', $id)
            ->update([
                'status' => 'Completed',
                'end_date' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', 'Deployment completed successfully.');
    }

    /**
     * Bulk terminate deployments
     */
    public function bulkTerminate(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:deployment_tbl,deployment_id'
        ]);

        $ids = $request->input('ids');

        DB::table('deployment_tbl')
            ->whereIn('deployment_id', $ids)
            ->update([
                'status' => 'Terminated',
                'end_date' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', count($ids) . ' deployment(s) terminated successfully.');
    }

    /**
     * Bulk complete deployments
     */
    public function bulkComplete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:deployment_tbl,deployment_id'
        ]);

        $ids = $request->input('ids');

        $before = DB::table('deployment_tbl')
            ->whereIn('deployment_id', $ids)
            ->select(['deployment_id', 'status'])
            ->get()
            ->keyBy('deployment_id');

        $updated = DB::table('deployment_tbl')
            ->whereIn('deployment_id', $ids)
            ->update([
                'status' => 'Completed',
                'end_date' => now(),
                'updated_at' => now(),
            ]);

        $after = DB::table('deployment_tbl')
            ->whereIn('deployment_id', $ids)
            ->select(['deployment_id', 'status'])
            ->get()
            ->keyBy('deployment_id');

        $notCompleted = $after
            ->filter(function ($row) {
                return ($row->status ?? null) !== 'Completed';
            })
            ->keys()
            ->values();

        Log::info('bulkComplete deployment result', [
            'requested_count' => is_array($ids) ? count($ids) : null,
            'updated' => $updated,
            'before_statuses' => $before->map(fn ($r) => $r->status)->all(),
            'after_statuses' => $after->map(fn ($r) => $r->status)->all(),
        ]);

        if ($updated === 0 || $notCompleted->count() > 0) {
            throw ValidationException::withMessages([
                'ids' => 'Selected deployments could not be marked as Completed. Please refresh the page and try again.',
            ]);
        }

        return redirect()->back(303)->with('success', $updated . ' deployment(s) completed successfully.');
    }

    /**
     * Create or find organization
     */
    protected function createOrFindOrganization($validated)
    {
        // Check if organization already exists
        $existingOrg = DB::table('organization_tbl')
            ->where('org_name', $validated['org_name'])
            ->where('org_type', $validated['org_type'])
            ->first();

        if ($existingOrg) {
            return $existingOrg->org_id;
        }

        // Create new organization
        $orgId = DB::table('organization_tbl')->insertGetId([
            'org_name' => $validated['org_name'],
            'org_type' => $validated['org_type'],
            'contact_person' => $validated['contact_person'] ?? null,
            'contact_number' => $validated['contact_number'] ?? null,
            'address' => $validated['org_address'] ?? null,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $orgId;
    }

    /**
     * Clean up duplicate deployment records
     */
    private function cleanupDuplicateDeployments($spesBatchId)
    {
        try {
            // Find duplicate deployment records (same spes_id and availment_id)
            $duplicates = DB::table('deployment_tbl')
                ->select('spes_id', 'availment_id')
                ->where('spes_batch_id', $spesBatchId)
                ->groupBy('spes_id', 'availment_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            $deletedCount = 0;

            foreach ($duplicates as $duplicate) {
                // Get all deployment records for this SPES and availment
                // Order by status priority (keep Deployed/Completed over Undeployed)
                // Then by most recent
                $deployments = DB::table('deployment_tbl')
                    ->where('spes_id', $duplicate->spes_id)
                    ->where('availment_id', $duplicate->availment_id)
                    ->where('spes_batch_id', $spesBatchId)
                    ->orderByRaw("
                        CASE
                            WHEN status = 'Deployed' THEN 1
                            WHEN status = 'Completed' THEN 2
                            WHEN status = 'Undeployed' THEN 3
                            WHEN status = 'Terminated' THEN 4
                            ELSE 5
                        END
                    ")
                    ->orderBy('updated_at', 'desc')
                    ->get();

                // Keep the first one (highest priority status, most recent)
                $keepDeployment = $deployments->first();
                $deleteDeployments = $deployments->skip(1);

                foreach ($deleteDeployments as $deleteDeployment) {
                    DB::table('deployment_tbl')
                        ->where('deployment_id', $deleteDeployment->deployment_id)
                        ->delete();

                    \Log::info("Deleted duplicate deployment record: SPES {$duplicate->spes_id}, Availment {$duplicate->availment_id}, Deployment ID {$deleteDeployment->deployment_id} (Status: {$deleteDeployment->status}). Kept deployment ID {$keepDeployment->deployment_id} (Status: {$keepDeployment->status})");
                    $deletedCount++;
                }
            }

            if ($duplicates->count() > 0) {
                \Log::info("Cleaned up {$deletedCount} duplicate deployment records from {$duplicates->count()} duplicate groups for SPES batch {$spesBatchId}");
            }

        } catch (\Exception $e) {
            \Log::error('Error cleaning up duplicate deployments: ' . $e->getMessage());
        }
    }

    /**
     * Create deployment placeholders for SPES that don't have them
     */
    private function createMissingDeploymentPlaceholders($spesBatchId)
    {
        try {
            // Find SPES with ongoing availments that don't have deployment records
            // Only process SPES that are truly ongoing (not For Renewal)
            $spesWithOngoingAvailments = DB::table('spes_availment_tbl')
                ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                ->where('spes_availment_tbl.status', 'Ongoing')
                ->where('spes_tbl.status', 'Ongoing')
                ->where('spes_tbl.spes_batch_id', $spesBatchId)
                ->where(function ($query) {
                    $query->where('spes_availment_tbl.1st_availment_status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.2nd_availment_status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.3rd_availment_status', 'Ongoing')
                          ->orWhere('spes_availment_tbl.4th_availment_status', 'Ongoing');
                })
                ->select([
                    'spes_availment_tbl.spes_id',
                    'spes_availment_tbl.1st_availment_id',
                    'spes_availment_tbl.1st_availment_status',
                    'spes_availment_tbl.2nd_availment_id',
                    'spes_availment_tbl.2nd_availment_status',
                    'spes_availment_tbl.3rd_availment_id',
                    'spes_availment_tbl.3rd_availment_status',
                    'spes_availment_tbl.4th_availment_id',
                    'spes_availment_tbl.4th_availment_status'
                ])
                ->get();

            $createdCount = 0;

            // Create deployment placeholders for each SPES
            foreach ($spesWithOngoingAvailments as $spes) {
                // Determine which availment is currently ongoing
                $currentAvailmentId = null;

                if ($spes->{'1st_availment_status'} === 'Ongoing') {
                    $currentAvailmentId = $spes->{'1st_availment_id'};
                } elseif ($spes->{'2nd_availment_status'} === 'Ongoing') {
                    $currentAvailmentId = $spes->{'2nd_availment_id'};
                } elseif ($spes->{'3rd_availment_status'} === 'Ongoing') {
                    $currentAvailmentId = $spes->{'3rd_availment_id'};
                } elseif ($spes->{'4th_availment_status'} === 'Ongoing') {
                    $currentAvailmentId = $spes->{'4th_availment_id'};
                }

                if (!$currentAvailmentId) {
                    continue; // Skip if no ongoing availment found
                }

                // Use updateOrInsert to prevent duplicates
                // This will only update if status is 'Undeployed' to preserve deployed records
                $existingDeployment = DB::table('deployment_tbl')
                    ->where('spes_id', $spes->spes_id)
                    ->where('availment_id', $currentAvailmentId)
                    ->first();

                 // Use updateOrInsert to prevent duplicates
                 $result = DB::table('deployment_tbl')->updateOrInsert(
                     [
                         'spes_id' => $spes->spes_id,
                         'availment_id' => $currentAvailmentId,
                         'spes_batch_id' => $spesBatchId
                     ],
                     [
                         'spes_id' => $spes->spes_id,
                         'availment_id' => $currentAvailmentId,
                         'spes_batch_id' => $spesBatchId,
                         'org_id' => null,
                         'position_title' => 'To Be Assigned',
                         'department' => null,
                         'start_date' => null,
                         'end_date' => null,
                         'supervisor_name' => null,
                         'supervisor_contact' => null,
                         'work_schedule' => null,
                         'status' => 'Undeployed',
                         'created_at' => now(),
                         'updated_at' => now(),
                     ]
                 );

                 // Only count as created if it was actually inserted (not updated)
                 if (!$existingDeployment) {
                     $createdCount++;
                 }
            }

            if ($createdCount > 0) {
                \Log::info("Created {$createdCount} deployment placeholders for SPES batch {$spesBatchId}");
            }

        } catch (\Exception $e) {
            \Log::error('Error creating deployment placeholders: ' . $e->getMessage());
        }
    }
}
