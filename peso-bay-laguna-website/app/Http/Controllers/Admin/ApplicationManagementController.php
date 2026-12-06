<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Applicant\SpesNewApplicant;
use App\Models\General\SpesDocument;
use App\Models\Applicant\ApplicationDate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Imports\ApplicantsImport;

class ApplicationManagementController extends Controller
{
    /**
     * Display a listing of applicants with filters and pagination
     */
    public function index(Request $request)
    {
        $filters = $this->getFilters($request);
        $query = $this->buildQuery($filters);
        $applicants = $query->paginate($filters['perPage']);

        $batchRecord = null;
        $batchStatus = null;
        $applicationDate = null;

        if ($filters['spesBatch']) {
            $batchRecord = DB::table('spes_batch_tbl')
                ->where('spes_batch', $filters['spesBatch'])
                ->first();

            $batchStatus = $batchRecord ? $batchRecord->status : null;

            // Get application date for this batch
            if ($batchRecord) {
                $applicationDate = ApplicationDate::where('spes_batch_id', $batchRecord->spes_batch_id)->first();
            }
        }

        return Inertia::render('Admin/ApplicationManagement', [
            'applicants' => $applicants,
            'perPage' => $filters['perPage'],
            'status' => $filters['status'],
            'search' => $filters['search'],
            'sort' => $filters['sort'],
            'classification' => $filters['classification'],
            'batch' => $filters['batch'],
            'spesBatch' => $filters['spesBatch'],
            'spesBatchStatus' => $batchStatus,
            'spesBatchRecord' => $batchRecord,
            'applicationDate' => $applicationDate,
        ]);
    }


    // ================================================================================================
    // VERIFY DOCUMENT
    // ================================================================================================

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

                $userId = null;

                if (!is_null($document->applicant_id)) {
                    $userId = DB::table('spes_new_applicant_tbl')
                        ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                        ->where('spes_new_applicant_tbl.applicant_id', $document->applicant_id)
                        ->value('spes_info_tbl.user_id');
                } elseif (!is_null($document->spes_id)) {
                    $userId = DB::table('spes_tbl')
                        ->where('spes_id', $document->spes_id)
                        ->value('user_id');
                }

                if ($userId) {
                    $documentTypeMap = [
                        '1st_sem_regform' => '1st Semester Registration Form',
                        '2nd_sem_regform' => '2nd Semester Registration Form',
                        '1st_sem_cog' => '1st Semester Copy of Grades',
                        'brgy_indigency' => 'Barangay Indigency',
                        'letter_of_verification' => 'Letter of Verification',
                    ];

                    $docName = $documentTypeMap[$document->document_type] ?? 'document';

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

    /**
     * Extract and validate filter parameters from request
     */
    private function getFilters(Request $request): array
    {
        $perPage = $request->input('perPage', '10');
        $perPage = $perPage === 'All' ? 999999 : (int) $perPage;

        $ongoingBatch = DB::table('spes_batch_tbl')
            ->where('status', 'Ongoing')
            ->orderBy('created_at', 'desc')
            ->value('spes_batch');

        return [
            'perPage' => $perPage,
            'status' => $request->input('status', 'Pending'),
            'search' => $request->input('search', ''),
            'sort' => $request->input('sort', 'lastname_asc'),
            'classification' => $request->input('classification', 'All'),
            'batch' => $request->input('batch', 'All'),
            'spesBatch' => $request->input('spesBatch', $ongoingBatch),
            'district' => $request->input('district', 'Local'),
        ];
    }

    /**
     * Build the base query with all filters applied
     */
    private function buildQuery(array $filters)
    {
        $query = $this->buildBaseQuery();

        // Status filter
        if (in_array($filters['status'], [
            'Pending',
            'For Interview',
            'Scheduled Interview',
            'For Examination',
            'Scheduled Examination',
            'For Verification',
            'Contract Signing',
            'Approved',
            'Rejected',
        ])) {
            $query->where('spes_new_applicant_tbl.status', $filters['status']);
        }

        // Classification filter
        if (in_array($filters['classification'], ['College', 'SHS'])) {
            $query->where('spes_new_applicant_tbl.classification', $filters['classification']);
        }

        // Batch filter (for interview/exam batches)
        if (in_array($filters['batch'], ['Batch 1', 'Batch 2', 'Batch 3', 'Batch 4', 'Batch 5'])) {
            $interviewStatuses = ['For Interview', 'Scheduled Interview'];
            $examStatuses = ['For Examination', 'Scheduled Examination'];
            $pendingStatuses = ['Pending', 'For Verification', 'Approved', 'Rejected'];

            if (in_array($filters['status'], $interviewStatuses)) {
                $query->where('spes_interview_tbl.interview_batch', $filters['batch']);
            } elseif (in_array($filters['status'], $examStatuses)) {
                $query->where('spes_exam_tbl.exam_batch', $filters['batch']);
            } elseif (in_array($filters['status'], $pendingStatuses)) {
                $query->where('spes_new_applicant_tbl.batch', $filters['batch']);
            }
        }

        // SPES Batch filter
        if (!empty($filters['spesBatch'])) {
            $query->where('spes_batch_tbl.spes_batch', $filters['spesBatch']);
        } else {
            $query->where('spes_batch_tbl.spes_batch', 'DOES_NOT_EXIST');
        }

        // District filter
        if (!empty($filters['district']) && in_array($filters['district'], ['Local', 'Provincial'])) {
            $query->where('spes_new_applicant_tbl.district', $filters['district']);
        }

        // Search filter
        if (!empty($filters['search'])) {
            $this->applySearchFilter($query, $filters['search']);
        }

        // Sorting
        $this->applySorting($query, $filters['sort']);

        return $query;
    }

    /**
     * Build the base query with all necessary joins
     */
    /**
     * Build the base query for applicants with essential joins for the list view.
     * This is optimized for performance by only joining necessary tables.
     */
    protected function buildBaseQuery()
    {
        return SpesNewApplicant::query()
            ->select([
                // Essential applicant info for table display
                'spes_new_applicant_tbl.applicant_id',
                'spes_new_applicant_tbl.spes_info_id',
                'spes_new_applicant_tbl.requirement_status',
                'spes_new_applicant_tbl.exam_status',
                'spes_new_applicant_tbl.interview_status',
                'spes_new_applicant_tbl.classification',
                'spes_new_applicant_tbl.batch',
                'spes_new_applicant_tbl.district as applicant_district',
                'spes_new_applicant_tbl.status',
                'spes_new_applicant_tbl.created_at',

                // Personal info for display
                'personal_info_tbl.profile_pic',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'personal_info_tbl.sex',
                'personal_info_tbl.age',

                // Address info for sorting/filtering
                'address_tbl.barangay',

                // SPES Batch info for filtering
                'spes_batch_tbl.spes_batch',
            ])
            ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->leftJoin('spes_batch_tbl', 'spes_new_applicant_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->leftJoin('address_tbl', function ($join) {
                $join->on('spes_info_tbl.spes_info_id', '=', 'address_tbl.spes_info_id')
                    ->where('address_tbl.address_type', '=', 'Present');
            });
    }

