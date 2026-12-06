<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LogbookController extends Controller
{
    public function index(Request $request)
    {
        // Inputs
        $perPage = $request->input('perPage', '10');
        $date = $request->input('date', '');
        $visitor_type = $request->input('visitor_type', '');
        $purpose = $request->input('purpose', '');
        $attended_by = $request->input('attended_by', '');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'recent');

        // Per Page All
        $perPage = $perPage === 'All' ? '999999' : (int) $perPage;

        // Build query
        $query = DB::table('peso_logbook_tbl')
            ->leftJoin('users', 'peso_logbook_tbl.attended_by', '=', 'users.user_id')
            ->select(
                'peso_logbook_tbl.*',
                'users.firstname',
                'users.lastname'
            );

        // Apply filters
        if (!empty($date)) {
            $query->whereDate('peso_logbook_tbl.log_date', $date);
        }

        if (!empty($visitor_type)) {
            $query->where('peso_logbook_tbl.visitor_type', $visitor_type);
        }

        if (!empty($purpose)) {
            $query->where('peso_logbook_tbl.purpose', $purpose);
        }

        if (!empty($attended_by)) {
            $query->where(function ($q) use ($attended_by) {
                $q->where('users.firstname', 'like', '%' . $attended_by . '%')
                  ->orWhere('users.lastname', 'like', '%' . $attended_by . '%')
                  ->orWhereRaw("CONCAT(users.firstname, ' ', users.lastname) LIKE ?", ['%' . $attended_by . '%']);
            });
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('peso_logbook_tbl.visitor_name', 'like', '%' . $search . '%')
                  ->orWhere('peso_logbook_tbl.organization', 'like', '%' . $search . '%')
                  ->orWhere('peso_logbook_tbl.purpose_details', 'like', '%' . $search . '%');
            });
        }

        // Apply sorting
        $this->applySorting($query, $sort);

        // Pagination
        $logbookEntries = $query->paginate($perPage);

        // Map entries to add attended_by_name
        $logbookEntries->getCollection()->transform(function ($entry) {
            $entry->attended_by_name = $entry->firstname && $entry->lastname
                ? $entry->firstname . ' ' . $entry->lastname
                : null;
            return $entry;
        });

        // Transform to the expected shape (same as AccountManagement)
        $payload = [
            'data' => $logbookEntries->map(function ($entry) {
                return [
                    'logbook_id' => $entry->logbook_id,
                    'visitor_name' => $entry->visitor_name,
                    'organization' => $entry->organization,
                    'visitor_type' => $entry->visitor_type,
                    'purpose' => $entry->purpose,
                    'purpose_details' => $entry->purpose_details,
                    'contact_number' => $entry->contact_number,
                    'address' => $entry->address,
                    'log_date' => $entry->log_date,
                    'time_in' => $entry->time_in,
                    'time_out' => $entry->time_out,
                    'attended_by_name' => $entry->attended_by_name,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ];
            }),
            'current_page' => $logbookEntries->currentPage(),
            'per_page' => $logbookEntries->perPage(),
            'from' => $logbookEntries->firstItem(),
            'to' => $logbookEntries->lastItem(),
            'last_page' => $logbookEntries->lastPage(),
            'next_page_url' => $logbookEntries->nextPageUrl(),
            'prev_page_url' => $logbookEntries->previousPageUrl(),
            'total' => $logbookEntries->total(),
        ];

        return Inertia::render('Admin/Logbook', [
            'logbookEntries' => $payload,
            'perPage' => (string) $perPage,
            'date' => $date,
            'visitor_type' => $visitor_type,
            'purpose' => $purpose,
            'attended_by' => $attended_by,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Apply sorting to the query
     */
    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case 'recent':
                $query->orderBy('peso_logbook_tbl.log_date', 'desc')
                      ->orderBy('peso_logbook_tbl.time_in', 'desc');
                break;
            case 'oldest':
                $query->orderBy('peso_logbook_tbl.log_date', 'asc')
                      ->orderBy('peso_logbook_tbl.time_in', 'asc');
                break;
            case 'visitor_asc':
                $query->orderBy('peso_logbook_tbl.visitor_name', 'asc');
                break;
            case 'visitor_desc':
                $query->orderBy('peso_logbook_tbl.visitor_name', 'desc');
                break;
            case 'duration_asc':
                $query->orderBy('peso_logbook_tbl.time_in', 'asc')
                      ->orderBy('peso_logbook_tbl.time_out', 'asc');
                break;
            case 'duration_desc':
                $query->orderBy('peso_logbook_tbl.time_out', 'desc')
                      ->orderBy('peso_logbook_tbl.time_in', 'desc');
                break;
            default:
                $query->orderBy('peso_logbook_tbl.log_date', 'desc')
                      ->orderBy('peso_logbook_tbl.time_in', 'desc');
                break;
        }
    }

    public function archive(Request $request)
    {
        try {
            // Archive logbook entries older than 1 year
            $cutoffDate = Carbon::now()->subYear();

            $archivedCount = DB::table('peso_logbook_tbl')
                ->where('log_date', '<', $cutoffDate)
                ->delete();

            return response()->json([
                'success' => true,
                'message' => "Successfully archived {$archivedCount} logbook entries older than 1 year.",
                'archived_count' => $archivedCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to archive logbook entries: ' . $e->getMessage()
            ], 500);
        }
    }

    public function bulkArchive(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:peso_logbook_tbl,logbook_id'
        ]);

        $ids = $request->input('ids');

        try {
            $archivedCount = DB::table('peso_logbook_tbl')
                ->whereIn('logbook_id', $ids)
                ->delete();

            return redirect()->back()->with('success', $archivedCount . ' logbook entries archived successfully');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to archive logbook entries: ' . $e->getMessage());
        }
    }
}
