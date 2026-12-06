<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class EmploymentHistoryController extends Controller
{
    /**
     * Display a listing of SPES employment history with filters and pagination
     */
    public function index(Request $request)
    {
        // Inputs
        $perPage = $request->input('perPage', '10');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'lastname_asc');
        $classification = $request->input('classification', 'All');
        $district = $request->input('district', 'All');
        $batch = $request->input('batch', 'All');

        // Per Page All
        $perPage = $perPage === 'All' ? '999999' : (int) $perPage;

        // Get available batches for filter from archived SPES in spes_tbl
        $availableBatches = DB::table('spes_tbl')
            ->join('spes_batch_tbl', 'spes_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->where('spes_tbl.status', 'Archived')
            ->select('spes_batch_tbl.spes_batch as batch')
            ->distinct()
            ->orderBy('spes_batch_tbl.spes_batch', 'desc')
            ->pluck('batch');

        // Get the Selected Query
        $query = $this->buildBaseQuery();

        // Classification Filter
        if (in_array($classification, ['College', 'SHS'])) {
            $query->where('spes_tbl.classification', $classification);
        }

        // District Filter
        if (in_array($district, ['Local', 'Provincial'])) {
            $query->where('spes_tbl.district', $district);
        }

        // Batch Filter
        if ($batch !== 'All' && $availableBatches->contains($batch)) {
            $query->where('spes_batch_tbl.spes_batch', $batch);
        }

        // Search Term
        if (!empty($search)) {
            $this->applySearchFilter($query, $search);
        }

        // Sort
        $this->applySorting($query, $sort);

        // Pagination
        $spesScholars = $query->paginate($perPage);

        return Inertia::render('Admin/EmploymentHistory', [
            'spesScholars' => $spesScholars,
            'perPage' => $perPage,
            'search' => $search,
            'sort' => $sort,
            'classification' => $classification,
            'district' => $district,
            'batch' => $batch,
            'availableBatches' => $availableBatches,
        ]);
    }

    // ============================================================================
    // QUERY BUILDING METHODS
    // ============================================================================

    /**
     * Build the base query for SPES employment history with all necessary joins
     */
    protected function buildBaseQuery()
    {
        return DB::table('spes_tbl')
            ->where('spes_tbl.status', 'Archived')
            ->select([
                'spes_tbl.spes_id',
                'spes_tbl.spes_info_id',
                'spes_tbl.spes_id_no',
                'spes_tbl.classification',
                'spes_tbl.district',
                'spes_batch_tbl.spes_batch as batch',
                'spes_tbl.status',
                'spes_tbl.created_at',
                // Add availment information for archived SPES
                DB::raw('CASE
                    WHEN spes_tbl.classification = "SHS" THEN "2nd Availment"
                    WHEN spes_tbl.classification = "College" THEN "4th Availment"
                    ELSE "Unknown"
                END as avail_no'),
                'spes_tbl.classification as avail_type',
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
                $query->orderBy('spes_tbl.created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('spes_tbl.created_at', 'asc');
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
            case 'batch_asc':
                $query->orderBy('spes_batch_tbl.spes_batch', 'asc');
                break;
            case 'batch_desc':
                $query->orderBy('spes_batch_tbl.spes_batch', 'desc');
                break;
            case 'brgy_asc':
                $query->orderBy('address_tbl.barangay', 'asc');
                break;
            case 'brgy_desc':
                $query->orderBy('address_tbl.barangay', 'desc');
                break;
            default:
                $query->orderBy('spes_tbl.created_at', 'desc');
                break;
        }
    }

    /**
     * Apply search filter to the query
     */
    protected function applySearchFilter($query, $search)
    {
        $query->where(function ($q) use ($search) {
            $q->where('spes_tbl.status', 'like', '%' . $search . '%')
                ->orWhere(DB::raw('DATE_FORMAT(spes_tbl.created_at, "%Y-%m-%d")'), 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.classification', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.district', 'like', '%' . $search . '%')
                ->orWhere('spes_batch_tbl.spes_batch', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.firstname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.middle', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.lastname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.suffix', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.sex', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.age', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.spes_id_no', 'like', '%' . $search . '%')
                ->orWhere('address_tbl.barangay', 'like', '%' . $search . '%');
        });
    }

    // ============================================================================
    // DATA EXPORT OPERATIONS
    // ============================================================================

    /**
     * Export SPES employment history to CSV
     */
    public function export(Request $request)
    {
        try {
            // Get filter parameters
            $filters = $this->getFilters($request);

            // Build query with filters
            $query = $this->buildBaseQuery();
            $this->applyFilters($query, $filters);
            $spesScholars = $query->get();

            // Set filename
            $filename = 'SPES_Employment_History_' . date('Y-m-d_H-i-s') . '.csv';

            // Set headers for CSV download
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ];

            // Create CSV content
            $callback = function () use ($spesScholars) {
                $file = fopen('php://output', 'w');

                // Add UTF-8 BOM
                fwrite($file, "\xEF\xBB\xBF");

                // Add headers
                fputcsv($file, [
                    'No',
                    'SPES ID No',
                    'First Name',
                    'Last Name',
                    'Barangay',
                    'Sex',
                    'Age',
                    'District',
                    'Classification',
                    'Batch',
                    'Status'
                ]);

                // Add data rows
                $counter = 1;
                foreach ($spesScholars as $spes) {
                    fputcsv($file, [
                        $counter,
                        $spes->spes_id_no ?? '',
                        $spes->firstname ?? '',
                        $spes->lastname ?? '',
                        strtoupper($spes->barangay ?? ''),
                        $spes->sex ?? '',
                        $spes->age ? $spes->age . ' years old' : '',
                        $spes->district ?? '',
                        $spes->classification ?? '',
                        $spes->batch ?? '',
                        $spes->status ?? ''
                    ]);
                    $counter++;
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    // ============================================================================
    // HELPER METHODS
    // ============================================================================

    /**
     * Extract and validate filter parameters from request
     */
    private function getFilters(Request $request): array
    {
        return [
            'perPage' => $request->input('perPage', '10') === 'All' ? '999999' : (int) $request->input('perPage', '10'),
            'search' => $request->input('search', ''),
            'sort' => $request->input('sort', 'lastname_asc'),
            'classification' => $request->input('classification', 'All'),
            'district' => $request->input('district', 'All'),
            'batch' => $request->input('batch', 'All'),
        ];
    }

    /**
     * Apply filters to the query
     */
    private function applyFilters($query, $filters)
    {
        // Classification Filter
        if (in_array($filters['classification'], ['College', 'SHS'])) {
            $query->where('spes_tbl.classification', $filters['classification']);
        }

        // District Filter
        if (in_array($filters['district'] ?? 'All', ['Local', 'Provincial'])) {
            $query->where('spes_tbl.district', $filters['district']);
        }

        // Batch Filter
        if ($filters['batch'] !== 'All') {
            $query->where('spes_batch_tbl.spes_batch', $filters['batch']);
        }

        // Search Term
        if (!empty($filters['search'])) {
            $this->applySearchFilter($query, $filters['search']);
        }

        // Sort
        $this->applySorting($query, $filters['sort']);
    }
}