    /**
     * Get full details for a specific applicant.
     * This is used for the details modal and performs all necessary joins.
     */
    public function details($applicantId)
    {
        // Define subqueries for multiple records (taking the most recent or primary one)
        $skillsSub = DB::table('skills_tbl')
            ->select('spes_info_id', DB::raw('MAX(skill) as skill'))
            ->groupBy('spes_info_id');

        $contactSub = DB::table('contact_tbl')
            ->select('spes_info_id', DB::raw('MAX(phone) as phone'), DB::raw('MAX(status) as phone_status'))
            ->groupBy('spes_info_id');

        $emailSub = DB::table('email_tbl')
            ->select('spes_info_id', DB::raw('MAX(email) as email'), DB::raw('MAX(status) as email_status'))
            ->groupBy('spes_info_id');

        $socmedSub = DB::table('socmed_tbl')
            ->select('spes_info_id', DB::raw('MAX(socmed) as socmed'), DB::raw('MAX(socmed_name) as socmed_name'), DB::raw('MAX(status) as socmed_status'))
            ->groupBy('spes_info_id');

        $applicant = SpesNewApplicant::query()
            ->select([
                'spes_new_applicant_tbl.*',
                'spes_batch_tbl.spes_batch',

                // Interview info with explicit aliases
                'spes_interview_tbl.interviewee',
                'spes_interview_tbl.interview_batch',
                'spes_interview_tbl.interview_schedule',
                'spes_interview_tbl.interview_location',
                'spes_interview_tbl.interview_building',
                'spes_interview_tbl.interview_room',
                'spes_interview_tbl.score as interview_score',
                'spes_interview_tbl.out_of as interview_out_of',
                'spes_interview_tbl.percentage as interview_percentage',
                'spes_interview_tbl.results as interview_results',

                // Exam info with explicit aliases
                'spes_exam_tbl.examinee',
                'spes_exam_tbl.exam_batch',
                'spes_exam_tbl.exam_schedule',
                'spes_exam_tbl.exam_location',
                'spes_exam_tbl.exam_building',
                'spes_exam_tbl.exam_room',
                'spes_exam_tbl.score as exam_score',
                'spes_exam_tbl.out_of as exam_out_of',
                'spes_exam_tbl.percentage as exam_percentage',
                'spes_exam_tbl.results as exam_results',

                'personal_info_tbl.profile_pic',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'personal_info_tbl.sex',
                'personal_info_tbl.age',
                'personal_info_tbl.birthdate',
                'personal_info_tbl.birthplace',
                'personal_info_tbl.citizenship',
                'personal_info_tbl.civil_status',

                'address_tbl.address_type',
                'address_tbl.house_no',
                'address_tbl.barangay',
                'address_tbl.municipality',
                'address_tbl.province',
                'address_tbl.region',
                'address_tbl.postal_code',

                'gsis_tbl.firstname as gsis_firstname',
                'gsis_tbl.middle as gsis_middle',
                'gsis_tbl.lastname as gsis_lastname',
                'gsis_tbl.suffix as gsis_suffix',
                'gsis_tbl.relationship as gsis_relationship',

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
                'contact.phone_status',
                'email.email',
                'email.email_status',
                'socmed.socmed',
                'socmed.socmed_name',
                'socmed.socmed_status',
            ])
            ->leftJoin('spes_batch_tbl', 'spes_new_applicant_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->leftJoin('spes_interview_tbl', 'spes_new_applicant_tbl.applicant_id', '=', 'spes_interview_tbl.applicant_id')
            ->leftJoin('spes_exam_tbl', 'spes_new_applicant_tbl.applicant_id', '=', 'spes_exam_tbl.applicant_id')
            ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->join('beneficiary_info_tbl', 'spes_info_tbl.beneficiary_id', '=', 'beneficiary_info_tbl.beneficiary_id')
            ->join('gsis_tbl', 'beneficiary_info_tbl.gsis_id', '=', 'gsis_tbl.gsis_id')
            ->join('mother_info_tbl', 'beneficiary_info_tbl.mother_id', '=', 'mother_info_tbl.mother_id')
            ->join('father_info_tbl', 'beneficiary_info_tbl.father_id', '=', 'father_info_tbl.father_id')
            ->join('education_info_tbl', 'spes_info_tbl.education_id', '=', 'education_info_tbl.education_id')
            ->join('elementary_info_tbl', 'education_info_tbl.elementary_id', '=', 'elementary_info_tbl.elementary_id')
            ->join('secondary_info_tbl', 'education_info_tbl.secondary_id', '=', 'secondary_info_tbl.secondary_id')
            ->leftJoin('tertiary_info_tbl', 'education_info_tbl.tertiary_id', '=', 'tertiary_info_tbl.tertiary_id')
            ->leftJoin('techvoc_info_tbl', 'education_info_tbl.techvoc_id', '=', 'techvoc_info_tbl.techvoc_id')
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
            ->where('spes_new_applicant_tbl.applicant_id', $applicantId)
            ->first();

        if (!$applicant) {
            return response()->json(['success' => false, 'error' => 'Applicant not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $applicant]);
    }

    /**
     * Apply sorting to the query
     */
    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case 'recent':
                $query->orderBy('spes_new_applicant_tbl.created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('spes_new_applicant_tbl.created_at', 'asc');
                break;
            case 'lastname_asc':
                $query->orderBy('personal_info_tbl.lastname', 'asc');
                break;
            case 'lastname_desc':
                $query->orderBy('personal_info_tbl.lastname', 'desc');
                break;
            case 'age_asc':
                $query->orderBy('personal_info_tbl.age', 'asc');
                break;
            case 'age_desc':
                $query->orderBy('personal_info_tbl.age', 'desc');
                break;
            case 'brgy_asc':
                $query->orderBy('address_tbl.barangay', 'asc');
                break;
            case 'brgy_desc':
                $query->orderBy('address_tbl.barangay', 'desc');
                break;
            case 'batch_asc':
                $query->orderBy('spes_new_applicant_tbl.batch', 'asc');
                break;
            case 'batch_desc':
                $query->orderBy('spes_new_applicant_tbl.batch', 'desc');
                break;
            default:
                $query->orderBy('spes_new_applicant_tbl.created_at', 'desc');
                break;
        }
    }

    /**
     * Apply search filter to the query
     */
    protected function applySearchFilter($query, $search)
    {
        $query->where(function ($q) use ($search) {
            $q->where('spes_new_applicant_tbl.status', 'like', '%' . $search . '%')
                ->orWhere(DB::raw('DATE_FORMAT(spes_new_applicant_tbl.created_at, "%Y-%m-%d")'), 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.firstname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.middle', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.lastname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.suffix', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.sex', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.age', 'like', '%' . $search . '%')
                ->orWhere('spes_new_applicant_tbl.batch', 'like', '%' . $search . '%')
                ->orWhere('address_tbl.barangay', 'like', '%' . $search . '%')
                ->orWhere('spes_new_applicant_tbl.district', 'like', '%' . $search . '%');
        });
    }

    // ================================================================================================
    // BULK ACTION METHODS
    // ================================================================================================

    /**
     * Bulk approve applicants to move them to "For Interview" status
     */
    public function bulkApproveApplicant(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id'
            ]);

            $applicantIds = $request->input('ids');
            $applicantsWithIncompleteRequirements = [];

            foreach ($applicantIds as $applicantId) {
                $requirementRecord = DB::table('spes_requirement_tbl')
                    ->where('applicant_id', $applicantId)
                    ->first();

                if (!$requirementRecord) {
                    $this->createDefaultRequirements($applicantId);
                    $applicantsWithIncompleteRequirements[] = $applicantId;
                } else {
                    $allComplete = (
                        $requirementRecord->folder1_status === 'Complete' &&
                        $requirementRecord->folder2_status === 'Complete' &&
                        $requirementRecord->folder3_status === 'Complete' &&
                        $requirementRecord->folder4_status === 'Complete'
                    );

                    if (!$allComplete) {
                        $applicantsWithIncompleteRequirements[] = $applicantId;
                    }
                }
            }

            if (!empty($applicantsWithIncompleteRequirements)) {
                $incompleteCount = count($applicantsWithIncompleteRequirements);
                $totalCount = count($applicantIds);

                return redirect()->back()->with('info',
                    "Cannot approve {$incompleteCount} out of {$totalCount} applicant(s). " .
                    "Please complete all required documents first."
                );
            }

            $updated = SpesNewApplicant::whereIn('applicant_id', $applicantIds)
                ->update(['status' => 'For Interview']);

            // Create notifications
            $this->createNotificationsForApplicants(
                $applicantIds,
                'Application Approved',
                'Congratulations! Your SPES application has been approved and you will be scheduled for interview soon.',
                'Success'
            );

            return redirect()->back()->with('success', $updated . ' applicant(s) approved successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to approve applicants: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK ASSIGN INTERVIEW (FIRST STEP)
    // ================================================================================================

    /**
     * Bulk assign interview details to applicants
     */
    public function bulkAssignInterview(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'applicant_ids' => 'required|array',
                'applicant_ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id',
                'interviewee' => 'required|string|max:255',
                'interview_batch' => 'required|string|max:10',
                'interview_schedule' => 'required|date|after_or_equal:today',
                'interview_location' => 'required|string|max:255',
                'interview_building' => 'required|string|max:255',
                'interview_room' => 'required|string|max:255',
            ]);

            $updated = DB::transaction(function () use ($validatedData) {
                $count = 0;

                foreach ($validatedData['applicant_ids'] as $applicantId) {
                    DB::table('spes_interview_tbl')->updateOrInsert(
                        ['applicant_id' => $applicantId],
                        [
                            'interviewee' => $validatedData['interviewee'],
                            'interview_batch' => $validatedData['interview_batch'],
                            'interview_schedule' => $validatedData['interview_schedule'],
                            'interview_location' => $validatedData['interview_location'],
                            'interview_building' => $validatedData['interview_building'],
                            'interview_room' => $validatedData['interview_room'],
                            'results' => 'Ongoing',
                            'updated_at' => now(),
                        ]
                    );

                    DB::table('spes_new_applicant_tbl')
                        ->where('applicant_id', $applicantId)
                        ->update([
                            'interview_status' => 'Ongoing',
                            'status' => 'Scheduled Interview',
                            'updated_at' => now(),
                        ]);

                    $count++;
                }

                return $count;
            });

            // Create notifications
            $interviewDate = Carbon::parse($validatedData['interview_schedule'])->format('F d, Y \a\t h:i A');
            $message = "Your interview has been scheduled on {$interviewDate} at {$validatedData['interview_location']}, {$validatedData['interview_building']}, {$validatedData['interview_room']}. Please arrive 15 minutes before the scheduled time.";

            $this->createNotificationsForApplicants(
                $validatedData['applicant_ids'],
                'Interview Scheduled',
                $message,
                'Information'
            );

            return back()->with('success', "Interviews assigned to {$updated} applicants successfully.");

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to assign interviews: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK EVALUATE INTERVIEW
    // ================================================================================================

    /**
     * Bulk evaluate interview results (Interview is FIRST)
     */
    public function bulkEvaluateInterview(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'applicant_ids' => 'required|array',
                'applicant_ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id',
                'results' => 'nullable|string|in:Passed,Failed',
                'score' => 'nullable|numeric|min:0',
                'out_of' => 'nullable|numeric|gt:0',
            ]);

            $updated = DB::transaction(function () use ($validatedData) {
                $count = 0;
                $threshold = 75.0;
                $hasNumeric = isset($validatedData['score']) && isset($validatedData['out_of']);
                $score = $validatedData['score'] ?? null;
                $outOf = $validatedData['out_of'] ?? null;
                $percentage = null;
                $computedResult = null;

                if ($hasNumeric) {
                    // compute percentage and result
                    $percentage = $outOf > 0 ? round(($score / $outOf) * 100, 2) : 0;
                    $computedResult = $percentage >= $threshold ? 'Passed' : 'Failed';
                }

                foreach ($validatedData['applicant_ids'] as $applicantId) {
                    $updateData = [
                        'updated_at' => now(),
                    ];

                    if ($hasNumeric) {
                        $updateData['score'] = $score;
                        $updateData['out_of'] = $outOf;
                        $updateData['percentage'] = $percentage;
                        $updateData['results'] = $computedResult;
                    } else {
                        // fallback to explicit pass/fail
                        $updateData['results'] = $validatedData['results'];
                    }

                    DB::table('spes_interview_tbl')
                        ->where('applicant_id', $applicantId)
                        ->update($updateData);

                    // Interview is FIRST, so if passed → go to For Examination
                    $finalResult = $hasNumeric ? $computedResult : $validatedData['results'];
                    $nextStatus = $finalResult === 'Passed' ? 'For Examination' : 'Rejected';
                    $interviewStatus = $finalResult === 'Passed' ? 'Passed' : 'Failed';
                    $examStatus = $finalResult === 'Passed' ? 'Pending' : 'Failed';

                    DB::table('spes_new_applicant_tbl')
                        ->where('applicant_id', $applicantId)
                        ->update([
                            'interview_status' => $interviewStatus,
                            'exam_status' => $examStatus,
                            'status' => $nextStatus,
                            'updated_at' => now(),
                        ]);

                    $count++;
                }

                return $count;
            });

            // Create notifications
            $notifyResult = (isset($validatedData['score']) && isset($validatedData['out_of']))
                ? (($validatedData['out_of'] > 0 && round(($validatedData['score'] / $validatedData['out_of']) * 100, 2) >= 75.0) ? 'Passed' : 'Failed')
                : ($validatedData['results'] ?? 'Failed');

            if ($notifyResult === 'Passed') {
                $this->createNotificationsForApplicants(
                    $validatedData['applicant_ids'],
                    'Interview Passed',
                    'Congratulations! You have successfully passed the SPES interview. You will be scheduled for examination soon.',
                    'Success'
                );
            } else {
                $this->createNotificationsForApplicants(
                    $validatedData['applicant_ids'],
                    'Application Update',
                    'Unfortunately, you did not pass the SPES interview. Thank you for your interest in the program.',
                    'Information'
                );
            }

            return redirect()->back()->with('success', "Interview results updated for {$updated} applicants successfully.");

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to evaluate interviews: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK ASSIGN EXAM (SECOND STEP - After Interview)
    // ================================================================================================

    /**
     * Bulk assign exam details to applicants
     */
    public function bulkAssignExam(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'applicant_ids' => 'required|array',
                'applicant_ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id',
                'examinee' => 'required|string|max:255',
                'exam_batch' => 'required|string|max:10',
                'exam_schedule' => 'required|date|after_or_equal:today',
                'exam_location' => 'required|string|max:255',
                'exam_building' => 'required|string|max:255',
                'exam_room' => 'required|string|max:255',
            ]);

