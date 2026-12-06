<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LoginActivityController extends Controller
{
    /**
     * Display a listing of login activities with filters and pagination
     */
    public function index(Request $request)
    {
        // Inputs
        $perPage = $request->input('perPage', '10');
        $status = $request->input('status', 'All');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'login_time_desc');
        $dateFrom = $request->input('dateFrom', '');
        $dateTo = $request->input('dateTo', '');

        // Per Page All
        $perPage = $perPage === 'All' ? '999999' : (int) $perPage;

        // Build query
        $query = DB::table('login_activity_tbl')
            ->leftJoin('users', 'login_activity_tbl.user_id', '=', 'users.user_id')
            ->select([
                'login_activity_tbl.login_id',
                'login_activity_tbl.user_id',
                'login_activity_tbl.login_status',
                'login_activity_tbl.username_attempted',
                'login_activity_tbl.failure_reason',
                'login_activity_tbl.ip_address',
                'login_activity_tbl.user_agent',
                'login_activity_tbl.device_type',
                'login_activity_tbl.browser',
                'login_activity_tbl.os_platform',
                'login_activity_tbl.login_time',
                'login_activity_tbl.logout_time',
                'users.firstname',
                'users.lastname',
                'users.role',
            ]);

        // Status Filter
        if (in_array($status, ['Success', 'Failed', 'Blocked'])) {
            $query->where('login_activity_tbl.login_status', $status);
        }

        // Date Range Filter
        if (!empty($dateFrom)) {
            $query->whereDate('login_activity_tbl.login_time', '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $query->whereDate('login_activity_tbl.login_time', '<=', $dateTo);
        }

        // Search Term
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('login_activity_tbl.username_attempted', 'like', '%' . $search . '%')
                  ->orWhere('login_activity_tbl.ip_address', 'like', '%' . $search . '%')
                  ->orWhere('login_activity_tbl.failure_reason', 'like', '%' . $search . '%')
                  ->orWhere('login_activity_tbl.device_type', 'like', '%' . $search . '%')
                  ->orWhere('login_activity_tbl.browser', 'like', '%' . $search . '%')
                  ->orWhere('login_activity_tbl.os_platform', 'like', '%' . $search . '%')
                  ->orWhere('users.firstname', 'like', '%' . $search . '%')
                  ->orWhere('users.lastname', 'like', '%' . $search . '%');
            });
        }

        // Sort
        $this->applySorting($query, $sort);

        // Pagination
        $loginActivities = $query->paginate($perPage);

        // Get statistics
        $statistics = $this->getStatistics();

        return Inertia::render('Admin/LoginActivity', [
            'loginActivities' => $loginActivities,
            'statistics' => $statistics,
            'perPage' => (string) $perPage,
            'status' => $status,
            'search' => $search,
            'sort' => $sort,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    /**
     * Apply sorting to the query based on sort parameter
     */
    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case 'login_time_asc':
                $query->orderBy('login_activity_tbl.login_time', 'asc');
                break;
            case 'login_time_desc':
                $query->orderBy('login_activity_tbl.login_time', 'desc');
                break;
            case 'username_asc':
                $query->orderBy('login_activity_tbl.username_attempted', 'asc');
                break;
            case 'username_desc':
                $query->orderBy('login_activity_tbl.username_attempted', 'desc');
                break;
            case 'ip_asc':
                $query->orderBy('login_activity_tbl.ip_address', 'asc');
                break;
            case 'ip_desc':
                $query->orderBy('login_activity_tbl.ip_address', 'desc');
                break;
            case 'status_asc':
                $query->orderBy('login_activity_tbl.login_status', 'asc');
                break;
            case 'status_desc':
                $query->orderBy('login_activity_tbl.login_status', 'desc');
                break;
            default:
                $query->orderBy('login_activity_tbl.login_time', 'desc');
                break;
        }
    }

    /**
     * Get login activity statistics
     */
    protected function getStatistics()
    {
        $today = now()->toDateString();
        $thisWeek = now()->subDays(7)->toDateString();
        $thisMonth = now()->subDays(30)->toDateString();

        return [
            'total_attempts' => DB::table('login_activity_tbl')->count(),
            'successful_logins' => DB::table('login_activity_tbl')->where('login_status', 'Success')->count(),
            'failed_logins' => DB::table('login_activity_tbl')->where('login_status', 'Failed')->count(),
            'blocked_logins' => DB::table('login_activity_tbl')->where('login_status', 'Blocked')->count(),
            'today_attempts' => DB::table('login_activity_tbl')->whereDate('login_time', $today)->count(),
            'this_week_attempts' => DB::table('login_activity_tbl')->whereDate('login_time', '>=', $thisWeek)->count(),
            'this_month_attempts' => DB::table('login_activity_tbl')->whereDate('login_time', '>=', $thisMonth)->count(),
            'unique_ips' => DB::table('login_activity_tbl')->distinct('ip_address')->count('ip_address'),
            'unique_users' => DB::table('login_activity_tbl')->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
        ];
    }

    /**
     * Get login activity details
     */
    public function show($id)
    {
        $loginActivity = DB::table('login_activity_tbl')
            ->leftJoin('users', 'login_activity_tbl.user_id', '=', 'users.user_id')
            ->where('login_activity_tbl.login_id', $id)
            ->select([
                'login_activity_tbl.*',
                'users.firstname',
                'users.lastname',
                'users.email',
                'users.role',
            ])
            ->first();

        if (!$loginActivity) {
            return response()->json(['error' => 'Login activity not found'], 404);
        }

        return response()->json($loginActivity);
    }

    /**
     * Delete old login activity records (cleanup)
     */
    public function cleanup(Request $request)
    {
        $days = $request->input('days', 90); // Default to 90 days

        $deleted = DB::table('login_activity_tbl')
            ->where('login_time', '<', now()->subDays($days))
            ->delete();

        return redirect()->back()->with('success', "Deleted {$deleted} login activity records older than {$days} days.");
    }
}
