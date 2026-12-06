<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentManagementController extends Controller
{
    private function notifyUserId(int $userId, string $title, string $message, string $type = 'Information'): void
    {
        DB::table('notification_tbl')->insert([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function resolveOwnerUserId(?int $spesId, ?int $applicantId): ?int
    {
        if ($applicantId) {
            $uid = DB::table('spes_new_applicant_tbl')
                ->join('spes_info_tbl', 'spes_new_applicant_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
                ->where('spes_new_applicant_tbl.applicant_id', $applicantId)
                ->value('spes_info_tbl.user_id');
            return $uid ? (int) $uid : null;
        }
        if ($spesId) {
            $uid = DB::table('spes_tbl')->where('spes_id', $spesId)->value('user_id');
            return $uid ? (int) $uid : null;
        }
        return null;
    }

    private function docLabel(string $type): string
    {
        $map = [
            'letter_of_verification' => 'Letter of Verification',
            '1st_sem_regform' => '1st Semester Registration Form',
            '2nd_sem_regform' => '2nd Semester Registration Form',
            '1st_sem_cog' => '1st Semester Copy of Grades',
            'brgy_indigency' => 'Barangay Indigency',
        ];
        return $map[$type] ?? $type;
    }

    /**
     * Lists submitted documents (grouped per Applicant/SPES) for admin review.
     */
    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $perPage = $request->input('perPage', 10);
        $spesBatchId = $request->input('spes_batch_id', 'All');
        $ownerType = $request->input('owner_type', 'All');
        $statusFilter = $request->input('status_filter', 'Pending');
        if (!in_array($statusFilter, ['Pending', 'Rejected', 'Approved'], true)) {
            $statusFilter = 'Pending';
        }

        // Get ongoing batch if none selected
        if ($spesBatchId === 'All') {
            $ongoingBatch = DB::table('spes_batch_tbl')->where('status', 'Ongoing')->first();
            $spesBatchId = $ongoingBatch ? $ongoingBatch->spes_batch_id : 'All';
        }

        $query = DB::table('spes_document_tbl')
            ->leftJoin('spes_new_applicant_tbl as sna', 'spes_document_tbl.applicant_id', '=', 'sna.applicant_id')
            ->leftJoin('spes_tbl as st', 'spes_document_tbl.spes_id', '=', 'st.spes_id')
            ->leftJoin('spes_info_tbl as si_app', 'sna.spes_info_id', '=', 'si_app.spes_info_id')
            ->leftJoin('spes_info_tbl as si_spes', 'st.spes_info_id', '=', 'si_spes.spes_info_id')
            ->leftJoin('personal_info_tbl as pi', function ($join) {
                $join->on('pi.personal_id', '=', DB::raw('COALESCE(si_app.personal_id, si_spes.personal_id)'));
            })
            ->leftJoin('users as verifier', 'spes_document_tbl.verified_by_id', '=', 'verifier.user_id')
            ->select([
                'spes_document_tbl.*',
                'pi.profile_pic as profile_pic',
                DB::raw('COALESCE(pi.firstname, "") as firstname'),
                DB::raw('COALESCE(pi.middle, "") as middle'),
                DB::raw('COALESCE(pi.lastname, "") as lastname'),
                'verifier.firstname as verifier_firstname',
                'verifier.lastname as verifier_lastname',
                DB::raw('CASE WHEN spes_document_tbl.applicant_id IS NOT NULL THEN "Applicant" ELSE "SPES" END as owner_type'),
                DB::raw('COALESCE(spes_document_tbl.applicant_id, spes_document_tbl.spes_id) as owner_record_id'),
            ]);

        if ($spesBatchId !== 'All') {
            $query->where('spes_document_tbl.spes_batch_id', $spesBatchId);
        }
        if (in_array($ownerType, ['SPES', 'Applicant'], true)) {
            if ($ownerType === 'Applicant') {
                $query->whereNotNull('spes_document_tbl.applicant_id');
            } else {
                $query->whereNotNull('spes_document_tbl.spes_id');
            }
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('pi.firstname', 'like', "%{$search}%")
                    ->orWhere('pi.lastname', 'like', "%{$search}%")
                    ->orWhere('spes_document_tbl.document_type', 'like', "%{$search}%");
            });
        }

        $rawDocuments = $query
            ->latest('spes_document_tbl.created_at')
            ->get();

        $groupedDocuments = $rawDocuments
            ->groupBy(function ($doc) {
                return $doc->owner_type . '-' . $doc->owner_record_id;
            })
            ->map(function ($group) {
                $first = $group->first();

                $docMap = [];
                foreach ($group as $doc) {
                    if ($doc && $doc->document_type) {
                        $k = (string) $doc->document_type;
                        if (!isset($docMap[$k])) {
                            $docMap[$k] = $doc;
                        }
                    }
                }

                $required = ['letter_of_verification', '1st_sem_regform', '2nd_sem_regform', '1st_sem_cog', 'brgy_indigency'];
                $documents = collect($required)->map(function ($type) use ($docMap) {
                    if (isset($docMap[$type])) {
                        $d = $docMap[$type];
                        return [
                            'spes_document_id' => $d->spes_document_id,
                            'document_type' => $d->document_type,
                            'captured_document' => $d->captured_document,
                            'confidence_score' => $d->confidence_score,
                            'results' => $d->results,
                            'verified_at' => $d->verified_at,
                            'verified_by_id' => $d->verified_by_id,
                            'verifier_firstname' => $d->verifier_firstname,
                            'verifier_lastname' => $d->verifier_lastname,
                        ];
                    }
                    return [
                        'spes_document_id' => null,
                        'document_type' => $type,
                        'captured_document' => null,
                        'confidence_score' => null,
                        'results' => null,
                        'verified_at' => null,
                        'verified_by_id' => null,
                        'verifier_firstname' => null,
                        'verifier_lastname' => null,
                    ];
                })->values()->all();

                $extras = $group->filter(function ($doc) use ($required) {
                    return $doc && $doc->document_type && !in_array((string) $doc->document_type, $required, true);
                })->map(function ($doc) {
                    return [
                        'spes_document_id' => $doc->spes_document_id,
                        'document_type' => $doc->document_type,
                        'captured_document' => $doc->captured_document,
                        'confidence_score' => $doc->confidence_score,
                        'results' => $doc->results,
                        'verified_at' => $doc->verified_at,
                        'verified_by_id' => $doc->verified_by_id,
                        'verifier_firstname' => $doc->verifier_firstname,
                        'verifier_lastname' => $doc->verifier_lastname,
                    ];
                })->values()->all();
                $documents = array_merge($documents, $extras);

                return [
                    'group_key' => $first->owner_type . '-' . $first->owner_record_id,
                    'owner_type' => $first->owner_type,
                    'owner_record_id' => $first->owner_record_id,
                    'fullname' => trim($first->lastname . ', ' . $first->firstname . ' ' . $first->middle),
                    'firstname' => $first->firstname,
                    'middle' => $first->middle,
                    'lastname' => $first->lastname,
                    'profile_pic' => $first->profile_pic,
                    'document_ids' => $group->pluck('spes_document_id')->values()->all(),
                    'documents' => $documents,
                    'latest_created_at' => $group->max('created_at'),
                ];
            })
            ->filter(function ($g) use ($statusFilter) {
                $lov = null;
                if (isset($g['documents']) && is_array($g['documents'])) {
                    foreach ($g['documents'] as $d) {
                        if (($d['document_type'] ?? null) === 'letter_of_verification') {
                            $lov = $d;
                            break;
                        }
                    }
                }

                $results = $lov['results'] ?? null;
                if ($statusFilter === 'Approved') {
                    return $results === 'High Confidence';
                }
                if ($statusFilter === 'Rejected') {
                    return $results === 'Rejected';
                }
                return $results !== 'High Confidence' && $results !== 'Rejected';
            })
            ->sortByDesc('latest_created_at')
            ->values();

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $resolvedPerPage = $perPage === 'All' ? max($groupedDocuments->count(), 1) : (int) $perPage;
        $currentItems = $groupedDocuments
            ->slice(($currentPage - 1) * $resolvedPerPage, $resolvedPerPage)
            ->values();

        $documents = new LengthAwarePaginator(
            $currentItems,
            $groupedDocuments->count(),
            $resolvedPerPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        $batches = DB::table('spes_batch_tbl')->orderBy('spes_batch', 'desc')->get();
        $ongoingBatch = DB::table('spes_batch_tbl')->where('status', 'Ongoing')->first();

        return Inertia::render('Admin/DocumentManagement', [
            'documents' => $documents,
            'batches' => $batches,
            'ongoingBatch' => $ongoingBatch,
            'filters' => [
                'search' => $search,
                'perPage' => $perPage,
                'spes_batch_id' => $spesBatchId,
                'owner_type' => $ownerType,
                'status_filter' => $statusFilter,
            ]
        ]);
    }

    public function bulkVerify(Request $request)
    {
        $request->validate([
            'spes_document_ids' => 'required|array|min:1',
            'spes_document_ids.*' => 'integer|exists:spes_document_tbl,spes_document_id',
        ]);

        $adminId = (int) (auth()->user()->user_id ?? auth()->id());
        $verifiedAt = now();
        $ids = collect($request->input('spes_document_ids'))->map(fn ($v) => (int) $v)->unique()->values()->all();

        $docs = DB::table('spes_document_tbl')
            ->whereIn('spes_document_id', $ids)
            ->select(['spes_document_id', 'document_type', 'spes_id', 'applicant_id', 'spes_batch_id', 'results'])
            ->get();

        DB::transaction(function () use ($docs, $adminId, $verifiedAt) {
            foreach ($docs as $doc) {
                DB::table('spes_document_tbl')
                    ->where('spes_document_id', $doc->spes_document_id)
                    ->update([
                        'results' => 'High Confidence',
                        'verified_at' => $verifiedAt,
                        'verified_by_id' => $adminId,
                        'updated_at' => now(),
                    ]);

                $userId = $this->resolveOwnerUserId($doc->spes_id ? (int) $doc->spes_id : null, $doc->applicant_id ? (int) $doc->applicant_id : null);

                if (($doc->document_type ?? '') === 'letter_of_verification') {
                    $ownerQuery = DB::table('spes_document_tbl')
                        ->where('spes_batch_id', $doc->spes_batch_id)
                        ->whereIn('document_type', ['1st_sem_regform', '2nd_sem_regform', '1st_sem_cog'])
                        ->where('status', '!=', 'Archived')
                        ->where('results', '!=', 'Rejected');

                    if (!is_null($doc->spes_id)) {
                        $ownerQuery->where('spes_id', $doc->spes_id)->whereNull('applicant_id');
                    } else {
                        $ownerQuery->where('applicant_id', $doc->applicant_id)->whereNull('spes_id');
                    }

                    $ownerQuery->update([
                        'results' => 'High Confidence',
                        'verified_at' => $verifiedAt,
                        'verified_by_id' => $adminId,
                        'updated_at' => now(),
                    ]);

                    $this->markFolder2Submitted(
                        $doc->spes_id ? (int) $doc->spes_id : null,
                        $doc->applicant_id ? (int) $doc->applicant_id : null,
                        $this->folder2FieldsForDocType('letter_of_verification')
                    );

                    if ($userId) {
                        $this->notifyUserId($userId, 'Documents Verified', 'Your Letter of Verification and related documents have been verified by PESO Bay Laguna.', 'Success');
                    }
                    continue;
                }

                $fields = $this->folder2FieldsForDocType((string) ($doc->document_type ?? ''));
                if (!empty($fields)) {
                    $this->markFolder2Submitted(
                        $doc->spes_id ? (int) $doc->spes_id : null,
                        $doc->applicant_id ? (int) $doc->applicant_id : null,
                        $fields
                    );
                }

                if ($userId) {
                    $this->notifyUserId($userId, 'Document Verified', 'Your ' . $this->docLabel((string) $doc->document_type) . ' has been verified by PESO Bay Laguna.', 'Success');
                }
            }
        });

        return response()->json([
            'success' => true,
            'data' => [
                'verified_count' => $docs->count(),
            ],
        ], 200);
    }

    private function folder2FieldsForDocType(string $docType): array
    {
        if ($docType === 'letter_of_verification') {
            return [
                'letter_of_verification',
                '1st_sem_regform',
                '2nd_sem_regform',
                '1st_sem_cog',
                '1st_quarter_coe',
                '1st_quarter_cog',
            ];
        }

        if (in_array($docType, ['1st_sem_regform', '1st_quarter_coe'], true)) {
            return ['1st_sem_regform', '1st_quarter_coe'];
        }

        if (in_array($docType, ['1st_sem_cog', '1st_quarter_cog'], true)) {
            return ['1st_sem_cog', '1st_quarter_cog'];
        }

        if ($docType === '2nd_sem_regform') {
            return ['2nd_sem_regform'];
        }

        return [];
    }

    private function markFolder2Submitted(?int $spesId, ?int $applicantId, array $fields): void
    {
        if (empty($fields)) return;

        $payload = [];
        foreach ($fields as $f) {
            $payload[$f] = 'Submitted';
        }
        $payload['updated_at'] = now();

        if (!is_null($applicantId)) {
            $req = DB::table('spes_requirement_tbl')
                ->where('applicant_id', $applicantId)
                ->select(['folder2_id'])
                ->first();

            if ($req && isset($req->folder2_id) && !is_null($req->folder2_id)) {
                DB::table('folder2_tbl')
                    ->where('folder2_id', $req->folder2_id)
                    ->update($payload);
            }
        }

        if (!is_null($spesId)) {
            $req = DB::table('renewal_requirement_tbl')
                ->where('spes_id', $spesId)
                ->select(['renewal_folder2_id'])
                ->first();

            if ($req && isset($req->renewal_folder2_id) && !is_null($req->renewal_folder2_id)) {
                DB::table('renewal_folder2_tbl')
                    ->where('renewal_folder2_id', $req->renewal_folder2_id)
                    ->update($payload);
            }
        }
    }

    public function bulkReject(Request $request)
    {
        $request->validate([
            'spes_document_ids' => 'required|array|min:1',
            'spes_document_ids.*' => 'integer|exists:spes_document_tbl,spes_document_id',
            'reason' => 'required|string|min:2|max:1000',
        ]);

        $adminId = (int) (auth()->user()->user_id ?? auth()->id());
        $reason = trim((string) $request->input('reason'));
        $ids = collect($request->input('spes_document_ids'))->map(fn ($v) => (int) $v)->unique()->values()->all();

        $docs = DB::table('spes_document_tbl')
            ->whereIn('spes_document_id', $ids)
            ->select(['spes_document_id', 'document_type', 'spes_id', 'applicant_id', 'captured_document', 'processed_document'])
            ->get();

        DB::transaction(function () use ($docs, $adminId, $reason) {
            foreach ($docs as $doc) {
                DB::table('spes_document_tbl')
                    ->where('spes_document_id', $doc->spes_document_id)
                    ->update([
                        'results' => 'Rejected',
                        'status' => 'Need Manual Review',
                        'reason' => $reason,
                        'verified_at' => null,
                        'verified_by_id' => null,
                        'updated_at' => now(),
                    ]);

                $userId = $this->resolveOwnerUserId($doc->spes_id ? (int) $doc->spes_id : null, $doc->applicant_id ? (int) $doc->applicant_id : null);
                if (!$userId) continue;

                $conversationId = $this->getOrCreateDirectConversation($adminId, $userId);
                if ($conversationId) {
                    $img = null;
                    if (isset($doc->captured_document) && trim((string) $doc->captured_document) !== '') {
                        $img = (string) $doc->captured_document;
                    } elseif (isset($doc->processed_document) && trim((string) $doc->processed_document) !== '') {
                        $img = (string) $doc->processed_document;
                    }
                    $this->sendDirectMessage($conversationId, $adminId, $this->buildRejectionMessage($doc->document_type ?? null, $reason), $img);
                }

                if (($doc->document_type ?? '') === 'letter_of_verification') {
                    $this->notifyUserId($userId, 'Letter of Verification Rejected', 'Your Letter of Verification was rejected. Please comply and re-upload a clearer copy in GoScan.', 'Warning');
                } else {
                    $this->notifyUserId($userId, 'Document Rejected', 'One of your submitted documents was rejected. Please comply and re-upload a clearer copy in GoScan.', 'Warning');
                }
            }
        });

        return response()->json([
            'success' => true,
            'data' => [
                'rejected_count' => $docs->count(),
            ],
        ], 200);
    }

    private function getOrCreateDirectConversation(int $adminUserId, int $otherUserId): ?int
    {
        $existing = DB::table('chat_conversation_tbl as c')
            ->join('chat_participant_tbl as p1', function ($join) use ($adminUserId) {
                $join->on('c.conversation_id', '=', 'p1.conversation_id')
                    ->where('p1.user_id', '=', $adminUserId);
            })
            ->join('chat_participant_tbl as p2', function ($join) use ($otherUserId) {
                $join->on('c.conversation_id', '=', 'p2.conversation_id')
                    ->where('p2.user_id', '=', $otherUserId);
            })
            ->where('c.type', 'direct')
            ->select('c.conversation_id')
            ->first();

        if ($existing) return (int) $existing->conversation_id;

        $conversationId = (int) DB::table('chat_conversation_tbl')->insertGetId([
            'type' => 'direct',
            'title' => null,
            'created_by_user_id' => $adminUserId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chat_participant_tbl')->insert([
            [
                'conversation_id' => $conversationId,
                'user_id' => $adminUserId,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'conversation_id' => $conversationId,
                'user_id' => $otherUserId,
                'last_read_message_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return $conversationId;
    }

    private function sendDirectMessage(int $conversationId, int $senderUserId, string $body, ?string $imagePath = null): void
    {
        if (trim($body) === '') return;

        $row = [
            'conversation_id' => $conversationId,
            'sender_user_id' => $senderUserId,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($imagePath && Schema::hasColumn('chat_message_tbl', 'image_path')) {
            $row['image_path'] = $imagePath;
        }
        if (Schema::hasColumn('chat_message_tbl', 'type')) {
            $row['type'] = 'text';
        }

        DB::table('chat_message_tbl')->insert($row);

        DB::table('chat_conversation_tbl')->where('conversation_id', $conversationId)->update([
            'updated_at' => now(),
        ]);
    }

    private function buildRejectionMessage(?string $documentType, string $reason): string
    {
        $docLabel = $this->docLabel((string) ($documentType ?? 'document'));
        return 'Your ' . $docLabel . ' was rejected.' . "\n"
            . 'Reason: ' . $reason . "\n"
            . 'Please comply and re-upload a clearer copy in GoScan.';
    }

    public function sendLetterOfVerificationAlerts(Request $request)
    {
        $spesBatchId = $request->input('spes_batch_id');
        if (!$spesBatchId) {
            $ongoingBatch = DB::table('spes_batch_tbl')->where('status', 'Ongoing')->first();
            $spesBatchId = $ongoingBatch ? $ongoingBatch->spes_batch_id : null;
        }

        if (!$spesBatchId) {
            return response()->json(['success' => false, 'message' => 'No batch found'], 422);
        }

        $batchId = (int) $spesBatchId;

        $spesOwners = DB::table('spes_tbl')
            ->where('spes_batch_id', $batchId)
            ->where('status', '!=', 'Archived')
            ->select(['spes_id'])
            ->get();

        $appOwners = DB::table('spes_new_applicant_tbl')
            ->where('spes_batch_id', $batchId)
            ->where('status', '!=', 'Archived')
            ->select(['applicant_id'])
            ->get();

        $alerted = 0;

        foreach ($spesOwners as $o) {
            $spesId = (int) $o->spes_id;
            $hasLov = DB::table('spes_document_tbl')
                ->where('spes_batch_id', $batchId)
                ->where('document_type', 'letter_of_verification')
                ->where('status', '!=', 'Archived')
                ->where('spes_id', $spesId)->whereNull('applicant_id')
                ->whereNotNull('captured_document')
                ->where('captured_document', '!=', '')
                ->exists();
            if ($hasLov) continue;
            $userId = $this->resolveOwnerUserId($spesId, null);
            if ($userId) {
                $this->notifyUserId($userId, 'Reminder', 'Please submit your Letter of Verification in GoScan as soon as possible.', 'Warning');
                $alerted++;
            }
        }

        foreach ($appOwners as $o) {
            $applicantId = (int) $o->applicant_id;
            $hasLov = DB::table('spes_document_tbl')
                ->where('spes_batch_id', $batchId)
                ->where('document_type', 'letter_of_verification')
                ->where('status', '!=', 'Archived')
                ->where('applicant_id', $applicantId)->whereNull('spes_id')
                ->whereNotNull('captured_document')
                ->where('captured_document', '!=', '')
                ->exists();
            if ($hasLov) continue;
            $userId = $this->resolveOwnerUserId(null, $applicantId);
            if ($userId) {
                $this->notifyUserId($userId, 'Reminder', 'Please submit your Letter of Verification in GoScan as soon as possible.', 'Warning');
                $alerted++;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'alerted_count' => $alerted,
            ],
        ], 200);
    }
}