            $updated = DB::transaction(function () use ($validatedData) {
                $count = 0;

                foreach ($validatedData['applicant_ids'] as $applicantId) {
                    DB::table('spes_exam_tbl')->updateOrInsert(
                        ['applicant_id' => $applicantId],
                        [
                            'examinee' => $validatedData['examinee'],
                            'exam_batch' => $validatedData['exam_batch'],
                            'exam_schedule' => $validatedData['exam_schedule'],
                            'exam_location' => $validatedData['exam_location'],
                            'exam_building' => $validatedData['exam_building'],
                            'exam_room' => $validatedData['exam_room'],
                            'results' => 'Ongoing',
                            'updated_at' => now(),
                        ]
                    );

                    DB::table('spes_new_applicant_tbl')
                        ->where('applicant_id', $applicantId)
                        ->update([
                            'exam_status' => 'Ongoing',
                            'status' => 'Scheduled Examination',
                            'updated_at' => now(),
                        ]);

                    $count++;
                }

                return $count;
            });

            // Create notifications
            $examDate = Carbon::parse($validatedData['exam_schedule'])->format('F d, Y \a\t h:i A');
            $message = "Your examination has been scheduled on {$examDate} at {$validatedData['exam_location']}, {$validatedData['exam_building']}, {$validatedData['exam_room']}. Please arrive 15 minutes before the scheduled time.";

