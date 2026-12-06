<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RenewalManagementController extends Controller
{
    /**
     * Display a listing of SPES scholars for renewal with filters and pagination
     */
    public function index(Request $request)
    {
        // Auto-close expired renewal dates
        // COMMENTED OUT FOR BACKTRACKING/TESTING WITH OLD DATA
        // $this->autoCloseExpiredRenewalDates();

        // Inputs
        $perPage = $request->input('perPage', '10');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'lastname_asc');
        $classification = $request->input('classification', 'All');
        $district = $request->input('district', 'All');
        $decision = $request->input('decision', 'For Renewal');

        // Per Page All
        $perPage = $perPage === 'All' ? '999999' : (int) $perPage;

        // Get current ongoing SPES batch
        $ongoingSpesBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->orderBy('created_at', 'desc')
            ->first();

        // Get the Selected Query
        $query = $this->buildBaseQuery();

        // Filter for renewal stage in availment (keeps the list to scholars in renewal stage)
        $query->where('spes_availment_tbl.status', 'For Renewal');

        // Renewal decision filter based on spes_tbl.status
        if (in_array($decision, ['For Renewal', 'Paused Renewal', 'Continued Renewal', 'For Verification', 'Contract Signing', 'Contract Signed'])) {
            $query->where('spes_tbl.status', $decision);
        } elseif ($decision === 'For Verification') {
            // Explicitly show scholars marked For Verification
            $query->where('spes_tbl.status', 'For Verification');
        }

        // Classification Filter
        if (in_array($classification, ['College', 'SHS'])) {
            $query->where('spes_tbl.classification', $classification);
        }

        // District Filter
        if (in_array($district, ['Local', 'Provincial'])) {
            $query->where('spes_tbl.district', $district);
        }

        // Search Term
        if (!empty($search)) {
            $this->applySearchFilter($query, $search);
        }

        // Sort
        $this->applySorting($query, $sort);

        // Pagination
        $spesScholars = $query->paginate($perPage);

        return Inertia::render('Admin/RenewalManagement', [
            'spesScholars' => $spesScholars,
            'perPage' => $perPage,
            'search' => $search,
            'sort' => $sort,
            'classification' => $classification,
            'district' => $district,
            'decision' => $decision,
            'ongoingSpesBatch' => $ongoingSpesBatch ? $ongoingSpesBatch->spes_batch : null,
        ]);
    }

    // ================================================================================================
    // QUERY BUILDING METHODS
    // ================================================================================================

    /**
     * Build the base query for SPES scholars with all necessary joins
     */
    protected function buildBaseQuery()
    {
        return DB::table('spes_availment_tbl')
            ->select([
                'spes_availment_tbl.availment_id',
                'spes_availment_tbl.spes_id',
                // Derive current availment number
                DB::raw("CASE
                    WHEN spes_availment_tbl.`4th_availment_status` IN ('Ongoing','For Renewal') THEN '4th Availment'
                    WHEN spes_availment_tbl.`3rd_availment_status` IN ('Ongoing','For Renewal') THEN '3rd Availment'
                    WHEN spes_availment_tbl.`2nd_availment_status` IN ('Ongoing','For Renewal') THEN '2nd Availment'
                    ELSE '1st Availment'
                END AS avail_no"),
                'spes_availment_tbl.classification',
                'spes_availment_tbl.1st_availment_id',
                'spes_availment_tbl.1st_availment_status',
                'spes_availment_tbl.2nd_availment_id',
                'spes_availment_tbl.2nd_availment_status',
                'spes_availment_tbl.3rd_availment_id',
                'spes_availment_tbl.3rd_availment_status',
                'spes_availment_tbl.4th_availment_id',
                'spes_availment_tbl.4th_availment_status',
                'spes_availment_tbl.status',
                'spes_availment_tbl.created_at',
                'spes_tbl.spes_id_no',
                'spes_tbl.classification as spes_classification',
                'spes_tbl.district',
                'spes_tbl.status as spes_status',
                'spes_batch_tbl.spes_batch',
                'personal_info_tbl.profile_pic',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'personal_info_tbl.sex',
                'personal_info_tbl.birthdate',
                'personal_info_tbl.birthplace',
                'personal_info_tbl.age',
                'personal_info_tbl.citizenship',
                'personal_info_tbl.civil_status',
                'gsis_tbl.firstname as gsis_firstname',
                'gsis_tbl.middle as gsis_middle',
                'gsis_tbl.lastname as gsis_lastname',
                'gsis_tbl.suffix as gsis_suffix',
                'gsis_tbl.relationship as gsis_relationship',
                'beneficiary_info_tbl.beneficiary_status',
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
                'address_tbl.address_type',
                'address_tbl.house_no',
                'address_tbl.barangay',
                'address_tbl.municipality',
                'address_tbl.province',
                'address_tbl.region',
                'address_tbl.postal_code',
                'address_tbl.country',
                'skills_tbl.skill',
                'contact_tbl.phone',
                'email_tbl.email',
                'email_tbl.status as email_status',
                'socmed_tbl.socmed',
                'socmed_tbl.socmed_name',
            ])
            ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->leftJoin('1st_availment_tbl', 'spes_availment_tbl.1st_availment_id', '=', '1st_availment_tbl.1st_availment_id')
            ->leftJoin('2nd_availment_tbl', 'spes_availment_tbl.2nd_availment_id', '=', '2nd_availment_tbl.2nd_availment_id')
            ->leftJoin('3rd_availment_tbl', 'spes_availment_tbl.3rd_availment_id', '=', '3rd_availment_tbl.3rd_availment_id')
            ->leftJoin('4th_availment_tbl', 'spes_availment_tbl.4th_availment_id', '=', '4th_availment_tbl.4th_availment_id')
            ->join('spes_batch_tbl', 'spes_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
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
            ->join('skills_tbl', 'spes_info_tbl.spes_info_id', '=', 'skills_tbl.spes_info_id')
            ->join('contact_tbl', 'spes_info_tbl.spes_info_id', '=', 'contact_tbl.spes_info_id')
            ->join('email_tbl', 'spes_info_tbl.spes_info_id', '=', 'email_tbl.spes_info_id')
            ->join('socmed_tbl', 'spes_info_tbl.spes_info_id', '=', 'socmed_tbl.spes_info_id');
    }

    /**
     * Apply sorting to the query based on sort parameter
     */
    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case 'recent':
                $query->orderBy('spes_availment_tbl.created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('spes_availment_tbl.created_at', 'asc');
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
            case 'age_asc':
                $query->orderBy('personal_info_tbl.age', 'asc');
                break;
            case 'age_desc':
                $query->orderBy('personal_info_tbl.age', 'desc');
                break;
            case 'availment_asc':
                $query->orderBy('spes_availment_tbl.availment_id', 'asc');
                break;
            case 'availment_desc':
                $query->orderBy('spes_availment_tbl.availment_id', 'desc');
                break;
            case 'brgy_asc':
                $query->orderBy('address_tbl.barangay', 'asc');
                break;
            case 'brgy_desc':
                $query->orderBy('address_tbl.barangay', 'desc');
                break;
            default:
                $query->orderBy('spes_availment_tbl.created_at', 'desc');
                break;
        }
    }

    /**
     * Apply search filter to the query
     */
    protected function applySearchFilter($query, $search)
    {
        $query->where(function ($q) use ($search) {
            $q->where('spes_availment_tbl.status', 'like', '%' . $search . '%')
                ->orWhere(DB::raw('DATE_FORMAT(spes_availment_tbl.created_at, "%Y-%m-%d")'), 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.classification', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.firstname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.middle', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.lastname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.suffix', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.sex', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.age', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.spes_id_no', 'like', '%' . $search . '%')
                ->orWhere('address_tbl.barangay', 'like', '%' . $search . '%')
                ->orWhere('spes_availment_tbl.availment_id', 'like', '%' . $search . '%');
        });
    }

    /**
     * Auto-close expired renewal dates
     * TEMPORARILY DISABLED FOR BACKTRACKING/TESTING WITH OLD DATA
     */
    /* COMMENTED OUT - UNCOMMENT WHEN READY FOR PRODUCTION
    private function autoCloseExpiredRenewalDates()
    {
        $today = Carbon::today()->toDateString();

        DB::table('renewal_date_tbl')
            ->where('status', 'Open')
            ->where('renewal_date_to', '<', $today)
            ->update(['status' => 'Closed']);
    }
    */

    // ================================================================================================
    // BULK RENEW SPES SCHOLARS
    // ================================================================================================

    /**
     * Bulk renew SPES scholars (change status from "For Renewal" to "Ongoing")
     */
    public function bulkRenewScholars(Request $request)
    {
        try {
            // Validate input
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|integer|exists:spes_availment_tbl,availment_id'
            ]);

            $ids = $validated['ids'];

            // Check if there's an ongoing SPES batch
            $ongoingSpesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingSpesBatch) {
                return redirect()->back()->with('error', 'No ongoing SPES batch found. Please start a new batch first before renewing SPES scholars.');
            }

            // Get all availments to check their districts
            $availments = DB::table('spes_availment_tbl')
                ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                ->whereIn('spes_availment_tbl.availment_id', $ids)
                ->select('spes_availment_tbl.availment_id', 'spes_tbl.district')
                ->get();

            // Group by district
            $districtGroups = $availments->groupBy('district');

            // Check renewal dates and max applicants for each district
            foreach ($districtGroups as $district => $groupAvailments) {
                // Get the most recent open renewal date for this district
                $renewalDate = DB::table('renewal_date_tbl')
                    ->where('spes_batch_id', $ongoingSpesBatch->spes_batch_id)
                    ->where('district', $district)
                    ->where('status', 'Open')
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$renewalDate) {
                    return redirect()->back()->with('error', "You must set renewal date for {$district} district first before renewing SPES scholars.");
                }


                // COMMENTED OUT FOR BACKTRACKING/TESTING WITH OLD DATA
                // UNCOMMENT THESE VALIDATIONS WHEN READY FOR PRODUCTION
                /*
                if ($renewalDate->status !== 'Open') {
                    return redirect()->back()->with('error', "Renewal period for {$district} district is currently " . strtolower($renewalDate->status) . '. SPES scholars can only be renewed when the renewal period is open.');
                }

                $today = Carbon::today()->toDateString();
                $startDate = $renewalDate->renewal_date_from;
                $endDate = $renewalDate->renewal_date_to;

                if ($today < $startDate) {
                    return redirect()->back()->with('error', "Renewal period for {$district} district has not started yet. Renewals will open on " . Carbon::parse($startDate)->format('F j, Y') . '.');
                }

                if ($today > $endDate) {
                    return redirect()->back()->with('error', "Renewal period for {$district} district has ended on " . Carbon::parse($endDate)->format('F j, Y') . '. Cannot renew SPES scholars after the deadline.');
                }
                */
            }

            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_availment_tbl,availment_id'
            ]);

            $ids = $request->input('ids');

            DB::beginTransaction();

            // Get current availments
            $currentAvailments = DB::table('spes_availment_tbl')->whereIn('availment_id', $ids)->get();

            $updated = 0;
            $incompleteRequirements = [];

            // Check requirements for all SPES scholars before processing
            foreach ($currentAvailments as $availment) {
                if ($availment->status !== 'For Renewal') {
                    continue;
                }

                // Check if SPES has complete requirements
                $requirementsComplete = $this->checkSpesRequirementsComplete($availment->spes_id);

                if (!$requirementsComplete) {
                    $spes = DB::table('spes_tbl')
                        ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                        ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
                        ->where('spes_tbl.spes_id', $availment->spes_id)
                        ->select('personal_info_tbl.firstname', 'personal_info_tbl.lastname')
                        ->first();

                    if ($spes) {
                        $spesName = $spes->firstname . ' ' . $spes->lastname;
                        $incompleteRequirements[] = $spesName;
                    }
                }
            }

            // If any SPES has incomplete requirements, return info
            if (!empty($incompleteRequirements)) {
                $incompleteCount = count($incompleteRequirements);
                $totalCount = count($currentAvailments);
                $infoMessage = "Cannot renew {$incompleteCount} out of {$totalCount} SPES scholars. Please complete all required documents first.";
                return redirect()->back()->with('info', $infoMessage);
            }

            // Process each availment
            foreach ($currentAvailments as $availment) {
                if ($availment->status !== 'For Renewal') {
                    continue;
                }

                // Determine which availment we're renewing to
                $nextAvailmentNumber = null;
                $nextAvailmentIdField = null;
                $nextAvailmentStatusField = null;

                if ($availment->{'1st_availment_status'} === 'Completed' &&
                    $availment->{'2nd_availment_status'} === 'For Renewal') {
                    $nextAvailmentNumber = '2nd';
                    $nextAvailmentIdField = '2nd_availment_id';
                    $nextAvailmentStatusField = '2nd_availment_status';
                } elseif ($availment->{'2nd_availment_status'} === 'Completed' &&
                         $availment->{'3rd_availment_status'} === 'For Renewal') {
                    $nextAvailmentNumber = '3rd';
                    $nextAvailmentIdField = '3rd_availment_id';
                    $nextAvailmentStatusField = '3rd_availment_status';
                } elseif ($availment->{'3rd_availment_status'} === 'Completed' &&
                         $availment->{'4th_availment_status'} === 'For Renewal') {
                    $nextAvailmentNumber = '4th';
                    $nextAvailmentIdField = '4th_availment_id';
                    $nextAvailmentStatusField = '4th_availment_status';
                }

                if (!$nextAvailmentNumber) {
                    continue;
                }

                // Create the next availment record if it doesn't exist
                $nextAvailmentId = $availment->{$nextAvailmentIdField};
                if (!$nextAvailmentId) {
                    // Set availment dates to match the current ongoing SPES batch
                    $batchStart = Carbon::parse($ongoingSpesBatch->start_date);
                    $batchEnd = Carbon::parse($ongoingSpesBatch->end_date);

                    $tableName = $nextAvailmentNumber . '_availment_tbl';
                    $nextAvailmentId = DB::table($tableName)->insertGetId([
                        'spes_id' => $availment->spes_id,
                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                        'avail_from' => $batchStart,
                        'avail_to' => $batchEnd,
                        'status' => 'Ongoing',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    // Availment already exists (created during batch ending), update its batch ID and align dates
                    $batchStart = Carbon::parse($ongoingSpesBatch->start_date);
                    $batchEnd = Carbon::parse($ongoingSpesBatch->end_date);

                    $tableName = $nextAvailmentNumber . '_availment_tbl';
                    DB::table($tableName)
                        ->where($nextAvailmentIdField, $nextAvailmentId)
                        ->update([
                            'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                            'avail_from' => $batchStart,
                            'avail_to' => $batchEnd,
                            'updated_at' => now()
                        ]);
                }

                // Update the main availment record
                DB::table('spes_availment_tbl')
                    ->where('availment_id', $availment->availment_id)
                    ->update([
                        'status' => 'Ongoing',
                        $nextAvailmentIdField => $nextAvailmentId,
                        $nextAvailmentStatusField => 'Ongoing',
                        'updated_at' => now(),
                    ]);

                // Update the individual availment table record to 'Ongoing'
                $nextAvailmentTable = $nextAvailmentNumber . '_availment_tbl';
                $nextAvailmentIdFieldName = $nextAvailmentNumber . '_availment_id';

                DB::table($nextAvailmentTable)
                    ->where($nextAvailmentIdFieldName, $nextAvailmentId)
                    ->update([
                        'status' => 'Ongoing',
                        'updated_at' => now()
                    ]);

                // Update SPES table to move to ongoing batch and set status to Ongoing
                DB::table('spes_tbl')
                    ->where('spes_id', $availment->spes_id)
                    ->update([
                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                        'status' => 'Ongoing',
                        'updated_at' => now()
                    ]);


                // Create NEW deployment record for the new availment (don't check for existing)

                // Use updateOrInsert to prevent duplicates
                DB::table('deployment_tbl')->updateOrInsert(
                    [
                        'spes_id' => $availment->spes_id,
                        'availment_id' => $nextAvailmentId,
                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id
                    ],
                    [
                        'spes_id' => $availment->spes_id,
                        'availment_id' => $nextAvailmentId,
                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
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

                // Get the deployment ID for logging
                $deployment = DB::table('deployment_tbl')
                    ->where('spes_id', $availment->spes_id)
                    ->where('availment_id', $nextAvailmentId)
                    ->where('spes_batch_id', $ongoingSpesBatch->spes_batch_id)
                    ->first();
                $deploymentId = $deployment ? $deployment->deployment_id : null;


                $updated++;
            }

            DB::commit();

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No SPES scholars were renewed. Please check if the selected scholars are in "For Renewal" status.');
            }

            $message = $updated . ' SPES scholar(s) renewed successfully for ' . $ongoingSpesBatch->spes_batch;

            // Create notifications
            if ($updated > 0) {
                $renewedSpesIds = $currentAvailments->where('status', 'For Renewal')->pluck('spes_id')->toArray();
                $this->createNotificationsForSpes(
                    $renewedSpesIds,
                    'Renewal Successful',
                    "Congratulations! Your SPES program has been successfully renewed for {$ongoingSpesBatch->spes_batch}. Welcome back to the program!",
                    'Success'
                );

                try {
                    $userIds = DB::table('spes_tbl')
                        ->whereIn('spes_id', $renewedSpesIds)
                        ->pluck('user_id')
                        ->map(fn ($v) => (int) $v)
                        ->all();

                    if (!empty($userIds)) {
                        $conversationId = DB::table('chat_conversation_tbl')
                            ->where('type', 'group')
                            ->where('title', $ongoingSpesBatch->spes_batch)
                            ->value('conversation_id');

                        if (!$conversationId) {
                            $creatorAdminId = (int) (auth()->user()->user_id ?? auth()->id());
                            $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
                                'type' => 'group',
                                'title' => $ongoingSpesBatch->spes_batch,
                                'created_by_user_id' => $creatorAdminId ?: null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }

                        $now = now();
                        $rows = [];
                        foreach (array_unique($userIds) as $uid) {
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
                    }
                } catch (\Exception $e) {
                }
            }

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to renew SPES scholars: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK REJECT SPES SCHOLARS
    // ================================================================================================

    /**
     * Bulk reject SPES scholars (archive availments)
     */
    public function bulkRejectScholars(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_availment_tbl,availment_id'
            ]);

            $ids = $request->input('ids');

            DB::beginTransaction();

            // Get SPES data
            $spesData = DB::table('spes_availment_tbl')
                ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                ->whereIn('spes_availment_tbl.availment_id', $ids)
                ->where('spes_availment_tbl.status', 'For Renewal')
                ->select('spes_tbl.*', 'spes_availment_tbl.availment_id')
                ->get();

            if ($spesData->isEmpty()) {
                DB::rollBack();
                return redirect()->back()->with('error', 'No valid SPES scholars found for rejection.');
            }

            $rejectedCount = 0;

            foreach ($spesData as $spes) {
                // Do NOT archive the availment; keep it in renewal stage
                // Set SPES decision to 'Paused Renewal'
                DB::table('spes_tbl')
                    ->where('spes_id', $spes->spes_id)
                    ->update([
                        'status' => 'Paused Renewal',
                        'updated_at' => now(),
                    ]);

                $rejectedCount++;
            }

            DB::commit();

            // Create notifications
            if ($rejectedCount > 0) {
                $rejectedSpesIds = $spesData->pluck('spes_id')->toArray();
                $this->createNotificationsForSpes(
                    $rejectedSpesIds,
                    'Renewal Paused',
                    'Your SPES renewal has been set to Paused Renewal for this academic year. You can decide again on the next SPES batch.',
                    'Information'
                );
            }

            return redirect()->back()->with('success', $rejectedCount . ' SPES scholar(s) set to Paused Renewal');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to reject SPES scholars: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK APPLY RENEWAL
    // ================================================================================================

    /**
     * Bulk change SPES status from "For Renewal" to "Continued Renewal"
    */
    public function bulkApplyRenewal(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            // Require an ongoing SPES batch before allowing renewal application changes
            $ongoingSpesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingSpesBatch) {
                return redirect()->back()->with('error', 'No ongoing SPES batch found. Please start a new SPES batch first before continuing renewal.');
            }

            $updated = 0;

            DB::transaction(function () use ($spesIds, &$updated) {
                foreach ($spesIds as $spesId) {
                    // Only update if current status is "For Renewal"
                    $updatedCount = DB::table('spes_tbl')
                        ->where('spes_id', $spesId)
                        ->where('status', 'For Renewal')
                        ->update([
                            'status' => 'Continued Renewal',
                            'updated_at' => now(),
                        ]);

                    if ($updatedCount > 0) {
                        $updated++;
                    }
                }
            });

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No SPES scholars were updated. Please ensure selected scholars are in "For Renewal" status.');
            }

            // Create notifications
            if ($updated > 0) {
                $this->createNotificationsForSpes(
                    $spesIds,
                    'Renewal Continued',
                    'Your renewal has been continued. Please complete all required documents for verification.',
                    'Information'
                );
            }

            return redirect()->back()->with('success', $updated . ' SPES scholar(s) set to Continued Renewal successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to continue renewal: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK PAUSE RENEWAL
    // ================================================================================================

    /**
     * Set selected SPES scholars to "Paused Renewal" from "For Renewal"
     */
    public function bulkPauseRenewal(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            // Require an ongoing SPES batch before allowing renewal pause
            $ongoingSpesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingSpesBatch) {
                return redirect()->back()->with('error', 'No ongoing SPES batch found. Please start a new SPES batch first before pausing renewal.');
            }

            $updated = 0;

            DB::transaction(function () use ($spesIds, &$updated) {
                foreach ($spesIds as $spesId) {
                    $updatedCount = DB::table('spes_tbl')
                        ->where('spes_id', $spesId)
                        ->whereIn('status', ['For Renewal', 'Continued Renewal'])
                        ->update([
                            'status' => 'Paused Renewal',
                            'updated_at' => now(),
                        ]);

                    if ($updatedCount > 0) {
                        $updated++;
                    }
                }
            });

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No SPES scholars were updated. Please ensure selected scholars are in the correct status.');
            }

            $this->createNotificationsForSpes(
                $spesIds,
                'Renewal Paused',
                'Your SPES renewal has been set to Paused Renewal. You can resume renewal in the next batch.',
                'Information'
            );

            return redirect()->back()->with('success', $updated . ' SPES scholar(s) set to Paused Renewal');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to pause renewal: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK APPROVE VERIFICATION
    // ================================================================================================

    /**
     * Approve verification and move scholars to "Contract Signing"
     */
    public function bulkApproveVerification(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            $updated = 0;

            DB::transaction(function () use ($spesIds, &$updated) {
                foreach ($spesIds as $spesId) {
                    // Only approve if requirements complete and currently marked For Verification
                    if ($this->checkSpesRequirementsComplete($spesId)) {
                        $updatedCount = DB::table('spes_tbl')
                            ->where('spes_id', $spesId)
                            ->where('status', 'For Verification')
                            ->update([
                                'status' => 'Contract Signing',
                                'updated_at' => now(),
                            ]);

                        if ($updatedCount > 0) {
                            $updated++;
                        }
                    }
                }
            });

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No scholars moved. Ensure selected scholars are under For Verification.');
            }

            $this->createNotificationsForSpes(
                $spesIds,
                'Verification Approved',
                'Your renewal verification has been approved. Please proceed to contract signing.',
                'Success'
            );

            return redirect()->back()->with('success', $updated . ' SPES scholar(s) moved to Contract Signing');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to approve verification: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK REJECT VERIFICATION
    // ================================================================================================

    /**
     * Reject verification and move scholars to "Paused Renewal"
     */
    public function bulkRejectVerification(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            $updated = 0;

            DB::transaction(function () use ($spesIds, &$updated) {
                foreach ($spesIds as $spesId) {
                    $updatedCount = DB::table('spes_tbl')
                        ->where('spes_id', $spesId)
                        ->where('status', 'For Verification')
                        ->update([
                            'status' => 'Paused Renewal',
                            'updated_at' => now(),
                        ]);

                    if ($updatedCount > 0) {
                        $updated++;
                    }
                }
            });

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No scholars moved. Ensure selected scholars are under For Verification.');
            }

            $this->createNotificationsForSpes(
                $spesIds,
                'Verification Rejected',
                'Your renewal verification has been rejected. Your renewal is paused for this batch.',
                'Information'
            );

            return redirect()->back()->with('success', $updated . ' SPES scholar(s) moved to Paused Renewal');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to reject verification: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK CONTRACT SIGNED
    // ================================================================================================

    /**
     * Mark contracts as signed and set status to "Contract Signed"
     */
    public function bulkContractSigned(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            $updated = 0;

            DB::transaction(function () use ($spesIds, &$updated) {
                foreach ($spesIds as $spesId) {
                    $updatedCount = DB::table('spes_tbl')
                        ->where('spes_id', $spesId)
                        ->where('status', 'Contract Signing')
                        ->update([
                            'status' => 'Contract Signed',
                            'updated_at' => now(),
                        ]);

                    if ($updatedCount > 0) {
                        $updated++;
                    }
                }
            });

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No scholars moved. Ensure selected scholars are under Contract Signing.');
            }

            $this->createNotificationsForSpes(
                $spesIds,
                'Contract Signed',
                'Your SPES contract has been signed. Welcome to the upcoming deployment.',
                'Success'
            );

            return redirect()->back()->with('success', $updated . ' SPES scholar(s) set to Contract Signed');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to mark contract signed: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK COMPLETE RENEWAL (AFTER ORIENTATION)
    // ================================================================================================

    /**
     * Complete renewal for Contract Signed scholars: move them back to SPES list
     * - Sets spes_tbl.status to 'Ongoing'
     * - Sets spes_availment_tbl.status to 'Ongoing'
     */
    public function bulkCompleteRenewal(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array|min:1',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            // Ensure there is an ongoing SPES batch
            $ongoingSpesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingSpesBatch) {
                return redirect()->back()->with('error', 'No ongoing SPES batch found. Start a batch before completing renewal.');
            }

            // Guard: orientation must be completed first for all selected scholars
            $notOrientedCount = DB::table('spes_tbl as s')
                ->leftJoin('spes_orientation_tbl as o', function ($join) use ($ongoingSpesBatch) {
                    $join->on('s.spes_info_id', '=', 'o.spes_info_id')
                        ->where('o.spes_batch_id', $ongoingSpesBatch->spes_batch_id)
                        ->whereColumn('o.district', 's.district');
                })
                ->whereIn('s.spes_id', $spesIds)
                ->where(function ($q) {
                    $q->whereNull('o.orientation_id')
                        ->orWhere('o.results', '!=', 'Done');
                })
                ->count();

            if ($notOrientedCount > 0) {
                return redirect()->back()->with('error', 'Orientation not completed for some selected scholars. Please proceed and finish the orientation first.');
            }

            $updated = 0;

            DB::transaction(function () use ($spesIds, &$updated, $ongoingSpesBatch) {
                foreach ($spesIds as $spesId) {
                    // Only transition scholars currently in Contract Signed
                    $statusUpdated = DB::table('spes_tbl')
                        ->where('spes_id', $spesId)
                        ->where('status', 'Contract Signed')
                        ->update([
                            'status' => 'Ongoing',
                            'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                            'updated_at' => now(),
                        ]);

                    if ($statusUpdated > 0) {
                        // Update overall availment status to Ongoing
                        DB::table('spes_availment_tbl')
                            ->where('spes_id', $spesId)
                            ->update([
                                'status' => 'Ongoing',
                                'updated_at' => now(),
                            ]);

                        // Ensure the current sub‑availment transitions to Ongoing
                        $availment = DB::table('spes_availment_tbl')
                            ->where('spes_id', $spesId)
                            ->first();

                        if ($availment) {
                            $currentAvailmentNumber = null;
                            $currentAvailmentId = null;
                            $currentAvailmentTable = null;
                            $currentAvailmentIdField = null;

                            if ($availment->{'2nd_availment_status'} === 'For Renewal' && $availment->{'2nd_availment_id'}) {
                                $currentAvailmentNumber = '2nd';
                                $currentAvailmentId = $availment->{'2nd_availment_id'};
                            } elseif ($availment->{'3rd_availment_status'} === 'For Renewal' && $availment->{'3rd_availment_id'}) {
                                $currentAvailmentNumber = '3rd';
                                $currentAvailmentId = $availment->{'3rd_availment_id'};
                            } elseif ($availment->{'4th_availment_status'} === 'For Renewal' && $availment->{'4th_availment_id'}) {
                                $currentAvailmentNumber = '4th';
                                $currentAvailmentId = $availment->{'4th_availment_id'};
                            } elseif ($availment->{'1st_availment_status'} === 'For Renewal' && $availment->{'1st_availment_id'}) {
                                // Fallback for first‑time renewal scenarios
                                $currentAvailmentNumber = '1st';
                                $currentAvailmentId = $availment->{'1st_availment_id'};
                            }

                            if ($currentAvailmentNumber && $currentAvailmentId) {
                                $currentAvailmentTable = $currentAvailmentNumber . '_availment_tbl';
                                $currentAvailmentIdField = $currentAvailmentNumber . '_availment_id';

                                // Update parent flags to mark this sub‑availment Ongoing
                                $statusField = $currentAvailmentNumber . '_availment_status';
                                DB::table('spes_availment_tbl')
                                    ->where('availment_id', $availment->availment_id)
                                    ->update([
                                        $statusField => 'Ongoing',
                                        'updated_at' => now(),
                                    ]);

                                // Update child table to Ongoing and align batch
                                DB::table($currentAvailmentTable)
                                    ->where($currentAvailmentIdField, $currentAvailmentId)
                                    ->update([
                                        'status' => 'Ongoing',
                                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                                        'updated_at' => now(),
                                    ]);

                                // Create or ensure deployment placeholder exists for this availment
                                DB::table('deployment_tbl')->updateOrInsert(
                                    [
                                        'spes_id' => $spesId,
                                        'availment_id' => $currentAvailmentId,
                                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
                                    ],
                                    [
                                        'spes_id' => $spesId,
                                        'availment_id' => $currentAvailmentId,
                                        'spes_batch_id' => $ongoingSpesBatch->spes_batch_id,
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
                            }
                        }

                        $updated++;
                    }
                }
            });

            if ($updated === 0) {
                return redirect()->back()->with('error', 'No scholars moved. Ensure selected scholars are under Contract Signed.');
            }

            // Notify scholars
            $this->createNotificationsForSpes(
                $spesIds,
                'Renewal Completed',
                'Your renewal is complete. You are now active in the current SPES batch.',
                'Success'
            );

            try {
                $userIds = DB::table('spes_tbl')
                    ->whereIn('spes_id', $spesIds)
                    ->pluck('user_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();

                if (!empty($userIds)) {
                    $conversationId = DB::table('chat_conversation_tbl')
                        ->where('type', 'group')
                        ->where('title', $ongoingSpesBatch->spes_batch)
                        ->value('conversation_id');

                    if (!$conversationId) {
                        $creatorAdminId = (int) (auth()->user()->user_id ?? auth()->id());
                        $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
                            'type' => 'group',
                            'title' => $ongoingSpesBatch->spes_batch,
                            'created_by_user_id' => $creatorAdminId ?: null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $now = now();
                    $rows = [];
                    foreach (array_unique($userIds) as $uid) {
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
                }
            } catch (\Exception $e) {
            }

            return redirect()->back()->with('success', $updated . ' SPES scholar(s) moved to SPES (Ongoing), deployment placeholders ensured.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to complete renewal: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK COMPLETE RENEWAL REQUIREMENTS
    // ================================================================================================

    /**
     * Bulk mark renewal requirements as Complete
     */
    public function bulkCompleteRenewalRequirements(Request $request)
    {
        try {
            $request->validate([
                'spes_ids' => 'required|array',
                'spes_ids.*' => 'required|integer|exists:spes_tbl,spes_id'
            ]);

            $spesIds = $request->input('spes_ids');

            $nameBySpesId = DB::table('spes_tbl as st')
                ->leftJoin('spes_info_tbl as si', 'st.spes_info_id', '=', 'si.spes_info_id')
                ->leftJoin('personal_info_tbl as pi', 'si.personal_id', '=', 'pi.personal_id')
                ->whereIn('st.spes_id', $spesIds)
                ->select([
                    'st.spes_id',
                    DB::raw('COALESCE(pi.firstname, "") as firstname'),
                    DB::raw('COALESCE(pi.lastname, "") as lastname'),
                ])
                ->get()
                ->keyBy('spes_id');

            $lovDocs = DB::table('spes_document_tbl')
                ->whereIn('spes_id', $spesIds)
                ->where('document_type', 'letter_of_verification')
                ->where('status', '!=', 'Archived')
                ->orderByDesc('spes_document_id')
                ->get();

            $latestLovBySpesId = [];
            foreach ($lovDocs as $d) {
                if (!isset($latestLovBySpesId[$d->spes_id])) {
                    $latestLovBySpesId[$d->spes_id] = $d;
                }
            }

            $notUploaded = [];
            $notVerified = [];
            foreach ($spesIds as $spesId) {
                $n = $nameBySpesId->get($spesId);
                $name = trim(((string) ($n->lastname ?? '')) . ', ' . ((string) ($n->firstname ?? '')));
                $doc = $latestLovBySpesId[$spesId] ?? null;
                $hasUpload = $doc && isset($doc->captured_document) && trim((string) $doc->captured_document) !== '';
                if (!$hasUpload) {
                    $notUploaded[] = $name !== ',' ? $name : ('SPES ID ' . $spesId);
                    continue;
                }
                if (($doc->results ?? null) !== 'High Confidence') {
                    $notVerified[] = $name !== ',' ? $name : ('SPES ID ' . $spesId);
                }
            }

            /*
            if (!empty($notUploaded)) {
                $list = implode(', ', array_slice($notUploaded, 0, 5));
                $more = count($notUploaded) > 5 ? (' and ' . (count($notUploaded) - 5) . ' more') : '';
                return redirect()->back()->with('error', 'Some selected SPES scholar(s) have not yet uploaded their Letter of Verification: ' . $list . $more . '.');
            }
            if (!empty($notVerified)) {
                $list = implode(', ', array_slice($notVerified, 0, 5));
                $more = count($notVerified) > 5 ? (' and ' . (count($notVerified) - 5) . ' more') : '';
                return redirect()->back()->with('error', 'You must verify first the Letter of Verification for: ' . $list . $more . '.');
            }
            */

            $completed = 0;

            DB::transaction(function () use ($spesIds, &$completed) {
                // Get all documents for these scholars
                $allDocs = DB::table('spes_document_tbl')
                    ->whereIn('spes_id', $spesIds)
                    ->get()
                    ->groupBy('spes_id');

                $docMapping = [
                    'first_sem_regform' => '1st_sem_regform',
                    'second_sem_regform' => '2nd_sem_regform',
                    'first_sem_cog' => '1st_sem_cog',
                    'first_quarter_cog' => '1st_sem_cog',
                    'first_quarter_coe' => '1st_sem_regform',
                    'brgy_indigency' => 'brgy_indigency',
                ];

                foreach ($spesIds as $spesId) {
                    $spesDocs = $allDocs->get($spesId) ?? collect();

                    // Get or create renewal requirements record
                    $requirements = DB::table('renewal_requirement_tbl')
                        ->where('spes_id', $spesId)
                        ->first();

                    if (!$requirements) {
                        $requirements = $this->createDefaultRenewalRequirements($spesId);
                    }

                    // Update individual renewal folder tables to Submitted
                    DB::table('renewal_folder1_tbl')
                        ->where('renewal_folder1_id', $requirements->renewal_folder1_id)
                        ->update([
                            'application_form' => 'Submitted',
                            'employment_cert' => 'Submitted',
                            'school_cert' => 'Submitted',
                            'updated_at' => now(),
                        ]);

                    DB::table('renewal_folder2_tbl')
                        ->where('renewal_folder2_id', $requirements->renewal_folder2_id)
                        ->update([
                            '1st_sem_regform' => 'Submitted',
                            '2nd_sem_regform' => 'Submitted',
                            '1st_sem_cog' => 'Submitted',
                            '1st_quarter_cog' => 'Submitted',
                            '1st_quarter_coe' => 'Submitted',
                            'updated_at' => now(),
                        ]);

                    DB::table('renewal_folder3_tbl')
                        ->where('renewal_folder3_id', $requirements->renewal_folder3_id)
                        ->update([
                            'brgy_indigency' => 'Submitted',
                            'birth_cert' => 'Submitted',
                            'updated_at' => now(),
                        ]);

                    DB::table('renewal_folder4_tbl')
                        ->where('renewal_folder4_id', $requirements->renewal_folder4_id)
                        ->update([
                            'endorsement_renewal' => 'Submitted',
                            'application_form' => 'Submitted',
                            'coe' => 'Submitted',
                            'school_cert' => 'Submitted',
                            '1st_sem_regform' => 'Submitted',
                            '2nd_sem_regform' => 'Submitted',
                            'brgy_indigency' => 'Submitted',
                            '1st_sem_cog' => 'Submitted',
                            '1st_quarter_cog' => 'Submitted',
                            '1st_quarter_coe' => 'Submitted',
                            'birth_cert' => 'Submitted',
                            'updated_at' => now(),
                        ]);

                    // Mark folder statuses as Complete
                    DB::table('renewal_requirement_tbl')
                        ->where('spes_requirement_id', $requirements->spes_requirement_id)
                        ->update([
                            'renewal_folder1_status' => 'Complete',
                            'renewal_folder2_status' => 'Complete',
                            'renewal_folder3_status' => 'Complete',
                            'renewal_folder4_status' => 'Complete',
                            'updated_at' => now(),
                        ]);

                    // Move scholar to For Verification if currently in Continued Renewal
                    DB::table('spes_tbl')
                        ->where('spes_id', $spesId)
                        ->where('status', 'Continued Renewal')
                        ->update([
                            'status' => 'For Verification',
                            'updated_at' => now(),
                        ]);

                    $completed++;
                }
            });

            // Create notifications
            $this->createNotificationsForSpes(
                $spesIds,
                'Renewal Requirements Verified',
                'All your renewal documents have been verified and marked as complete. Your renewal application is now being processed.',
                'Success'
            );

            return redirect()->back()->with('success', $completed . ' SPES renewal requirement set(s) completed successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to complete renewal requirements: ' . $e->getMessage());
        }
    }

    /**
     * Verify a specific GoScan document (set to High Confidence)
     */
    public function verifyDocument(Request $request)
    {
        try {
            $request->validate([
                'spes_document_id' => 'required|integer|exists:spes_document_tbl,spes_document_id'
            ]);

            $documentId = $request->input('spes_document_id');
            $adminId = (int) (auth()->user()->user_id ?? auth()->id());
            $verifiedAt = now();

            DB::table('spes_document_tbl')
                ->where('spes_document_id', $documentId)
                ->update([
                    'results' => 'High Confidence',
                    'updated_at' => now(),
                    'verified_at' => $verifiedAt,
                    'verified_by_id' => $adminId,
                ]);

            $document = DB::table('spes_document_tbl')
                ->where('spes_document_id', $documentId)
                ->first();

            if ($document) {
                $documentTypeMap = [
                    '1st_sem_regform' => '1st Semester Registration Form',
                    '2nd_sem_regform' => '2nd Semester Registration Form',
                    '1st_sem_cog' => '1st Semester Copy of Grades',
                    'brgy_indigency' => 'Barangay Indigency',
                    'letter_of_verification' => 'Letter of Verification',
                ];

                $docName = $documentTypeMap[$document->document_type] ?? 'document';

                if (($document->document_type ?? '') === 'letter_of_verification') {
                    $q = DB::table('spes_document_tbl')
                        ->where('spes_batch_id', $document->spes_batch_id)
                        ->whereIn('document_type', ['1st_sem_regform', '2nd_sem_regform', '1st_sem_cog'])
                        ->whereIn('results', ['Medium Confidence', 'Low Confidence']);

                    if (!is_null($document->spes_id)) {
                        $q->where('spes_id', $document->spes_id)->whereNull('applicant_id');
                    } else {
                        $q->where('applicant_id', $document->applicant_id)->whereNull('spes_id');
                    }

                    $q->update([
                        'results' => 'High Confidence',
                        'verified_at' => $verifiedAt,
                        'verified_by_id' => $adminId,
                        'updated_at' => now(),
                    ]);
                }

                if (!is_null($document->spes_id)) {
                    $this->createNotificationsForSpes(
                        [$document->spes_id],
                        'Document Verified',
                        "Your {$docName} has been verified by PESO Bay Laguna.",
                        'Success'
                    );
                } elseif (!is_null($document->applicant_id)) {
                    $userId = DB::table('spes_new_applicant_tbl')
                        ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                        ->where('spes_new_applicant_tbl.applicant_id', $document->applicant_id)
                        ->value('spes_info_tbl.user_id');

                    if ($userId) {
                        DB::table('notification_tbl')->insert([
                            'user_id' => $userId,
                            'title' => 'Document Verified',
                            'message' => "Your {$docName} has been verified by PESO Bay Laguna.",
                            'type' => 'Success',
                            'is_read' => false,
                            'read_at' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Document verified successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to verify document: ' . $e->getMessage()
            ], 500);
        }
    }

    // ================================================================================================
    // GET RENEWAL REQUIREMENTS
    // ================================================================================================

    /**
     * Get renewal requirements for a specific SPES
     */
    public function getRenewalRequirements($spesId)
    {
        try {
            // Check if SPES exists
            $spes = DB::table('spes_tbl')->where('spes_id', $spesId)->first();
            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'error' => 'SPES not found'
                ], 404);
            }

            // Get renewal requirements
            $requirements = DB::table('renewal_requirement_tbl')
                ->where('spes_id', $spesId)
                ->first();

            if (!$requirements) {
                // Create default requirements if none exist
                $requirements = $this->createDefaultRenewalRequirements($spesId);
            }

            // Get folder data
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

            // GoScan documents linked to this SPES (renewal is based on spes_id)
            $goScanDocuments = DB::table('spes_document_tbl')
                ->leftJoin('users as verifier', 'spes_document_tbl.verified_by_id', '=', 'verifier.user_id')
                ->where('spes_id', $spesId)
                ->select('spes_document_tbl.*', 'verifier.firstname as verifier_firstname', 'verifier.lastname as verifier_lastname')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'requirements' => [
                    'folder1' => $folder1,
                    'folder2' => $folder2,
                    'folder3' => $folder3,
                    'folder4' => $folder4,
                    'goScanDocuments' => $goScanDocuments,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to get renewal requirements'
            ], 500);
        }
    }

    // ================================================================================================
    // SAVE RENEWAL REQUIREMENTS
    // ================================================================================================

    /**
     * Save renewal requirements for a specific SPES
     */
    public function saveRenewalRequirements(Request $request)
    {
        try {
            $request->validate([
                'spes_id' => 'required|integer|exists:spes_tbl,spes_id',
                'requirements' => 'required|array',
                'requirements.folder1' => 'required|array',
                'requirements.folder2' => 'required|array',
                'requirements.folder3' => 'required|array',
                'requirements.folder4' => 'required|array',
            ]);

            $spesId = $request->input('spes_id');
            $requirements = $request->input('requirements');

            // Check if SPES exists
            $spes = DB::table('spes_tbl')->where('spes_id', $spesId)->first();
            if (!$spes) {
                return response()->json([
                    'success' => false,
                    'error' => 'SPES not found'
                ], 404);
            }

            $lov = DB::table('spes_document_tbl')
                ->where('spes_id', $spesId)
                ->where('document_type', 'letter_of_verification')
                ->where('status', '!=', 'Archived')
                ->orderByDesc('spes_document_id')
                ->first();
            if (!$lov || !isset($lov->captured_document) || trim((string) $lov->captured_document) === '') {
                return response()->json([
                    'success' => false,
                    'error' => 'This SPES has not yet uploaded their Letter of Verification.'
                ], 422);
            }
            if (($lov->results ?? null) !== 'High Confidence') {
                return response()->json([
                    'success' => false,
                    'error' => 'You must verify first the Letter of Verification before saving.'
                ], 422);
            }

            DB::beginTransaction();

            // Get or create renewal requirements record
            $renewalRequirement = DB::table('renewal_requirement_tbl')
                ->where('spes_id', $spesId)
                ->first();

            if (!$renewalRequirement) {
                $renewalRequirement = $this->createDefaultRenewalRequirements($spesId);
            }

            // Update folder1
            DB::table('renewal_folder1_tbl')
                ->where('renewal_folder1_id', $renewalRequirement->renewal_folder1_id)
                ->update([
                    'application_form' => $requirements['folder1']['application_form'] ?? 'Not Submitted',
                    'employment_cert' => $requirements['folder1']['employment_cert'] ?? 'Not Submitted',
                    'school_cert' => $requirements['folder1']['school_cert'] ?? 'Not Submitted',
                    'updated_at' => now()
                ]);

            // Update folder2
            DB::table('renewal_folder2_tbl')
                ->where('renewal_folder2_id', $renewalRequirement->renewal_folder2_id)
                ->update([
                    '1st_sem_regform' => $requirements['folder2']['first_sem_regform'] ?? 'Not Submitted',
                    '2nd_sem_regform' => $requirements['folder2']['second_sem_regform'] ?? 'Not Submitted',
                    '1st_sem_cog' => $requirements['folder2']['first_sem_cog'] ?? 'Not Submitted',
                    '1st_quarter_cog' => $requirements['folder2']['first_quarter_cog'] ?? 'Not Submitted',
                    '1st_quarter_coe' => $requirements['folder2']['first_quarter_coe'] ?? 'Not Submitted',
                    'letter_of_verification' => $requirements['folder2']['letter_of_verification'] ?? 'Not Submitted',
                    'updated_at' => now()
                ]);

            // Update folder3
            DB::table('renewal_folder3_tbl')
                ->where('renewal_folder3_id', $renewalRequirement->renewal_folder3_id)
                ->update([
                    'brgy_indigency' => $requirements['folder3']['brgy_indigency'] ?? 'Not Submitted',
                    'birth_cert' => $requirements['folder3']['birth_cert'] ?? 'Not Submitted',
                    'updated_at' => now()
                ]);

            // Update folder4
            DB::table('renewal_folder4_tbl')
                ->where('renewal_folder4_id', $renewalRequirement->renewal_folder4_id)
                ->update([
                    'endorsement_renewal' => $requirements['folder4']['endorsement_renewal'] ?? 'Not Submitted',
                    'application_form' => $requirements['folder4']['application_form'] ?? 'Not Submitted',
                    'coe' => $requirements['folder4']['coe'] ?? 'Not Submitted',
                    'school_cert' => $requirements['folder4']['school_cert'] ?? 'Not Submitted',
                    '1st_sem_regform' => $requirements['folder4']['first_sem_regform'] ?? 'Not Submitted',
                    '2nd_sem_regform' => $requirements['folder4']['second_sem_regform'] ?? 'Not Submitted',
                    'brgy_indigency' => $requirements['folder4']['brgy_indigency'] ?? 'Not Submitted',
                    '1st_sem_cog' => $requirements['folder4']['first_sem_cog'] ?? 'Not Submitted',
                    '1st_quarter_cog' => $requirements['folder4']['first_quarter_cog'] ?? 'Not Submitted',
                    '1st_quarter_coe' => $requirements['folder4']['first_quarter_coe'] ?? 'Not Submitted',
                    'birth_cert' => $requirements['folder4']['birth_cert'] ?? 'Not Submitted',
                    'updated_at' => now()
                ]);

            // Update folder statuses based on completion
            $folder1Status = $this->calculateFolderStatus($requirements['folder1']);
            $folder2Status = $this->calculateFolderStatus($requirements['folder2']);
            $folder3Status = $this->calculateFolderStatus($requirements['folder3']);
            $folder4Status = $this->calculateFolderStatus($requirements['folder4']);

            // Update renewal requirement record
            DB::table('renewal_requirement_tbl')
                ->where('spes_requirement_id', $renewalRequirement->spes_requirement_id)
                ->update([
                    'renewal_folder1_status' => $folder1Status,
                    'renewal_folder2_status' => $folder2Status,
                    'renewal_folder3_status' => $folder3Status,
                    'renewal_folder4_status' => $folder4Status,
                    'updated_at' => now()
                ]);

            // If all folders are Complete, move SPES to For Verification from Continued Renewal
            if (
                $folder1Status === 'Complete' &&
                $folder2Status === 'Complete' &&
                $folder3Status === 'Complete' &&
                $folder4Status === 'Complete'
            ) {
                DB::table('spes_tbl')
                    ->where('spes_id', $spesId)
                    ->where('status', 'Continued Renewal')
                    ->update([
                        'status' => 'For Verification',
                        'updated_at' => now()
                    ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Renewal requirements updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Failed to save renewal requirements'
            ], 500);
        }
    }

    // ================================================================================================
    // HELPER METHODS
    // ================================================================================================

    /**
     * Create default renewal requirements for a SPES
     */
    private function createDefaultRenewalRequirements($spesId)
    {
        // Create folder1
        $folder1Id = DB::table('renewal_folder1_tbl')->insertGetId([
            'application_form' => 'Not Submitted',
            'employment_cert' => 'Not Submitted',
            'school_cert' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Create folder2
        $folder2Id = DB::table('renewal_folder2_tbl')->insertGetId([
            '1st_sem_regform' => 'Not Submitted',
            '2nd_sem_regform' => 'Not Submitted',
            '1st_sem_cog' => 'Not Submitted',
            '1st_quarter_cog' => 'Not Submitted',
            '1st_quarter_coe' => 'Not Submitted',
            'letter_of_verification' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Create folder3
        $folder3Id = DB::table('renewal_folder3_tbl')->insertGetId([
            'brgy_indigency' => 'Not Submitted',
            'birth_cert' => 'Not Submitted',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Create folder4
        $folder4Id = DB::table('renewal_folder4_tbl')->insertGetId([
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

        // Create renewal requirement record
        $requirementId = DB::table('renewal_requirement_tbl')->insertGetId([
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

        return DB::table('renewal_requirement_tbl')->where('spes_requirement_id', $requirementId)->first();
    }

    /**
     * Calculate folder status based on requirements
     */
    private function calculateFolderStatus($folderRequirements)
    {
        $submittedCount = 0;
        $totalCount = count($folderRequirements);

        foreach ($folderRequirements as $requirement) {
            if ($requirement === 'Submitted' || $requirement === 'Under Review' || $requirement === 'Approved') {
                $submittedCount++;
            }
        }

        return $submittedCount === $totalCount ? 'Complete' : 'Incomplete';
    }

    /**
     * Check if SPES has complete renewal requirements
     */
    private function checkSpesRequirementsComplete($spesId)
    {
        try {
            $requirements = DB::table('renewal_requirement_tbl')
                ->where('spes_id', $spesId)
                ->first();

            if (!$requirements) {
                return false;
            }

            // Check if all folders are complete
            $folder1Complete = $requirements->renewal_folder1_status === 'Complete';
            $folder2Complete = $requirements->renewal_folder2_status === 'Complete';
            $folder3Complete = $requirements->renewal_folder3_status === 'Complete';
            $folder4Complete = $requirements->renewal_folder4_status === 'Complete';

            return $folder1Complete && $folder2Complete && $folder3Complete && $folder4Complete;

        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Create notifications for SPES scholars
     */
    private function createNotificationsForSpes($spesIds, $title, $message, $type)
    {
        try {
            $notifications = [];

            foreach ($spesIds as $spesId) {
                // Get user_id from SPES
                $userId = DB::table('spes_tbl')
                    ->where('spes_id', $spesId)
                    ->value('user_id');

                if ($userId) {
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
            }

            if (!empty($notifications)) {
                DB::table('notification_tbl')->insert($notifications);
            }
        } catch (\Exception $e) {
            // Silent fail
        }
    }

    /**
     * Create deployment placeholder for renewed SPES
     */
    private function createDeploymentPlaceholder($spesId, $availmentId, $ongoingBatchId)
    {
        try {
            // Check if deployment already exists for this SPES and availment
            $existingDeployment = DB::table('deployment_tbl')
                ->where('spes_id', $spesId)
                ->where('availment_id', $availmentId)
                ->first();

            if (!$existingDeployment) {
                // Use the ongoing batch ID passed from the renewal process
                $spesBatchId = $ongoingBatchId;

                // Use updateOrInsert to prevent duplicates
                DB::table('deployment_tbl')->updateOrInsert(
                    [
                        'spes_id' => $spesId,
                        'availment_id' => $availmentId,
                        'spes_batch_id' => $spesBatchId
                    ],
                    [
                        'spes_id' => $spesId,
                        'availment_id' => $availmentId,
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

            }
        } catch (\Exception $e) {
            // Silent fail - deployment placeholder creation should not block renewal flow
        }
    }
}
