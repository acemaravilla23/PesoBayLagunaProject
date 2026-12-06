<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpesManagementController extends Controller
{
    /**
     * Display a listing of SPES scholars with filters and pagination
     */
    public function index(Request $request)
    {
        // Inputs
        $perPageParam = $request->input('perPage', '10');
        $status = $request->input('status', 'Ongoing');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'lastname_asc');
        $classification = $request->input('classification', 'All');
        $district = $request->input('district', 'All');

        // Per Page All
        $perPage = $perPageParam === 'All' ? 200 : (int) $perPageParam;

        // Get current ongoing SPES batch
        $ongoingSpesBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->orderBy('created_at', 'desc')
            ->first();

        // Get the Selected Query
        $query = $this->buildBaseQuery();

        // Status Filter
        if (in_array($status, ['Ongoing', 'Completed', 'For Renewal', 'Archived'])) {
            $query->where('spes_availment_tbl.status', $status);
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

        return Inertia::render('Admin/SpesManagement', [
            'spesScholars' => $spesScholars,
            'perPage' => (string) $perPageParam,
            'status' => $status,
            'search' => $search,
            'sort' => $sort,
            'classification' => $classification,
            'district' => $district,
            'ongoingSpesBatch' => $ongoingSpesBatch,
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
                // Derive current availment number (prefers Ongoing/For Renewal, else 1st)
                DB::raw("CASE
                    WHEN spes_availment_tbl.`4th_availment_status` IN ('Ongoing','For Renewal') THEN '4th Availment'
                    WHEN spes_availment_tbl.`3rd_availment_status` IN ('Ongoing','For Renewal') THEN '3rd Availment'
                    WHEN spes_availment_tbl.`2nd_availment_status` IN ('Ongoing','For Renewal') THEN '2nd Availment'
                    ELSE '1st Availment'
                END AS avail_no"),
                // Map avail_type to classification
                DB::raw('spes_availment_tbl.classification as avail_type'),
                'spes_availment_tbl.status',
                'spes_availment_tbl.created_at',
                'spes_tbl.spes_id_no',
                'spes_tbl.classification',
                'spes_tbl.district',
                'spes_tbl.status as spes_status',
                // Helper for sorting
                DB::raw("CASE
                    WHEN spes_availment_tbl.`4th_availment_status` IN ('Ongoing','For Renewal') THEN 4
                    WHEN spes_availment_tbl.`3rd_availment_status` IN ('Ongoing','For Renewal') THEN 3
                    WHEN spes_availment_tbl.`2nd_availment_status` IN ('Ongoing','For Renewal') THEN 2
                    ELSE 1
                END AS avail_order"),
                'personal_info_tbl.profile_pic',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'personal_info_tbl.sex',
                'personal_info_tbl.age',
                'address_tbl.address_type',
                'address_tbl.house_no',
                'address_tbl.barangay',
                'address_tbl.municipality',
                'address_tbl.province',
                'address_tbl.region',
                'address_tbl.postal_code',
                'address_tbl.country',
            ])
            ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->leftJoin('address_tbl', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->where('address_tbl.address_type', '=', 'Present');
            });
    }

    protected function buildExportQuery()
    {
        $contactAgg = DB::table('contact_tbl')
            ->select([
                'spes_info_id',
                DB::raw("GROUP_CONCAT(DISTINCT phone ORDER BY phone SEPARATOR ', ') as phone"),
            ])
            ->where('status', '=', 'Active')
            ->groupBy('spes_info_id');

        $emailAgg = DB::table('email_tbl')
            ->select([
                'spes_info_id',
                DB::raw("GROUP_CONCAT(DISTINCT email ORDER BY email SEPARATOR ', ') as email"),
            ])
            ->where('status', '=', 'Active')
            ->groupBy('spes_info_id');

        $socmedAgg = DB::table('socmed_tbl')
            ->select([
                'spes_info_id',
                DB::raw("GROUP_CONCAT(DISTINCT socmed ORDER BY socmed SEPARATOR ', ') as socmed"),
                DB::raw("GROUP_CONCAT(DISTINCT socmed_name ORDER BY socmed_name SEPARATOR ', ') as socmed_name"),
            ])
            ->where('status', '=', 'Active')
            ->groupBy('spes_info_id');

        $skillsAgg = DB::table('skills_tbl')
            ->select([
                'spes_info_id',
                DB::raw("GROUP_CONCAT(DISTINCT skill ORDER BY skill SEPARATOR ', ') as skill"),
            ])
            ->groupBy('spes_info_id');

        return $this->buildBaseQuery()
            ->addSelect([
                'spes_batch_tbl.spes_batch',
                'personal_info_tbl.civil_status',
                'personal_info_tbl.birthdate',
                'personal_info_tbl.birthplace',
                'personal_info_tbl.citizenship',
                DB::raw("TRIM(CONCAT_WS(' ', gsis_tbl.firstname, gsis_tbl.middle, gsis_tbl.lastname, gsis_tbl.suffix)) as name"),
                'gsis_tbl.relationship as relationship',
                'beneficiary_info_tbl.beneficiary_status',
                'mother_info_tbl.firstname as mother_firstname',
                'mother_info_tbl.middle as mother_middle',
                'mother_info_tbl.lastname as mother_lastname',
                'mother_info_tbl.suffix as mother_suffix',
                'mother_info_tbl.occupation as mother_occupation',
                'mother_info_tbl.contact as mother_contact',
                'father_info_tbl.firstname as father_firstname',
                'father_info_tbl.middle as father_middle',
                'father_info_tbl.lastname as father_lastname',
                'father_info_tbl.suffix as father_suffix',
                'father_info_tbl.occupation as father_occupation',
                'father_info_tbl.contact as father_contact',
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
                'contact_agg.phone',
                'email_agg.email',
                'socmed_agg.socmed',
                'socmed_agg.socmed_name',
                'skills_agg.skill',
            ])
            ->leftJoin('spes_batch_tbl', 'spes_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->leftJoin('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
            ->leftJoin('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
            ->leftJoin('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
            ->leftJoin('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
            ->leftJoin('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
            ->leftJoin('elementary_info_tbl', 'education_info_tbl.elementary_id', '=', 'elementary_info_tbl.elementary_id')
            ->leftJoin('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
            ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
            ->leftJoin('techvoc_info_tbl', 'education_info_tbl.techvoc_id', '=', 'techvoc_info_tbl.techvoc_id')
            ->leftJoinSub($contactAgg, 'contact_agg', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'contact_agg.spes_info_id');
            })
            ->leftJoinSub($emailAgg, 'email_agg', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'email_agg.spes_info_id');
            })
            ->leftJoinSub($socmedAgg, 'socmed_agg', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'socmed_agg.spes_info_id');
            })
            ->leftJoinSub($skillsAgg, 'skills_agg', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'skills_agg.spes_info_id');
            });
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
                $query->orderBy('avail_order', 'asc');
                break;
            case 'availment_desc':
                $query->orderBy('avail_order', 'desc');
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
                ->orWhere('spes_tbl.classification', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.district', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.status', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.firstname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.middle', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.lastname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.suffix', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.sex', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.age', 'like', '%' . $search . '%')
                ->orWhere('address_tbl.barangay', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.spes_id_no', 'like', '%' . $search . '%');
        });
    }

    public function details($availmentId)
    {
        $skillsSub = DB::table('skills_tbl')
            ->select('spes_info_id', DB::raw('MAX(skill) as skill'))
            ->groupBy('spes_info_id');

        $contactSub = DB::table('contact_tbl')
            ->select('spes_info_id', DB::raw('MAX(phone) as phone'))
            ->groupBy('spes_info_id');

        $emailSub = DB::table('email_tbl')
            ->select('spes_info_id', DB::raw('MAX(email) as email'), DB::raw('MAX(status) as email_status'))
            ->groupBy('spes_info_id');

        $socmedSub = DB::table('socmed_tbl')
            ->select('spes_info_id', DB::raw('MAX(socmed) as socmed'), DB::raw('MAX(socmed_name) as socmed_name'))
            ->groupBy('spes_info_id');

        $record = DB::table('spes_availment_tbl')
            ->select([
                'spes_availment_tbl.availment_id',
                'spes_availment_tbl.spes_id',
                DB::raw("CASE
                    WHEN spes_availment_tbl.`4th_availment_status` IN ('Ongoing','For Renewal') THEN '4th Availment'
                    WHEN spes_availment_tbl.`3rd_availment_status` IN ('Ongoing','For Renewal') THEN '3rd Availment'
                    WHEN spes_availment_tbl.`2nd_availment_status` IN ('Ongoing','For Renewal') THEN '2nd Availment'
                    ELSE '1st Availment'
                END AS avail_no"),
                DB::raw('spes_availment_tbl.classification as avail_type'),
                'spes_availment_tbl.status',
                'spes_tbl.spes_id_no',
                'spes_tbl.classification',
                'spes_tbl.district',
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
                'address_tbl.address_type',
                'address_tbl.house_no',
                'address_tbl.barangay',
                'address_tbl.municipality',
                'address_tbl.province',
                'address_tbl.region',
                'address_tbl.postal_code',
                'address_tbl.country',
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
                'skills.skill',
                'contact.phone',
                'email.email',
                'email.email_status',
                'socmed.socmed',
                'socmed.socmed_name',
            ])
            ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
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
            ->leftJoin('address_tbl', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->where('address_tbl.address_type', '=', 'Present');
            })
            ->leftJoinSub($skillsSub, 'skills', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'skills.spes_info_id');
            })
            ->leftJoinSub($contactSub, 'contact', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'contact.spes_info_id');
            })
            ->leftJoinSub($emailSub, 'email', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'email.spes_info_id');
            })
            ->leftJoinSub($socmedSub, 'socmed', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'socmed.spes_info_id');
            })
            ->where('spes_availment_tbl.availment_id', $availmentId)
            ->first();

        if (!$record) {
            return response()->json(['success' => false, 'error' => 'Record not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $record]);
    }

    // ================================================================================================
    // BULK CHANGE TO COMPLETE
    // ================================================================================================

    /**
     * Bulk change SPES scholars status to completed and advance to next availment
     */
    public function bulkChangeToComplete(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_availment_tbl,availment_id'
            ]);

            $ids = $request->input('ids');

            $updatedCount = 0;
            $archivedCount = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($ids as $availmentId) {
                try {
                    // Get the current SPES availment data
                    $currentData = DB::table('spes_availment_tbl')
                        ->join('spes_tbl', 'spes_availment_tbl.spes_id', '=', 'spes_tbl.spes_id')
                        ->where('spes_availment_tbl.availment_id', $availmentId)
                        ->select(
                            'spes_tbl.*',
                            'spes_availment_tbl.availment_id',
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
                            'spes_availment_tbl.created_at as availment_created_at'
                        )
                        ->first();

                    if (!$currentData) {
                        $errors[] = "Availment ID {$availmentId} not found";
                        continue;
                    }

                    // Determine current availment number
                    $currentAvailmentNumber = '1st Availment';
                    if (in_array($currentData->{'4th_availment_status'}, ['Ongoing', 'For Renewal'])) {
                        $currentAvailmentNumber = '4th Availment';
                    } elseif (in_array($currentData->{'3rd_availment_status'}, ['Ongoing', 'For Renewal'])) {
                        $currentAvailmentNumber = '3rd Availment';
                    } elseif (in_array($currentData->{'2nd_availment_status'}, ['Ongoing', 'For Renewal'])) {
                        $currentAvailmentNumber = '2nd Availment';
                    }

                    // Determine if this is final availment
                    $isFinalAvailment = ($currentData->classification === 'College' && $currentAvailmentNumber === '4th Availment') ||
                        ($currentData->classification === 'SHS' && $currentAvailmentNumber === '2nd Availment');

                    if ($isFinalAvailment) {
                        // Complete final availment and archive SPES
                        $availmentFieldMap = [
                            '1st Availment' => '1st_availment_status',
                            '2nd Availment' => '2nd_availment_status',
                            '3rd Availment' => '3rd_availment_status',
                            '4th Availment' => '4th_availment_status'
                        ];

                        $currentStatusField = $availmentFieldMap[$currentAvailmentNumber];

                        // Update the main availment record
                        DB::table('spes_availment_tbl')
                            ->where('availment_id', $currentData->availment_id)
                            ->update([
                                $currentStatusField => 'Completed',
                                'status' => 'Completed',
                                'updated_at' => now()
                            ]);

                        // Update individual availment table
                        $availmentTableMap = [
                            '1st Availment' => '1st_availment_tbl',
                            '2nd Availment' => '2nd_availment_tbl',
                            '3rd Availment' => '3rd_availment_tbl',
                            '4th Availment' => '4th_availment_tbl'
                        ];

                        $availmentIdFieldMap = [
                            '1st Availment' => '1st_availment_id',
                            '2nd Availment' => '2nd_availment_id',
                            '3rd Availment' => '3rd_availment_id',
                            '4th Availment' => '4th_availment_id'
                        ];

                        $currentAvailmentTable = $availmentTableMap[$currentAvailmentNumber];
                        $currentAvailmentIdField = $availmentIdFieldMap[$currentAvailmentNumber];
                        $currentAvailmentId = $currentData->{$currentAvailmentIdField};

                        if ($currentAvailmentId) {
                            DB::table($currentAvailmentTable)
                                ->where($currentAvailmentIdField, $currentAvailmentId)
                                ->update([
                                    'status' => 'Completed',
                                    'updated_at' => now()
                                ]);
                        }

                        // Archive SPES records
                        DB::table('spes_availment_tbl')
                            ->where('availment_id', $currentData->availment_id)
                            ->update(['status' => 'Archived']);

                        DB::table('spes_tbl')
                            ->where('spes_id', $currentData->spes_id)
                            ->update(['status' => 'Archived']);

                        // Archive user account
                        DB::table('users')
                            ->where('user_id', $currentData->user_id)
                            ->update(['status' => 'Archived']);

                        $archivedCount++;
                    } else {
                        // Get next availment
                        $nextAvailmentMap = [
                            '1st Availment' => '2nd Availment',
                            '2nd Availment' => '3rd Availment',
                            '3rd Availment' => '4th Availment'
                        ];

                        $nextAvailment = $nextAvailmentMap[$currentAvailmentNumber] ?? null;

                        if (!$nextAvailment) {
                            $errors[] = "Invalid availment progression for {$currentData->spes_id_no}";
                            continue;
                        }

                        // Update current to Completed and next to For Renewal
                        $availmentFieldMap = [
                            '1st Availment' => '1st_availment_status',
                            '2nd Availment' => '2nd_availment_status',
                            '3rd Availment' => '3rd_availment_status',
                            '4th Availment' => '4th_availment_status'
                        ];

                        $currentStatusField = $availmentFieldMap[$currentAvailmentNumber];
                        $nextStatusField = $availmentFieldMap[$nextAvailment];

                        DB::table('spes_availment_tbl')
                            ->where('availment_id', $availmentId)
                            ->update([
                                $currentStatusField => 'Completed',
                                $nextStatusField => 'For Renewal',
                                'status' => 'For Renewal',
                                'updated_at' => now()
                            ]);

                        // Update individual current availment table
                        $availmentTableMap = [
                            '1st Availment' => '1st_availment_tbl',
                            '2nd Availment' => '2nd_availment_tbl',
                            '3rd Availment' => '3rd_availment_tbl',
                            '4th Availment' => '4th_availment_tbl'
                        ];

                        $availmentIdFieldMap = [
                            '1st Availment' => '1st_availment_id',
                            '2nd Availment' => '2nd_availment_id',
                            '3rd Availment' => '3rd_availment_id',
                            '4th Availment' => '4th_availment_id'
                        ];

                        $currentAvailmentTable = $availmentTableMap[$currentAvailmentNumber];
                        $currentAvailmentIdField = $availmentIdFieldMap[$currentAvailmentNumber];
                        $currentAvailmentId = $currentData->{$currentAvailmentIdField};

                        if ($currentAvailmentId) {
                            DB::table($currentAvailmentTable)
                                ->where($currentAvailmentIdField, $currentAvailmentId)
                                ->update([
                                    'status' => 'Completed',
                                    'updated_at' => now()
                                ]);
                        }

                        // Update SPES status to For Renewal so the scholar appears in Renewal Management
                        DB::table('spes_tbl')
                            ->where('spes_id', $currentData->spes_id)
                            ->update([
                                'status' => 'For Renewal',
                                'updated_at' => now()
                            ]);

                        // Create renewal requirements
                        $this->createOrUpdateRenewalRequirements($currentData->spes_id);

                        $updatedCount++;
                    }

                } catch (\Exception $e) {
                    $errors[] = "Error processing availment ID {$availmentId}: " . $e->getMessage();
                }
            }

            DB::commit();

            if (!empty($errors)) {
                return redirect()->back()->with('error', 'Errors occurred: ' . implode('; ', $errors));
            }

            if ($updatedCount === 0 && $archivedCount === 0) {
                return redirect()->back()->with('error', 'No SPES scholars were processed.');
            }

            $message = '';
            if ($updatedCount > 0) {
                $message .= "{$updatedCount} SPES scholar(s) advanced to next availment. ";
            }
            if ($archivedCount > 0) {
                $message .= "{$archivedCount} SPES scholar(s) completed program. ";
            }

            // Create notifications
            $spesIds = DB::table('spes_availment_tbl')
                ->whereIn('availment_id', $ids)
                ->pluck('spes_id')
                ->toArray();

            if ($updatedCount > 0) {
                $this->createNotificationsForSpes(
                    $spesIds,
                    'Availment Completed',
                    'Congratulations! Your current availment has been completed. You have been advanced to the next availment period for renewal.',
                    'Success'
                );
            }

            if ($archivedCount > 0) {
                $this->createNotificationsForSpes(
                    $spesIds,
                    'Program Completed',
                    'Congratulations! You have successfully completed the SPES program. Thank you for your participation.',
                    'Success'
                );
            }

            return redirect()->back()->with('success', trim($message));

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to process SPES scholars: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // HELPER METHODS
    // ================================================================================================

    /**
     * Create or update renewal requirements for a SPES scholar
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
     * Update existing renewal folder records to Not Submitted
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
                DB::table('notifications_tbl')->insert($notifications);
            }
        } catch (\Exception $e) {
            // Silent fail
        }
    }

    // ================================================================================================
    // IMPORT SPES SCHOLARS
    // ================================================================================================

    /**
     * Import SPES scholars from CSV
     */
    public function import(Request $request)
    {
        try {
            // Check if there's an ongoing SPES batch
            $ongoingSpesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingSpesBatch) {
                return redirect()->back()->withErrors([
                    'import_error' => 'No ongoing SPES batch found. Please start a new batch first before importing SPES scholars.'
                ]);
            }

            $request->validate([
                'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:2048',
                'status' => 'required|in:Ongoing,For Renewal,Completed,Archived',
                'availment_number' => 'required|in:1st Availment,2nd Availment,3rd Availment,4th Availment',
                'availment_type' => 'required|in:SHS,College',
                'availment_from' => 'required|date',
                'availment_to' => 'required|date|after:availment_from'
            ]);

            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension();

            // Read file based on extension
            if (in_array($extension, ['xlsx', 'xls'])) {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
                $worksheet = $spreadsheet->getActiveSheet();
                $data = $worksheet->toArray();
                $header = array_shift($data); // Remove header row
            } else {
                // Read CSV file
                $data = array_map('str_getcsv', file($file->getPathname()));
                $header = array_shift($data); // Remove header row
            }

            // Check if required columns exist
            $headerLower = array_map('strtolower', $header);

            // Check for name columns
            $hasFirstName = in_array('first name', $headerLower) || in_array('firstname', $headerLower);
            $hasLastName = in_array('last name', $headerLower) || in_array('lastname', $headerLower);

            if (!$hasFirstName || !$hasLastName) {
                return redirect()->back()->withErrors([
                    'import_error' => 'Missing required name columns: both "First Name" and "Last Name" must be provided'
                ]);
            }

            // Check for required contact columns
            $hasEmail = in_array('email address', $headerLower) || in_array('email', $headerLower);
            $hasPhone = in_array('phone number', $headerLower) || in_array('phone', $headerLower);

            $missingColumns = [];
            if (!$hasEmail)
                $missingColumns[] = 'Email Address (or Email)';
            if (!$hasPhone)
                $missingColumns[] = 'Phone Number (or Phone)';

            if (!empty($missingColumns)) {
                return redirect()->back()->withErrors([
                    'import_error' => 'Missing required columns: ' . implode(', ', $missingColumns)
                ]);
            }

            // Map header to lowercase for case-insensitive matching
            $headerMap = array_flip(array_map('strtolower', $header));

            // Prepare user inputs
            $userInputs = [
                'status' => $request->input('status'),
                'availment_number' => $request->input('availment_number'),
                'availment_type' => $request->input('availment_type'),
                'availment_from' => $request->input('availment_from'),
                'availment_to' => $request->input('availment_to')
            ];

            // Use the import class
            $import = new \App\Imports\SpesImport($data, $headerMap, $userInputs, $ongoingSpesBatch->spes_batch);
            $result = $import->process();

            $message = "Import completed: {$result['imported']} imported, {$result['skipped']} skipped";
            if (!empty($result['errors'])) {
                $message .= ". Errors: " . implode('; ', array_slice($result['errors'], 0, 5));
            }

            if ($result['imported'] > 0) {
                return redirect()->back()->with('success', $message);
            } else if (!empty($result['errors'])) {
                return redirect()->back()->withErrors([
                    'import_error' => $message
                ]);
            } else {
                return redirect()->back()->withErrors([
                    'import_error' => 'No records were imported. Please check your CSV format and data.'
                ]);
            }

        } catch (\Exception $e) {
            return redirect()->back()->withErrors([
                'import_error' => 'Import failed: ' . $e->getMessage()
            ]);
        }
    }

    // ================================================================================================
    // EXPORT SPES SCHOLARS
    // ================================================================================================

    /**
     * Export SPES scholars to CSV
     */
    public function export(Request $request)
    {
        try {
            // Get filter parameters
            $filters = $this->getFilters($request);

            // Get selected columns
            $columns = $request->input('columns', '');
            $selectedColumns = $columns ? explode(',', $columns) : ['no', 'spes_id', 'firstname', 'lastname', 'barangay', 'sex', 'age', 'classification', 'avail_no', 'status'];

            // Build query with filters
            $query = $this->buildExportQuery();
            $this->applyFilters($query, $filters);
            $spesScholars = $query->get();

            // Get current SPES batch for filename
            $currentSpesBatch = DB::table('spes_batch_tbl')->where('status', 'Ongoing')->value('spes_batch');

            // Filename
            $filename = 'SPES_Scholars';
            if ($currentSpesBatch) {
                $filename .= '_' . str_replace('-', '_', $currentSpesBatch);
            }
            $filename .= '.csv';

            // Create export instance and get data
            $export = new \App\Exports\SpesExport($spesScholars, $selectedColumns);
            $data = $export->create();

            // Create CSV download response
            return new StreamedResponse(function () use ($data) {
                $handle = fopen('php://output', 'w');

                // Add UTF-8 BOM for proper encoding
                fwrite($handle, "\xEF\xBB\xBF");

                foreach ($data as $row) {
                    fputcsv($handle, $row);
                }

                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0',
            ]);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to export data: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // HELPER METHODS
    // ================================================================================================

    /**
     * Extract and validate filter parameters from request
     */
    private function getFilters(Request $request): array
    {
        return [
            'perPage' => $request->input('perPage', '10') === 'All' ? '999999' : (int) $request->input('perPage', '10'),
            'status' => $request->input('status', 'Ongoing'),
            'search' => $request->input('search', ''),
            'sort' => $request->input('sort', 'lastname_asc'),
            'classification' => $request->input('classification', 'All'),
            'district' => $request->input('district', 'All'),
        ];
    }

    /**
     * Apply filters to the query
     */
    private function applyFilters($query, $filters)
    {
        // Status Filter
        if (in_array($filters['status'], ['Ongoing', 'Completed', 'For Renewal', 'Archived'])) {
            $query->where('spes_availment_tbl.status', $filters['status']);
        }

        // Classification Filter
        if (in_array($filters['classification'], ['College', 'SHS'])) {
            $query->where('spes_tbl.classification', $filters['classification']);
        }

        // District Filter
        if (in_array($filters['district'], ['Local', 'Provincial'])) {
            $query->where('spes_tbl.district', $filters['district']);
        }

        // Search Term
        if (!empty($filters['search'])) {
            $this->applySearchFilter($query, $filters['search']);
        }

        // Sort
        $this->applySorting($query, $filters['sort']);
    }
}