            $this->createNotificationsForApplicants(
                $validatedData['applicant_ids'],
                'Examination Scheduled',
                $message,
                'Information'
            );

            return back()->with('success', "Exams assigned to {$updated} applicants successfully.");

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to assign exams: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK EVALUATE EXAM (After Interview)
    // ================================================================================================

    /**
     * Bulk evaluate exam results
     */
    public function bulkEvaluateExam(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'applicant_ids' => 'required|array',
                'applicant_ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id',
                // For Local applicants, numeric scoring is supported; otherwise manual Pass/Fail
                'results' => 'nullable|string|in:Passed,Failed',
                'score' => 'nullable|numeric|min:0',
                'out_of' => 'nullable|numeric|gt:0',
            ]);

            $updated = DB::transaction(function () use ($validatedData) {
                $count = 0;
                $threshold = 75.0;
                $hasNumeric = isset($validatedData['score']) && isset($validatedData['out_of']);
                $score = $validatedData['score'] ?? null;
                $outOf = $validatedData['out_of'] ?? null;
                $percentage = null;
                $computedResult = null;

                if ($hasNumeric) {
                    $percentage = $outOf > 0 ? round(($score / $outOf) * 100, 2) : 0;
                    $computedResult = $percentage >= $threshold ? 'Passed' : 'Failed';
                }

                foreach ($validatedData['applicant_ids'] as $applicantId) {
                    $updateData = [
                        'updated_at' => now(),
                    ];

                    if ($hasNumeric) {
                        $updateData['score'] = $score;
                        $updateData['out_of'] = $outOf;
                        $updateData['percentage'] = $percentage;
                        $updateData['results'] = $computedResult;
                    } else {
                        $updateData['results'] = $validatedData['results'];
                    }

                    DB::table('spes_exam_tbl')
                        ->where('applicant_id', $applicantId)
                        ->update($updateData);

                    // Exam is SECOND (after interview), so if passed → go to For Verification
                    $finalResult = $hasNumeric ? $computedResult : $validatedData['results'];
                    $nextStatus = $finalResult === 'Passed' ? 'For Verification' : 'Rejected';
                    $examStatus = $finalResult === 'Passed' ? 'Passed' : 'Failed';

                    DB::table('spes_new_applicant_tbl')
                        ->where('applicant_id', $applicantId)
                        ->update([
                            'exam_status' => $examStatus,
                            'status' => $nextStatus,
                            'updated_at' => now(),
                        ]);

                    $count++;
                }

                return $count;
            });

            // Create notifications
            $notifyResult = (isset($validatedData['score']) && isset($validatedData['out_of']))
                ? (($validatedData['out_of'] > 0 && round(($validatedData['score'] / $validatedData['out_of']) * 100, 2) >= 75.0) ? 'Passed' : 'Failed')
                : ($validatedData['results'] ?? 'Failed');

            if ($notifyResult === 'Passed') {
                $this->createNotificationsForApplicants(
                    $validatedData['applicant_ids'],
                    'Examination Passed',
                    'Congratulations! You have successfully passed the SPES examination. Your application is now pending final verification.',
                    'Success'
                );
            } else {
                $this->createNotificationsForApplicants(
                    $validatedData['applicant_ids'],
                    'Application Update',
                    'Unfortunately, you did not pass the SPES examination. Thank you for your interest in the program.',
                    'Information'
                );
            }

            return redirect()->back()->with('success', "Exam results updated for {$updated} applicants successfully.");

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to evaluate exams: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK APPROVE/REJECT APPLICATION
    // ================================================================================================

    /**
     * Bulk move applications to Contract Signing (after verification)
     */
    public function bulkMoveToContractSigning(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id'
            ]);

            $updated = SpesNewApplicant::whereIn('applicant_id', $request->input('ids'))
                ->update(['status' => 'Contract Signing']);

            $this->createNotificationsForApplicants(
                $request->input('ids'),
                'Application Approved',
                'Congratulations! Your SPES application has been approved. Please visit the PESO office to sign your contract.',
                'Success'
            );

            return redirect()->back()->with('success', $updated . ' applicant(s) approved and moved to Contract Signing successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to move to contract signing: ' . $e->getMessage());
        }
    }

    /**
     * Bulk approve applications (final approval after contract signing)
     */
    public function bulkApproveApplication(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id'
            ]);

            $updated = SpesNewApplicant::whereIn('applicant_id', $request->input('ids'))
                ->update(['status' => 'Approved']);

            $this->createNotificationsForApplicants(
                $request->input('ids'),
                'Contract Signed',
                'Congratulations! You have successfully signed your SPES contract. Your application is now fully approved and you will be assigned a SPES ID soon.',
                'Success'
            );

            return redirect()->back()->with('success', $updated . ' applicant(s) contract signed and approved successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to approve applications: ' . $e->getMessage());
        }
    }

    /**
     * Bulk reject applications
     */
    public function bulkRejectApplication(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id'
            ]);

            $updated = SpesNewApplicant::whereIn('applicant_id', $request->input('ids'))
                ->update(['status' => 'Rejected']);

            $this->createNotificationsForApplicants(
                $request->input('ids'),
                'Application Status',
                'We regret to inform you that your SPES application has been rejected. Please contact the PESO office for more information.',
                'Information'
            );

            return redirect()->back()->with('success', $updated . ' applicant(s) rejected successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to reject applications: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // BULK COMPLETE REQUIREMENTS
    // ================================================================================================

    /**
     * Bulk mark requirements as Complete
     */
    public function bulkCompleteRequirements(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id'
            ]);

            $applicantIds = $request->input('ids');
            $updatedCount = 0;

            $nameByApplicantId = DB::table('spes_new_applicant_tbl as a')
                ->leftJoin('spes_info_tbl as si', 'a.spes_info_id', '=', 'si.spes_info_id')
                ->leftJoin('personal_info_tbl as pi', 'si.personal_id', '=', 'pi.personal_id')
                ->whereIn('a.applicant_id', $applicantIds)
                ->select([
                    'a.applicant_id',
                    DB::raw('COALESCE(pi.firstname, "") as firstname'),
                    DB::raw('COALESCE(pi.lastname, "") as lastname'),
                ])
                ->get()
                ->keyBy('applicant_id');

            $lovDocs = DB::table('spes_document_tbl')
                ->whereIn('applicant_id', $applicantIds)
                ->where('document_type', 'letter_of_verification')
                ->where('status', '!=', 'Archived')
                ->orderByDesc('spes_document_id')
                ->get();

            $latestLovByApplicantId = [];
            foreach ($lovDocs as $d) {
                if (!isset($latestLovByApplicantId[$d->applicant_id])) {
                    $latestLovByApplicantId[$d->applicant_id] = $d;
                }
            }

            /*
            $notUploaded = [];
            $notVerified = [];
            foreach ($applicantIds as $applicantId) {
                $n = $nameByApplicantId->get($applicantId);
                $name = trim(((string) ($n->lastname ?? '')) . ', ' . ((string) ($n->firstname ?? '')));
                $doc = $latestLovByApplicantId[$applicantId] ?? null;
                $hasUpload = $doc && isset($doc->captured_document) && trim((string) $doc->captured_document) !== '';
                if (!$hasUpload) {
                    $notUploaded[] = $name !== ',' ? $name : ('Applicant ID ' . $applicantId);
                    continue;
                }
                if (($doc->results ?? null) !== 'High Confidence') {
                    $notVerified[] = $name !== ',' ? $name : ('Applicant ID ' . $applicantId);
                }
            }

            if (!empty($notUploaded)) {
                $list = implode(', ', array_slice($notUploaded, 0, 5));
                $more = count($notUploaded) > 5 ? (' and ' . (count($notUploaded) - 5) . ' more') : '';
                return redirect()->back()->with('error', 'Some selected applicant(s) have not yet uploaded their Letter of Verification: ' . $list . $more . '.');
            }
            if (!empty($notVerified)) {
                $list = implode(', ', array_slice($notVerified, 0, 5));
                $more = count($notVerified) > 5 ? (' and ' . (count($notVerified) - 5) . ' more') : '';
                return redirect()->back()->with('error', 'You must verify first the Letter of Verification for: ' . $list . $more . '.');
            }
            */

            DB::transaction(function () use ($applicantIds, &$updatedCount) {
                // Get all documents for these applicants
                $allDocs = DB::table('spes_document_tbl')
                    ->whereIn('applicant_id', $applicantIds)
                    ->get()
                    ->groupBy('applicant_id');

                // Get SPES info IDs to fetch previous SPES documents
                $applicants = DB::table('spes_new_applicant_tbl')
                    ->whereIn('applicant_id', $applicantIds)
                    ->get()
                    ->keyBy('applicant_id');

                $spesInfoIds = $applicants->pluck('spes_info_id');
                $spesRecords = DB::table('spes_tbl')
                    ->whereIn('spes_info_id', $spesInfoIds)
                    ->get()
                    ->keyBy('spes_info_id');

                $spesIds = $spesRecords->pluck('spes_id');
                $spesDocs = DB::table('spes_document_tbl')
                    ->whereIn('spes_id', $spesIds)
                    ->get()
                    ->groupBy('spes_id');

                $docMapping = [
                    '1st_sem_regform' => '1st_sem_regform',
                    '2nd_sem_regform' => '2nd_sem_regform',
                    '1st_sem_cog' => '1st_sem_cog',
                    '1st_quarter_cog' => '1st_sem_cog',
                    '1st_quarter_coe' => '1st_sem_regform',
                    'brgy_indigency' => 'brgy_indigency',
                ];

                foreach ($applicantIds as $applicantId) {
                    // Check if applicant has all required documents verified
                    $applicantDocs = $allDocs->get($applicantId) ?? collect();

                    // Merge with SPES docs if applicable
                    $applicant = $applicants->get($applicantId);
                    if ($applicant && isset($spesRecords[$applicant->spes_info_id])) {
                        $spesId = $spesRecords[$applicant->spes_info_id]->spes_id;
                        $applicantSpesDocs = $spesDocs->get($spesId) ?? collect();
                        $applicantDocs = $applicantDocs->merge($applicantSpesDocs);
                    }

                    $docsByKey = $applicantDocs->keyBy('document_type');
                    $missingOrUnverified = [];

                    // Define required docs based on classification/logic?
                    // For now, let's assume we check ALL mapped docs if they are required.
                    // But wait, "Complete Requirements" usually means completing what is needed.
                    // The safest bet is: if we are auto-completing, we are saying "Yes, they have everything".
                    // So we must ensure they have High Confidence docs for the standard requirements.

                    // Standard requirements that need verification:
                    $requiredDocs = ['1st_sem_regform', '2nd_sem_regform', '1st_sem_cog', 'brgy_indigency'];

                    // However, not all applicants need all docs (e.g. 1st vs 2nd sem).
                    // But if we are bulk completing, we are likely approving them for a step.
                    // Let's check against the documents that EXIST or SHOULD EXIST.
                    // If we stick to the user rule: "if the spes document is not yet HIgh Confidence then it cant change to Submitted"
                    // In bulk complete, we are changing ALL to submitted. So we must check ALL mapped types.

                    // TEMPORARILY DISABLED: Allow bulk complete without document verification
                    /*
                    foreach ($docMapping as $reqKey => $docType) {
                        // Check if this document type is relevant for the applicant?
                        // For simplicity and safety, let's check if the doc exists and is verified.
                        // If it doesn't exist, we can't verify it.
                        // The user said: "put also if the document doesnt exists it is Pending" -> so blocked.
                        // But wait, does every applicant need '2nd_sem_regform'? Maybe not.
                        // We should only block if the requirement is APPLICABLE.
                        // Since we don't know exactly which are applicable without complex logic,
                        // let's check the ones that define the "Folder 2" and "Folder 3" content mostly.

                        // Actually, let's look at what we are updating:
                        // Folder 2: 1st_sem_regform, 2nd_sem_regform, 1st_sem_cog...
                        // If we set '1st_sem_regform' = 'Submitted', we MUST have a verified '1st_sem_regform' doc.

                        // So for each mapped document type, we check if it is verified.
                        // If ANY of the critical docs are missing/unverified, we skip this applicant or fail?
                        // Let's skip and count successful ones.

                        $doc = $docsByKey->get($docType);
                        if (!$doc || $doc->results !== 'High Confidence') {
                            $missingOrUnverified[] = $docType;
                        }
                    }

                    // If any document is missing/unverified, we CANNOT auto-complete this applicant.
                    // We skip this applicant.
                    if (!empty($missingOrUnverified)) {
                        continue;
                    }
                    */

                    $requirementRecord = DB::table('spes_requirement_tbl')
                        ->where('applicant_id', $applicantId)
                        ->first();

                    if (!$requirementRecord) {
                        $this->createDefaultRequirements($applicantId);
                        $requirementRecord = DB::table('spes_requirement_tbl')
                            ->where('applicant_id', $applicantId)
                            ->first();
                    }

                    if ($requirementRecord) {
                        // Update all folders to Submitted
                        DB::table('folder1_tbl')
                            ->where('folder1_id', $requirementRecord->folder1_id)
                            ->update([
                                'application_form' => 'Submitted',
                                'employment_cert' => 'Submitted',
                                'school_cert' => 'Submitted',
                                'updated_at' => now(),
                            ]);

                        DB::table('folder2_tbl')
                            ->where('folder2_id', $requirementRecord->folder2_id)
                            ->update([
                                '1st_sem_regform' => 'Submitted',
                                '2nd_sem_regform' => 'Submitted',
                                '1st_sem_cog' => 'Submitted',
                                '1st_quarter_cog' => 'Submitted',
                                '1st_quarter_coe' => 'Submitted',
                                'letter_of_verification' => 'Submitted',
                                'updated_at' => now(),
                            ]);

                        DB::table('folder3_tbl')
                            ->where('folder3_id', $requirementRecord->folder3_id)
                            ->update([
                                'brgy_indigency' => 'Submitted',
                                'birth_cert' => 'Submitted',
                                'updated_at' => now(),
                            ]);

                        DB::table('folder4_tbl')
                            ->where('folder4_id', $requirementRecord->folder4_id)
                            ->update([
                                'application_form' => 'Submitted',
                                'coe' => 'Submitted',
                                'school_cert' => 'Submitted',
                                '1st_sem_regform' => 'Submitted',
                                '2nd_sem_regform' => 'Submitted',
                                '1st_sem_cog' => 'Submitted',
                                'brgy_indigency' => 'Submitted',
                                '1st_quarter_cog' => 'Submitted',
                                '1st_quarter_coe' => 'Submitted',
                                'birth_cert' => 'Submitted',
                                'updated_at' => now(),
                            ]);

                        // Mark all folders as Complete
                        DB::table('spes_requirement_tbl')
                            ->where('applicant_id', $applicantId)
                            ->update([
                                'folder1_status' => 'Complete',
                                'folder2_status' => 'Complete',
                                'folder3_status' => 'Complete',
                                'folder4_status' => 'Complete',
                                'updated_at' => now(),
                            ]);

                        $updatedCount++;
                    }
                }
            });

            $this->createNotificationsForApplicants(
                $applicantIds,
                'Requirements Completed',
                'You have completed all required documents. Your application is now ready for the next step.',
                'Success'
            );

            return redirect()->back()->with('success', $updatedCount . ' applicant requirement(s) completed successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to complete requirements: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // CONVERT TO SPES
    // ================================================================================================

    /**
     * Assign SPES IDs to approved applicants
     */
    public function convertToSpes(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'applicant_ids' => 'required|array|size:1',
                'applicant_ids.*' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id',
                'spes_id_no' => 'required|string',
            ]);

            // Orientation must be Done for this applicant's batch and district before conversion
            $applicantIdForCheck = $validatedData['applicant_ids'][0];
            $applicantForCheck = DB::table('spes_new_applicant_tbl')
                ->where('applicant_id', $applicantIdForCheck)
                ->first();

            if ($applicantForCheck) {
                $orientationDone = DB::table('spes_orientation_tbl')
                    ->where('spes_info_id', $applicantForCheck->spes_info_id)
                    ->where('spes_batch_id', $applicantForCheck->spes_batch_id)
                    ->where('district', $applicantForCheck->district)
                    ->where('results', 'Done')
                    ->exists();

                if (!$orientationDone) {
                    return redirect()->back()->with('info', 'Cannot assign SPES ID. Orientation for this applicant\'s district and batch must be marked as Done first.');
                }
            }

            DB::transaction(function () use ($validatedData) {
                $applicantId = $validatedData['applicant_ids'][0];

                $applicant = DB::table('spes_new_applicant_tbl')
                    ->where('applicant_id', $applicantId)
                    ->whereIn('status', ['Approved', 'For Verification'])
                    ->first();

                if (!$applicant) {
                    throw new \Exception('Applicant not found or not eligible for conversion');
                }

                // Orientation validation is enforced above; proceed with conversion

                $spesIdNo = $validatedData['spes_id_no'];

                // Check uniqueness
                $exists = DB::table('spes_tbl')
                    ->where('spes_id_no', $spesIdNo)
                    ->exists();
                if ($exists) {
                    throw new \Exception('SPES ID Number already exists');
                }

                // Get user_id
                $info = DB::table('spes_info_tbl')
                    ->select('user_id')
                    ->where('spes_info_id', $applicant->spes_info_id)
                    ->first();
                if (!$info || !$info->user_id) {
                    throw new \Exception('Linked user account not found for applicant');
                }

                // Update user role to SPES
                DB::table('users')
                    ->where('user_id', $info->user_id)
                    ->update([
                        'role' => 'SPES',
                        'updated_at' => now()
                    ]);

                // Create SPES student record
                $spesId = DB::table('spes_tbl')->insertGetId([
                    'user_id' => $info->user_id,
                    'spes_info_id' => $applicant->spes_info_id,
                    'spes_batch_id' => $applicant->spes_batch_id,
                    'spes_id_no' => $spesIdNo,
                    'classification' => $applicant->classification,
                    'district' => $applicant->district,
                    'status' => 'Ongoing',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Create initial availment
                $batch = DB::table('spes_batch_tbl')
                    ->where('spes_batch_id', $applicant->spes_batch_id)
                    ->first();

                if (!$batch) {
                    throw new \Exception('No ongoing SPES batch found.');
                }

                // Use batch start/end dates
                $availFrom = $batch->start_date;
                $availTo = $batch->end_date;

                $firstAvailmentId = DB::table('1st_availment_tbl')->insertGetId([
                    'spes_id' => $spesId,
                    'spes_batch_id' => $batch->spes_batch_id,
                    'avail_from' => $availFrom,
                    'avail_to' => $availTo,
                    'status' => 'Ongoing',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Create spes_availment record
                $availmentId = DB::table('spes_availment_tbl')->insertGetId([
                    'spes_id' => $spesId,
                    'classification' => $applicant->classification,
                    '1st_availment_id' => $firstAvailmentId,
                    '1st_availment_status' => 'Ongoing',
                    '2nd_availment_id' => null,
                    '2nd_availment_status' => null,
                    '3rd_availment_id' => null,
                    '3rd_availment_status' => null,
                    '4th_availment_id' => null,
                    '4th_availment_status' => null,
                    'status' => 'Ongoing',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Create deployment placeholder for the new SPES using updateOrInsert to prevent duplicates
                DB::table('deployment_tbl')->updateOrInsert(
                    [
                        'spes_id' => $spesId,
                        'availment_id' => $firstAvailmentId,
                        'spes_batch_id' => $batch->spes_batch_id
                    ],
                    [
                        'spes_id' => $spesId,
                        'availment_id' => $firstAvailmentId, // Use the specific 1st availment ID
                        'spes_batch_id' => $batch->spes_batch_id,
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

                // Archive applicant
                DB::table('spes_new_applicant_tbl')
                    ->where('applicant_id', $applicantId)
                    ->update(['status' => 'Archived', 'updated_at' => now()]);
            });

            // Create notification
            $this->createNotificationsForApplicants(
                $validatedData['applicant_ids'],
                'Welcome to SPES',
                "Congratulations! You have been assigned SPES ID: {$validatedData['spes_id_no']}. Welcome to the SPES program!",
                'Success'
            );

            try {
                $applicantId = (int) $validatedData['applicant_ids'][0];
                $row = DB::table('spes_new_applicant_tbl as a')
                    ->join('spes_info_tbl as si', 'a.spes_info_id', '=', 'si.spes_info_id')
                    ->where('a.applicant_id', $applicantId)
                    ->select(['a.spes_batch_id', 'si.user_id'])
                    ->first();

                if ($row && isset($row->spes_batch_id) && isset($row->user_id)) {
                    $batchTitle = (string) (DB::table('spes_batch_tbl')->where('spes_batch_id', (int) $row->spes_batch_id)->value('spes_batch') ?? '');
                    if ($batchTitle !== '') {
                        $conversationId = DB::table('chat_conversation_tbl')
                            ->where('type', 'group')
                            ->where('title', $batchTitle)
                            ->value('conversation_id');

                        if (!$conversationId) {
                            $creatorAdminId = (int) (auth()->user()->user_id ?? auth()->id());
                            $conversationId = DB::table('chat_conversation_tbl')->insertGetId([
                                'type' => 'group',
                                'title' => $batchTitle,
                                'created_by_user_id' => $creatorAdminId ?: null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }

                        $p = [
                            'conversation_id' => (int) $conversationId,
                            'user_id' => (int) $row->user_id,
                            'last_read_message_id' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        if (\Illuminate\Support\Facades\Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                            $p['archived_at'] = null;
                        }
                        DB::table('chat_participant_tbl')->insertOrIgnore([$p]);
                    }
                }
            } catch (\Exception $e) {
            }

            return redirect()->back()->with('success', 'SPES ID successfully assigned to applicant.');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to assign SPES ID: ' . $e->getMessage());
        }
    }

    // ================================================================================================
    // HELPER METHODS
    // ================================================================================================

    /**
     * Create notifications for applicants
     */
    private function createNotificationsForApplicants($applicantIds, $title, $message, $type)
    {
        try {
            $notifications = [];

            foreach ($applicantIds as $applicantId) {
                // Get user_id from applicant through spes_info_tbl
                $userId = DB::table('spes_new_applicant_tbl')
                    ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                    ->where('spes_new_applicant_tbl.applicant_id', $applicantId)
                    ->value('spes_info_tbl.user_id');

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
        }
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

    /**
     * Get requirements for a specific applicant
     */
    public function getRequirements($applicantId)
    {
        try {
            $applicant = SpesNewApplicant::find($applicantId);
            if (!$applicant) {
                return response()->json(['error' => 'Applicant not found'], 404);
            }

            $requirements = DB::table('spes_requirement_tbl')
                ->where('applicant_id', $applicantId)
                ->first();

            if (!$requirements) {
                $this->createDefaultRequirements($applicantId);
                $requirements = DB::table('spes_requirement_tbl')
                    ->where('applicant_id', $applicantId)
                    ->first();
            }

            $folder1 = DB::table('folder1_tbl')->where('folder1_id', $requirements->folder1_id)->first();
            $folder2 = DB::table('folder2_tbl')->where('folder2_id', $requirements->folder2_id)->first();
            $folder3 = DB::table('folder3_tbl')->where('folder3_id', $requirements->folder3_id)->first();
            $folder4 = DB::table('folder4_tbl')->where('folder4_id', $requirements->folder4_id)->first();

            $docsByApplicant = DB::table('spes_document_tbl')
                ->leftJoin('users as verifier', 'spes_document_tbl.verified_by_id', '=', 'verifier.user_id')
                ->where('applicant_id', $applicantId)
                ->select('spes_document_tbl.*', 'verifier.firstname as verifier_firstname', 'verifier.lastname as verifier_lastname')
                ->orderBy('created_at', 'desc')
                ->get();

            $goScanDocuments = $docsByApplicant;

            $spesRecord = DB::table('spes_tbl')
                ->select('spes_id')
                ->where('spes_info_id', $applicant->spes_info_id)
                ->first();

            if ($spesRecord) {
                $docsBySpes = DB::table('spes_document_tbl')
                    ->leftJoin('users as verifier', 'spes_document_tbl.verified_by_id', '=', 'verifier.user_id')
                    ->where('spes_id', $spesRecord->spes_id)
                    ->select('spes_document_tbl.*', 'verifier.firstname as verifier_firstname', 'verifier.lastname as verifier_lastname')
                    ->orderBy('created_at', 'desc')
                    ->get();

                $goScanDocuments = $goScanDocuments
                    ->merge($docsBySpes)
                    ->unique('spes_document_id')
                    ->values();
            }

            return response()->json([
                'success' => true,
                'requirements' => [
                    'folder1' => $folder1,
                    'folder2' => $folder2,
                    'folder3' => $folder3,
                    'folder4' => $folder4,
                    'goScanDocuments' => $goScanDocuments
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to load requirements: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Save requirements for a specific applicant
     */
    public function saveRequirements(Request $request)
    {
        try {
            $request->validate([
                'applicant_id' => 'required|integer|exists:spes_new_applicant_tbl,applicant_id',
                'requirements' => 'required|array',
                'requirements.folder1' => 'required|array',
                'requirements.folder2' => 'required|array',
                'requirements.folder3' => 'required|array',
                'requirements.folder4' => 'required|array',
            ]);

            $applicantId = $request->input('applicant_id');
            $requirements = $request->input('requirements');

            $applicant = DB::table('spes_new_applicant_tbl')
                ->where('applicant_id', $applicantId)
                ->first();
            if (!$applicant) {
                return response()->json(['success' => false, 'error' => 'Applicant not found'], 404);
            }

            $lov = DB::table('spes_document_tbl')
                ->where('applicant_id', $applicantId)
                ->where('document_type', 'letter_of_verification')
                ->where('status', '!=', 'Archived')
                ->orderByDesc('spes_document_id')
                ->first();
            if (!$lov || !isset($lov->captured_document) || trim((string) $lov->captured_document) === '') {
                return response()->json([
                    'success' => false,
                    'error' => 'This applicant has not yet uploaded their Letter of Verification.'
                ], 422);
            }
            if (($lov->results ?? null) !== 'High Confidence') {
                return response()->json([
                    'success' => false,
                    'error' => 'You must verify first the Letter of Verification before saving.'
                ], 422);
            }

            DB::transaction(function () use ($applicantId, $requirements) {
                $requirementRecord = DB::table('spes_requirement_tbl')
                    ->where('applicant_id', $applicantId)
                    ->first();

                if (!$requirementRecord) {
                    $this->createDefaultRequirements($applicantId);
                    $requirementRecord = DB::table('spes_requirement_tbl')
                        ->where('applicant_id', $applicantId)
                        ->first();
                }

                // Update folders
                DB::table('folder1_tbl')
                    ->where('folder1_id', $requirementRecord->folder1_id)
                    ->update([
                        'application_form' => $requirements['folder1']['application_form'] ?? 'Not Submitted',
                        'employment_cert' => $requirements['folder1']['employment_cert'] ?? 'Not Submitted',
                        'school_cert' => $requirements['folder1']['school_cert'] ?? 'Not Submitted',
                        'updated_at' => now()
                    ]);

                DB::table('folder2_tbl')
                    ->where('folder2_id', $requirementRecord->folder2_id)
                    ->update([
                        '1st_sem_regform' => $requirements['folder2']['1st_sem_regform'] ?? 'Not Submitted',
                        '2nd_sem_regform' => $requirements['folder2']['2nd_sem_regform'] ?? 'Not Submitted',
                        '1st_sem_cog' => $requirements['folder2']['1st_sem_cog'] ?? 'Not Submitted',
                        '1st_quarter_cog' => $requirements['folder2']['1st_quarter_cog'] ?? 'Not Submitted',
                        '1st_quarter_coe' => $requirements['folder2']['1st_quarter_coe'] ?? 'Not Submitted',
                        'letter_of_verification' => $requirements['folder2']['letter_of_verification'] ?? 'Not Submitted',
                        'updated_at' => now()
                    ]);

                DB::table('folder3_tbl')
                    ->where('folder3_id', $requirementRecord->folder3_id)
                    ->update([
                        'brgy_indigency' => $requirements['folder3']['brgy_indigency'] ?? 'Not Submitted',
                        'birth_cert' => $requirements['folder3']['birth_cert'] ?? 'Not Submitted',
                        'updated_at' => now()
                    ]);

                DB::table('folder4_tbl')
                    ->where('folder4_id', $requirementRecord->folder4_id)
                    ->update([
                        'application_form' => $requirements['folder4']['application_form'] ?? 'Not Submitted',
                        'coe' => $requirements['folder4']['coe'] ?? 'Not Submitted',
                        'school_cert' => $requirements['folder4']['school_cert'] ?? 'Not Submitted',
                        '1st_sem_regform' => $requirements['folder4']['1st_sem_regform'] ?? 'Not Submitted',
                        '2nd_sem_regform' => $requirements['folder4']['2nd_sem_regform'] ?? 'Not Submitted',
                        '1st_sem_cog' => $requirements['folder4']['1st_sem_cog'] ?? 'Not Submitted',
                        'brgy_indigency' => $requirements['folder4']['brgy_indigency'] ?? 'Not Submitted',
                        '1st_quarter_cog' => $requirements['folder4']['1st_quarter_cog'] ?? 'Not Submitted',
                        '1st_quarter_coe' => $requirements['folder4']['1st_quarter_coe'] ?? 'Not Submitted',
                        'birth_cert' => $requirements['folder4']['birth_cert'] ?? 'Not Submitted',
                        'updated_at' => now()
                    ]);

                // Calculate and update folder statuses
                DB::table('spes_requirement_tbl')
                    ->where('applicant_id', $applicantId)
                    ->update([
                        'folder1_status' => $this->calculateFolderStatus($requirements['folder1']),
                        'folder2_status' => $this->calculateFolderStatus($requirements['folder2']),
                        'folder3_status' => $this->calculateFolderStatus($requirements['folder3']),
                        'folder4_status' => $this->calculateFolderStatus($requirements['folder4']),
                        'updated_at' => now()
                    ]);
            });

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to save requirements: ' . $e->getMessage()], 500);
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
     * Check if SPES ID already exists
     */
    public function checkSpesId(Request $request)
    {
        try {
            $request->validate([
                'spes_ay_id' => 'required|string',
                'spes_id_number' => 'required|string'
            ]);

            $spesIdNumber = $request->input('spes_id_number');

            // Check if SPES ID Number (PGL-SPES-XXXXXX) exists
            $existingSpesIdNumber = DB::table('spes_tbl')
                ->where('spes_id_no', $spesIdNumber)
                ->first();

            return response()->json([
                'exists' => (bool) $existingSpesIdNumber,
                'existing_spes_id_number' => (bool) $existingSpesIdNumber
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to check SPES ID: ' . $e->getMessage()], 500);
        }
    }

    // ================================================================================================
    // EXPORT APPLICANTS
    // ================================================================================================

    /**
     * Export applicants to CSV
     */
    public function export(Request $request)
    {
        try {
            $filters = $this->getFilters($request);

            $columns = $request->input('columns', '');
            $selectedColumns = $columns ? explode(',', $columns) : ['no', 'batch', 'firstname', 'lastname', 'barangay', 'sex', 'age', 'exam_status', 'interview_status', 'status'];

            $query = $this->buildQuery($filters);
            $applicants = $query->get();

            // Get current SPES batch for filename
            $currentSpesBatch = $filters['spesBatch'] ?? 'Unknown';

            // Filename
            $filename = 'Applicants';
            if ($currentSpesBatch) {
                $filename .= '_' . str_replace('-', '_', $currentSpesBatch);
            }
            $filename .= '.csv';

            $export = new \App\Exports\ApplicantsExport($applicants, $selectedColumns);
            $data = $export->create();
            return new StreamedResponse(function () use ($data) {
                $handle = fopen('php://output', 'w');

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
    // IMPORT APPLICANTS
    // ================================================================================================

    /**
     * Import applicants from CSV
     */
    public function import(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:2048'
            ]);

            // Check if there's an ongoing SPES batch
            $ongoingSpesBatch = DB::table('spes_batch_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingSpesBatch) {
                return redirect()->back()->withErrors([
                    'import_error' => 'No ongoing SPES batch found. Please start a new batch first before importing applicants.'
                ]);
            }

            // Check if there are any open application periods for this SPES batch
            $openApplicationDates = DB::table('application_date_tbl')
                ->where('spes_batch_id', $ongoingSpesBatch->spes_batch_id)
                ->where('status', 'Open')
                ->orderBy('district')
                ->orderBy('batch')
                ->get()
                ->map(function ($item) {
                    return (array) $item; // Convert stdClass to array
                });

            if ($openApplicationDates->isEmpty()) {
                return redirect()->back()->withErrors([
                    'import_error' => 'No open application periods found for ' . $ongoingSpesBatch->spes_batch . '. Please set and open application periods first.'
                ]);
            }

            $file = $request->file('file');

            // Read CSV or Excel file
            $csvData = [];
            $header = [];
            $ext = strtolower($file->getClientOriginalExtension());

            if (in_array($ext, ['xlsx', 'xls'])) {
                // Parse using PhpSpreadsheet for Excel files
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file->getPathname());
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($file->getPathname());
                $sheet = $spreadsheet->getActiveSheet();
                $data = $sheet->toArray(null, true, true, true);

                // Process Excel data
                foreach ($data as $rowIndex => $rowValues) {
                    $row = array_map('trim', array_values($rowValues));

                    // Skip empty rows
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    if ($rowIndex === 1) {
                        $header = $row;
                    } else {
                        $csvData[] = $row;
                    }
                }
            } else {
                // Parse CSV files
                $csvData = array_map(function ($line) {
                    return array_map('trim', str_getcsv($line));
                }, file($file->getPathname()));

                // Remove empty rows
                $csvData = array_filter($csvData, function ($row) {
                    return !empty(array_filter($row));
                });

                $header = array_shift($csvData);
            }

            // Ensure we have data
            if (empty($header) || empty($csvData)) {
                return redirect()->back()->withErrors([
                    'import_error' => 'The uploaded file appears to be empty or has no valid data.'
                ]);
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

            // Use the import class with ongoing SPES batch and available application dates
            $import = new ApplicantsImport($csvData, $headerMap, $ongoingSpesBatch->spes_batch, $openApplicationDates->toArray());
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

}
