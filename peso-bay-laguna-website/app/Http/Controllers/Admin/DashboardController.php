<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // District filter is server-side (affects all computed stats).
        // Batch filter is client-side on the dashboard page (used for charts/cards only).
        $district = $request->input('district', 'All'); // All | Local | Provincial
        $batchId = $request->input('batch_id');

        // Per-batch stats (used for the top bar chart and for client-side batch filtering)
        $spesBatchStats = $this->getSpesBatchStats($district);

        // Summary cards for the ongoing/current year (if any)
        $currentYearStats = $this->getCurrentYearStats();

        // System-wide distribution charts (district filtered)
        $deploymentStats = $this->getDeploymentStats($district);

        $applicationStats = $this->getApplicationStats($district);

        // Recent activity
        $recentActivityLogs = $this->getRecentActivityLogs();

        // Get all SPES batches for filter dropdown
        $allSpesBatches = DB::table('spes_batch_tbl')
            ->orderBy('spes_batch', 'desc')
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'spesBatchStats' => $spesBatchStats,
            'currentYearStats' => $currentYearStats,
            'deploymentStats' => $deploymentStats,
            'applicationStats' => $applicationStats,
            'recentActivityLogs' => $recentActivityLogs,
            'allSpesBatches' => $allSpesBatches,
            'filters' => [
                'district' => $district,
                'batch_id' => $batchId,
            ],
        ]);
    }

    private function getSpesBatchStats($district = 'All')
    {
        // Builds the dashboard source-of-truth per batch.
        $batches = DB::table('spes_batch_tbl')
            ->orderBy('spes_batch', 'desc')
            ->get();

        // Earliest batch (SPES-AY-2022) needs special handling in this system:
        // totals must be based on 1st_availment_tbl only, while still computing a consistent breakdown.
        $earliestBatchId = DB::table('spes_batch_tbl')
            ->orderBy('start_date', 'asc')
            ->value('spes_batch_id');

        $batchStats = [];
        foreach ($batches as $batch) {
            $counts = $this->getSpesCountsByBatchAndDistrict($batch->spes_batch_id, $district, $earliestBatchId);

            $stageCounts = $this->getAvailmentStageCounts($batch->spes_batch_id, $district, $earliestBatchId);
            $totalSpes = $stageCounts['first'] + $stageCounts['second'] + $stageCounts['third'] + $stageCounts['fourth'];
            $newSpes = $stageCounts['first'];
            $totalRenewals = $stageCounts['second'] + $stageCounts['third'] + $stageCounts['fourth'];

            $deployedCount = $this->countDeploymentStatusByBatch($batch->spes_batch_id, 'Deployed', $district);
            $undeployedCount = $this->countDeploymentStatusByBatch($batch->spes_batch_id, 'Undeployed', $district);
            $completedCount = $this->countDeploymentStatusByBatch($batch->spes_batch_id, 'Completed', $district);
            $terminatedCount = $this->countDeploymentStatusByBatch($batch->spes_batch_id, 'Terminated', $district);
            $totalDeployments = $deployedCount + $undeployedCount + $completedCount + $terminatedCount;

            // Count applicants for this batch year
            $applicantsQuery = DB::table('spes_new_applicant_tbl')
                ->where('spes_batch_id', $batch->spes_batch_id);
            if ($district !== 'All') {
                $applicantsQuery->where('district', $district);
            }
            $totalApplicants = $applicantsQuery->count();

            $approvedApplicants = (clone $applicantsQuery)
                ->where('status', 'Approved')
                ->count();
            // Include New SPES (1st availment) as Approved since they were successfully converted approved applicants
            $approvedApplicants += $newSpes;

            $pendingApplicants = (clone $applicantsQuery)
                ->where('status', 'Pending')
                ->count();
            $rejectedApplicants = (clone $applicantsQuery)
                ->where('status', 'Rejected')
                ->count();

            $batchStats[] = [
                'batch_id' => $batch->spes_batch_id,
                'batch_name' => $batch->spes_batch,
                'start_date' => $batch->start_date,
                'end_date' => $batch->end_date,
                'status' => $batch->status,
                'total_spes' => $totalSpes,
                'new_spes' => $newSpes,
                'total_renewals' => $totalRenewals,
                'total_deployments' => $totalDeployments,
                'deployed_count' => $deployedCount,
                'undeployed_count' => $undeployedCount,
                'completed_count' => $completedCount,
                'terminated_count' => $terminatedCount,
                'total_applicants' => $totalApplicants,
                'approved_applicants' => $approvedApplicants,
                'pending_applicants' => $pendingApplicants,
                'rejected_applicants' => $rejectedApplicants,
                'first_availment_count' => $stageCounts['first'],
                'second_availment_count' => $stageCounts['second'],
                'third_availment_count' => $stageCounts['third'],
                'fourth_availment_count' => $stageCounts['fourth'],
                // Series for chart
                'new_spes_local' => $counts['new_spes_local'],
                'old_spes_local' => $counts['old_spes_local'],
                'new_spes_provincial' => $counts['new_spes_provincial'],
                'old_spes_provincial' => $counts['old_spes_provincial'],
            ];
        }

        return $batchStats;
    }

    private function getAvailmentStageCounts($batchId, $district = 'All', $earliestBatchId = null)
    {
        // Stage counts are computed from the stage tables per batch.
        // We exclude "For Renewal" rows for renewal-stage counts to avoid double-counting
        // SPES that are still in the previous year's completed stage.
        $firstIds = $this->pluckAvailmentSpesIds('1st_availment_tbl', '1st_availment_tbl.spes_batch_id', $batchId, $district, false);
        $secondIdsRaw = $this->pluckAvailmentSpesIds('2nd_availment_tbl', '2nd_availment_tbl.spes_batch_id', $batchId, $district, true);
        $thirdIdsRaw = $this->pluckAvailmentSpesIds('3rd_availment_tbl', '3rd_availment_tbl.spes_batch_id', $batchId, $district, true);
        $fourthIdsRaw = $this->pluckAvailmentSpesIds('4th_availment_tbl', '4th_availment_tbl.spes_batch_id', $batchId, $district, true);

        if ($earliestBatchId !== null && (int) $batchId === (int) $earliestBatchId) {
            // Special case for the first year: totals must be based on 1st availment records only
            // but stage breakdown should remain mutually exclusive.
            $fourthIds = $fourthIdsRaw->intersect($firstIds)->values();
            $thirdIds = $thirdIdsRaw->diff($fourthIdsRaw)->intersect($firstIds)->values();
            $secondIds = $secondIdsRaw->diff($thirdIdsRaw->merge($fourthIdsRaw)->unique())->intersect($firstIds)->values();
            $firstStageIds = $firstIds->diff($secondIdsRaw->merge($thirdIdsRaw)->merge($fourthIdsRaw)->unique())->values();
        } else {
            $fourthIds = $fourthIdsRaw;
            $thirdIds = $thirdIdsRaw->diff($fourthIds)->values();
            $secondIds = $secondIdsRaw->diff($thirdIdsRaw->merge($fourthIds)->unique())->values();
            $firstStageIds = $firstIds->diff($secondIdsRaw->merge($thirdIdsRaw)->merge($fourthIds)->unique())->values();
        }

        return [
            'first' => $firstStageIds->count(),
            'second' => $secondIds->count(),
            'third' => $thirdIds->count(),
            'fourth' => $fourthIds->count(),
        ];
    }

    private function pluckAvailmentSpesIds(string $table, string $batchColumn, $batchId, string $district = 'All', bool $excludeForRenewal = false)
    {
        $q = DB::table($table)
            ->join('spes_tbl', "{$table}.spes_id", '=', 'spes_tbl.spes_id')
            ->where($batchColumn, $batchId);
        $q->where("{$table}.status", '!=', 'Archived');
        if ($excludeForRenewal) {
            // "For Renewal" rows represent a placeholder for the next stage; exclude them from stage counts.
            $q->where("{$table}.status", '!=', 'For Renewal');
        }
        if ($district !== 'All') {
            $q->where('spes_tbl.district', $district);
        }
        return $q->pluck("{$table}.spes_id")->unique()->values();
    }

    private function countSpesByAvailments($batchId, $district = 'All')
    {
        // Count unique SPES who have ANY availment in this batch
        // We need to get unique spes_id across all availment tables for this batch

        $spesIds = collect();

        // Get SPES IDs from 1st availment table
        $firstQuery = DB::table('1st_availment_tbl')
            ->join('spes_tbl', '1st_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('1st_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $firstQuery->where('spes_tbl.district', $district);
        }
        $firstAvailment = $firstQuery->pluck('1st_availment_tbl.spes_id');
        $spesIds = $spesIds->merge($firstAvailment);

        // Get SPES IDs from 2nd availment table
        $secondQuery = DB::table('2nd_availment_tbl')
            ->join('spes_tbl', '2nd_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('2nd_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $secondQuery->where('spes_tbl.district', $district);
        }
        $secondAvailment = $secondQuery->pluck('2nd_availment_tbl.spes_id');
        $spesIds = $spesIds->merge($secondAvailment);

        // Get SPES IDs from 3rd availment table
        $thirdQuery = DB::table('3rd_availment_tbl')
            ->join('spes_tbl', '3rd_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('3rd_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $thirdQuery->where('spes_tbl.district', $district);
        }
        $thirdAvailment = $thirdQuery->pluck('3rd_availment_tbl.spes_id');
        $spesIds = $spesIds->merge($thirdAvailment);

        // Get SPES IDs from 4th availment table
        $fourthQuery = DB::table('4th_availment_tbl')
            ->join('spes_tbl', '4th_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('4th_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $fourthQuery->where('spes_tbl.district', $district);
        }
        $fourthAvailment = $fourthQuery->pluck('4th_availment_tbl.spes_id');
        $spesIds = $spesIds->merge($fourthAvailment);

        // Return count of unique SPES IDs
        return $spesIds->unique()->count();
    }

    private function countRenewalsByAvailments($batchId, $district = 'All')
    {
        // Count unique SPES who are in renewal (2nd, 3rd, or 4th availment) for this batch
        // A SPES in 3rd availment also has 2nd availment, so we need unique count

        $renewalSpesIds = collect();

        // Get SPES IDs from 2nd availment table
        $secondQuery = DB::table('2nd_availment_tbl')
            ->join('spes_tbl', '2nd_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('2nd_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $secondQuery->where('spes_tbl.district', $district);
        }
        $secondAvailment = $secondQuery->pluck('2nd_availment_tbl.spes_id');
        $renewalSpesIds = $renewalSpesIds->merge($secondAvailment);

        // Get SPES IDs from 3rd availment table
        $thirdQuery = DB::table('3rd_availment_tbl')
            ->join('spes_tbl', '3rd_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('3rd_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $thirdQuery->where('spes_tbl.district', $district);
        }
        $thirdAvailment = $thirdQuery->pluck('3rd_availment_tbl.spes_id');
        $renewalSpesIds = $renewalSpesIds->merge($thirdAvailment);

        // Get SPES IDs from 4th availment table
        $fourthQuery = DB::table('4th_availment_tbl')
            ->join('spes_tbl', '4th_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('4th_availment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $fourthQuery->where('spes_tbl.district', $district);
        }
        $fourthAvailment = $fourthQuery->pluck('4th_availment_tbl.spes_id');
        $renewalSpesIds = $renewalSpesIds->merge($fourthAvailment);

        // Return count of unique renewal SPES IDs
        return $renewalSpesIds->unique()->count();
    }

    private function countDeploymentsByAvailments($batchId, $district = 'All')
    {
        $q = DB::table('deployment_tbl')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('deployment_tbl.spes_batch_id', $batchId);
        if ($district !== 'All') {
            $q->where('spes_tbl.district', $district);
        }
        return $q->count();
    }

    private function countDeployedByAvailments($batchId, $district = 'All')
    {
        $q = DB::table('deployment_tbl')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('deployment_tbl.spes_batch_id', $batchId)
            ->where('deployment_tbl.status', 'Deployed');
        if ($district !== 'All') {
            $q->where('spes_tbl.district', $district);
        }
        return $q->count();
    }

    private function countDeploymentStatusByBatch($batchId, $status, $district = 'All')
    {
        $q = DB::table('deployment_tbl')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('deployment_tbl.spes_batch_id', $batchId)
            ->where('deployment_tbl.status', $status);
        if ($district !== 'All') {
            $q->where('spes_tbl.district', $district);
        }
        return $q->count();
    }

    private function getCurrentYearStats()
    {
        $currentYear = Carbon::now()->year;

        // Get ongoing batch for current year
        $ongoingBatch = DB::table('spes_batch_tbl')
            ->where('spes_batch', 'like', "SPES-AY-{$currentYear}")
            ->where('status', 'Ongoing')
            ->first();

        if (!$ongoingBatch) {
            return [
                'has_ongoing_batch' => false,
                'total_spes' => 0,
                'total_applicants' => 0,
                'total_deployments' => 0,
                'deployed_percentage' => 0,
            ];
        }

        $totalSpes = DB::table('spes_tbl')
            ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
            ->count();

        $totalApplicants = DB::table('spes_new_applicant_tbl')
            ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
            ->count();

        $totalDeployments = DB::table('deployment_tbl')
            ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
            ->count();

        $deployedCount = DB::table('deployment_tbl')
            ->where('spes_batch_id', $ongoingBatch->spes_batch_id)
            ->where('status', 'Deployed')
            ->count();

        $deployedPercentage = $totalDeployments > 0 ? round(($deployedCount / $totalDeployments) * 100, 1) : 0;

        return [
            'has_ongoing_batch' => true,
            'ongoing_batch' => $ongoingBatch->spes_batch,
            'total_spes' => $totalSpes,
            'total_applicants' => $totalApplicants,
            'total_deployments' => $totalDeployments,
            'deployed_count' => $deployedCount,
            'deployed_percentage' => $deployedPercentage,
        ];
    }

    private function getDeploymentStats($district = 'All')
    {
        // Get deployment statistics across all batches
        $base = DB::table('deployment_tbl')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id');
        if ($district !== 'All') {
            $base = $base->where('spes_tbl.district', $district);
        }
        $totalDeployments = (clone $base)->count();
        $deployedCount = (clone $base)->where('deployment_tbl.status', 'Deployed')->count();
        $undeployedCount = (clone $base)->where('deployment_tbl.status', 'Undeployed')->count();
        $completedCount = (clone $base)->where('deployment_tbl.status', 'Completed')->count();
        $terminatedCount = (clone $base)->where('deployment_tbl.status', 'Terminated')->count();

        // Get deployment by organization type
        $deploymentsByOrgType = DB::table('deployment_tbl')
            ->join('organization_tbl', 'deployment_tbl.org_id', '=', 'organization_tbl.org_id')
            ->select('organization_tbl.org_type', DB::raw('count(*) as count'))
            ->where('deployment_tbl.status', 'Deployed')
            ->groupBy('organization_tbl.org_type')
            ->get();

        return [
            'total_deployments' => $totalDeployments,
            'deployed_count' => $deployedCount,
            'undeployed_count' => $undeployedCount,
            'completed_count' => $completedCount,
            'terminated_count' => $terminatedCount,
            'deployments_by_org_type' => $deploymentsByOrgType,
        ];
    }

    private function getApplicationStats($district = 'All')
    {
        // Get application statistics
        $appBase = DB::table('spes_new_applicant_tbl');
        if ($district !== 'All') {
            $appBase->where('district', $district);
        }
        $totalApplicants = (clone $appBase)->count();
        $approvedApplicants = (clone $appBase)->where('status', 'Approved')->count();
        $pendingApplicants = (clone $appBase)->where('status', 'Pending')->count();
        $rejectedApplicants = (clone $appBase)->where('status', 'Rejected')->count();

        // Get applications by district
        $applicationsByDistrict = DB::table('spes_new_applicant_tbl')
            ->select('district', DB::raw('count(*) as count'))
            ->groupBy('district')
            ->get();

        // Get applications by classification
        $applicationsByClassification = DB::table('spes_new_applicant_tbl')
            ->select('classification', DB::raw('count(*) as count'))
            ->groupBy('classification')
            ->get();

        return [
            'total_applicants' => $totalApplicants,
            'approved_applicants' => $approvedApplicants,
            'pending_applicants' => $pendingApplicants,
            'rejected_applicants' => $rejectedApplicants,
            'applications_by_district' => $applicationsByDistrict,
            'applications_by_classification' => $applicationsByClassification,
        ];
    }

    private function getSpesCountsByBatchAndDistrict($batchId, $district = 'All', $earliestBatchId = null)
    {
        // Used by the top bar chart series (new/old split by district).
        $firstIds = $this->pluckAvailmentSpesIds('1st_availment_tbl', '1st_availment_tbl.spes_batch_id', $batchId, $district, false);
        $oldIds = collect()
            ->merge($this->pluckAvailmentSpesIds('2nd_availment_tbl', '2nd_availment_tbl.spes_batch_id', $batchId, $district, true))
            ->merge($this->pluckAvailmentSpesIds('3rd_availment_tbl', '3rd_availment_tbl.spes_batch_id', $batchId, $district, true))
            ->merge($this->pluckAvailmentSpesIds('4th_availment_tbl', '4th_availment_tbl.spes_batch_id', $batchId, $district, true))
            ->unique()
            ->values();

        if ($earliestBatchId !== null && (int) $batchId === (int) $earliestBatchId) {
            // First year: "Total SPES" is based on 1st_availment_tbl only.
            $newIds = $firstIds->diff($oldIds)->unique()->values();
            $batchSpesIds = $firstIds; // total should follow 1st availment records
        } else {
            $newIds = $firstIds;
            $batchSpesIds = $newIds->merge($oldIds)->unique()->values();
        }

        // Split by district using spes_tbl
        $newLocal = DB::table('spes_tbl')->whereIn('spes_id', $newIds)->where('district', 'Local')->count();
        $newProv  = DB::table('spes_tbl')->whereIn('spes_id', $newIds)->where('district', 'Provincial')->count();
        $oldLocal = DB::table('spes_tbl')->whereIn('spes_id', $oldIds)->where('district', 'Local')->count();
        $oldProv  = DB::table('spes_tbl')->whereIn('spes_id', $oldIds)->where('district', 'Provincial')->count();



        if ($district === 'Local') {
            $totalSpes = $newLocal + $oldLocal;
            $totalRenewals = $oldLocal;
            $newSpes = $newLocal;
        } elseif ($district === 'Provincial') {
            $totalSpes = $newProv + $oldProv;
            $totalRenewals = $oldProv;
            $newSpes = $newProv;
        } else {
            $totalSpes = $batchSpesIds->count();
            $totalRenewals = $oldIds->count();
            $newSpes = $newIds->count();
        }

        return [
            'new_spes_local' => $newLocal,
            'old_spes_local' => $oldLocal,
            'new_spes_provincial' => $newProv,
            'old_spes_provincial' => $oldProv,
            'total_spes' => $totalSpes,
            'total_renewals' => $totalRenewals,
            'new_spes' => $newSpes,
        ];
    }

    private function getRecentActivityLogs()
    {
        return DB::table('activity_logs_tbl')
            ->leftJoin('users', 'activity_logs_tbl.user_id', '=', 'users.user_id')
            ->select(
                'activity_logs_tbl.log_id',
                'activity_logs_tbl.log_type',
                'activity_logs_tbl.action',
                'activity_logs_tbl.description',
                'activity_logs_tbl.table_name',
                'activity_logs_tbl.created_at',
                DB::raw("CONCAT(COALESCE(users.firstname,''),' ',COALESCE(users.lastname,'')) as user_name")
            )
            ->orderBy('activity_logs_tbl.created_at', 'desc')
            ->limit(10)
            ->get();
    }
}
