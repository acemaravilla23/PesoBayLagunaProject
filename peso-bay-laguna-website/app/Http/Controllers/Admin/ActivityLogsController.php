<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ActivityLogsController extends Controller
{
    public function index(Request $request)
    {
        // Inputs
        $perPage = $request->input('perPage', '10');
        $date = $request->input('date', '');
        $log_type = $request->input('log_type', '');
        $view_as = $request->input('view_as', 'active');
        $user = $request->input('user', '');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'recent');

        // Per Page All
        $perPage = $perPage === 'All' ? '999999' : (int) $perPage;

        // Build query
        $query = DB::table('activity_logs_tbl')
            ->leftJoin('users', 'activity_logs_tbl.user_id', '=', 'users.user_id')
            ->select(
                'activity_logs_tbl.*',
                'users.firstname',
                'users.lastname'
            );

        // Apply view_as filter (active/archived)
        if ($view_as === 'archived') {
            // For archived view, we'll need to implement a soft delete or archive table
            // For now, we'll show logs older than 30 days as "archived"
            $query->where('activity_logs_tbl.created_at', '<', Carbon::now()->subDays(30));
        } else {
            // For active view, show recent logs
            $query->where('activity_logs_tbl.created_at', '>=', Carbon::now()->subDays(30));
        }

        // Apply filters
        if (!empty($date)) {
            $query->whereDate('activity_logs_tbl.created_at', $date);
        }

        if (!empty($log_type)) {
            $query->where('activity_logs_tbl.log_type', $log_type);
        }


        if (!empty($user)) {
            $query->where(function ($q) use ($user) {
                $q->where('users.firstname', 'like', '%' . $user . '%')
                  ->orWhere('users.lastname', 'like', '%' . $user . '%')
                  ->orWhereRaw("CONCAT(users.firstname, ' ', users.lastname) LIKE ?", ['%' . $user . '%']);
            });
        }

        if (!empty($search)) {
            $query->where('activity_logs_tbl.description', 'like', '%' . $search . '%');
        }

        // Apply sorting
        $this->applySorting($query, $sort);

        // Pagination
        $activityLogs = $query->paginate($perPage);

        // Map logs to add user_name
        $activityLogs->getCollection()->transform(function ($log) {
            $log->user_name = $log->firstname && $log->lastname
                ? $log->firstname . ' ' . $log->lastname
                : null;
            return $log;
        });

        // Transform to the expected shape (same as AccountManagement)
        $payload = [
            'data' => $activityLogs->map(function ($log) {
                return [
                    'log_id' => $log->log_id,
                    'user_id' => $log->user_id,
                    'log_type' => $log->log_type,
                    'action' => $log->action,
                    'description' => $log->description,
                    'table_name' => $log->table_name,
                    'ip_address' => $log->ip_address,
                    'user_name' => $log->user_name,
                    'created_at' => $log->created_at,
                    'updated_at' => $log->updated_at,
                ];
            }),
            'current_page' => $activityLogs->currentPage(),
            'per_page' => $activityLogs->perPage(),
            'from' => $activityLogs->firstItem(),
            'to' => $activityLogs->lastItem(),
            'last_page' => $activityLogs->lastPage(),
            'next_page_url' => $activityLogs->nextPageUrl(),
            'prev_page_url' => $activityLogs->previousPageUrl(),
            'total' => $activityLogs->total(),
        ];

        return Inertia::render('Admin/ActivityLogs', [
            'activityLogs' => $payload,
            'perPage' => (string) $perPage,
            'date' => $date,
            'log_type' => $log_type,
            'view_as' => $view_as,
            'user' => $user,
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
                $query->orderBy('activity_logs_tbl.created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('activity_logs_tbl.created_at', 'asc');
                break;
            case 'user_asc':
                $query->orderBy('users.firstname', 'asc')
                      ->orderBy('users.lastname', 'asc');
                break;
            case 'user_desc':
                $query->orderBy('users.firstname', 'desc')
                      ->orderBy('users.lastname', 'desc');
                break;
            case 'type_asc':
                $query->orderBy('activity_logs_tbl.log_type', 'asc');
                break;
            case 'type_desc':
                $query->orderBy('activity_logs_tbl.log_type', 'desc');
                break;
            default:
                $query->orderBy('activity_logs_tbl.created_at', 'desc');
                break;
        }
    }

    public function archive(Request $request)
    {
        try {
            // Archive logs older than 90 days
            $cutoffDate = Carbon::now()->subDays(90);

            $archivedCount = DB::table('activity_logs_tbl')
                ->where('created_at', '<', $cutoffDate)
                ->delete();

            return response()->json([
                'success' => true,
                'message' => "Successfully archived {$archivedCount} activity logs older than 90 days.",
                'archived_count' => $archivedCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to archive activity logs: ' . $e->getMessage()
            ], 500);
        }
    }

    public function bulkArchive(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:activity_logs_tbl,log_id'
        ]);

        $ids = $request->input('ids');

        try {
            $archivedCount = DB::table('activity_logs_tbl')
                ->whereIn('log_id', $ids)
                ->delete();

            return redirect()->back()->with('success', $archivedCount . ' activity logs archived successfully');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to archive activity logs: ' . $e->getMessage());
        }
    }
}
