<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class AccountManagementController extends Controller
{
    public function index(Request $request)
    {
        // Input validation
        $perPage = $request->input('perPage', 10);
        $status = $request->input('status', 'Active');
        $role = $request->input('role', 'All');
        $search = $request->input('search', '');
        $sort = $request->input('sort', 'lastname_asc');

        // Entries
        $perPage = $perPage === 'All' ? 999999 : (int) $perPage;

        // Fetch Data - Exclude Admin users by default
        $query = DB::table('users')
            ->leftJoin('spes_tbl', 'spes_tbl.user_id', '=', 'users.user_id')
            ->leftJoin('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->leftJoin('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->leftJoin('spes_batch_tbl', 'spes_tbl.spes_batch_id', '=', 'spes_batch_tbl.spes_batch_id')
            ->where('users.role', '!=', 'Admin') // Exclude Admin users
            ->select([
                'users.user_id as account_id',
                'users.user_id',
                'users.firstname',
                'users.lastname',
                'users.email',
                'users.role',
                'users.status',
                'users.created_at',
                'users.email_verified_at',
                'spes_tbl.spes_id_no as spes_id',
                'spes_batch_tbl.spes_batch',
                'personal_info_tbl.firstname as personal_firstname',
                'personal_info_tbl.middle as personal_middle',
                'personal_info_tbl.lastname as personal_lastname',
                'personal_info_tbl.sex',
                'personal_info_tbl.age',
            ]);

        // Sort
        $this->applySorting($query, $sort);

        // Status Filter
        if (in_array($status, ['Active', 'Archived'])) {
            $query->where('users.status', $status);
        }

        // Role Filter
        if (in_array($role, ['SPES', 'Applicant'])) {
            $query->where('users.role', $role);
        }

        // Search Filter
        if (!empty($search)) {
            $this->applySearchFilter($query, $search);
        }

        // Pagination
        $accounts = $query->paginate($perPage);

        // Transform to the expected shape
        $payload = [
            'data' => $accounts->map(function ($account) {
                // Use personal info if available, otherwise fall back to user table
                $firstname = $account->personal_firstname ?? $account->firstname;
                $lastname = $account->personal_lastname ?? $account->lastname;

                return [
                    'account_id' => $account->account_id,
                    'user_id' => $account->user_id,
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'middle' => $account->personal_middle ?? '',
                    'email' => $account->email,
                    'role' => $account->role,
                    'status' => $account->status,
                    'email_verified_at' => $account->email_verified_at,
                    'created_at' => $account->created_at,
                    'spes_id' => $account->spes_id ?? 'N/A',
                    'spes_batch' => $account->spes_batch ?? 'N/A',
                    'sex' => $account->sex ?? 'N/A',
                    'age' => $account->age ?? 'N/A',
                ];
            }),
            'current_page' => $accounts->currentPage(),
            'per_page' => $accounts->perPage(),
            'from' => $accounts->firstItem(),
            'to' => $accounts->lastItem(),
            'last_page' => $accounts->lastPage(),
            'next_page_url' => $accounts->nextPageUrl(),
            'prev_page_url' => $accounts->previousPageUrl(),
            'total' => $accounts->total(),
        ];

        return Inertia::render('Admin/AccountManagement', [
            'accounts' => $payload,
            'perPage' => (string) $perPage,
            'status' => $status,
            'role' => $role,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case '':
                $query->latest('users.created_at');
                break;
            case 'recent':
                $query->latest('users.created_at');
                break;
            case 'oldest':
                $query->oldest('users.created_at');
                break;
            case 'lastname_asc':
                $query->orderBy('users.lastname', 'asc');
                break;
            case 'lastname_desc':
                $query->orderBy('users.lastname', 'desc');
                break;
            case 'email_asc':
                $query->orderBy('users.email', 'asc');
                break;
            case 'email_desc':
                $query->orderBy('users.email', 'desc');
                break;
        }
    }

    protected function applySearchFilter($query, $search)
    {
        $query->where(function ($q) use ($search) {
            $q->where('users.firstname', 'like', '%' . $search . '%')
                ->orWhere('users.lastname', 'like', '%' . $search . '%')
                ->orWhere('users.email', 'like', '%' . $search . '%')
                ->orWhere('users.status', 'like', '%' . $search . '%')
                ->orWhere('users.role', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.firstname', 'like', '%' . $search . '%')
                ->orWhere('personal_info_tbl.lastname', 'like', '%' . $search . '%')
                ->orWhere('spes_tbl.spes_id_no', 'like', '%' . $search . '%')
                ->orWhere('spes_batch_tbl.spes_batch', 'like', '%' . $search . '%');
        });
    }

    // Single account archive/unarchive methods
    public function archive($id)
    {
        try {
            DB::transaction(function () use ($id) {
                // Archive user account
                DB::table('users')->where('user_id', $id)->update(['status' => 'Archived']);

                // Check if SPES record exists and archive it
                $spesRecord = DB::table('spes_tbl')->where('user_id', $id)->first();
                if ($spesRecord) {
                    // Archive SPES record
                    DB::table('spes_tbl')->where('user_id', $id)->update(['status' => 'Archived']);

                    // Archive related availment records
                    $spesIds = DB::table('spes_tbl')->where('user_id', $id)->pluck('spes_id');
                    if ($spesIds->isNotEmpty()) {
                        DB::table('spes_availment_tbl')->whereIn('spes_id', $spesIds)->update(['status' => 'Archived']);
                    }
                }
            });

            return redirect()->back()->with('success', 'Account archived successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to archive account: ' . $e->getMessage());
        }
    }

    public function unarchive($id)
    {
        try {
            DB::transaction(function () use ($id) {
                // Restore user account
                DB::table('users')->where('user_id', $id)->update(['status' => 'Active']);

                // Get the SPES record
                $spes = DB::table('spes_tbl')->where('user_id', $id)->first();

                if ($spes) {
                    // Restore SPES record - set to appropriate status based on availment
                    DB::table('spes_tbl')->where('user_id', $id)->update(['status' => 'Ongoing']);

                    // Restore related availment records
                    DB::table('spes_availment_tbl')
                        ->where('spes_id', $spes->spes_id)
                        ->update(['status' => 'Ongoing']);
                }
            });

            return redirect()->back()->with('success', 'Account restored successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to restore account: ' . $e->getMessage());
        }
    }

    public function bulkArchive(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer'
        ]);

        $ids = $request->input('ids');

        try {
            $updatedCount = DB::table('users')->whereIn('user_id', $ids)->update(['status' => 'Archived']);

            // Also archive SPES records if they exist
            DB::table('spes_tbl')->whereIn('user_id', $ids)->update(['status' => 'Archived']);

            // Archive related availment records
            $spesIds = DB::table('spes_tbl')->whereIn('user_id', $ids)->pluck('spes_id');
            if ($spesIds->isNotEmpty()) {
                DB::table('spes_availment_tbl')->whereIn('spes_id', $spesIds)->update(['status' => 'Archived']);
            }

            return redirect()->back()->with('success', $updatedCount . ' account(s) archived successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to archive accounts: ' . $e->getMessage());
        }
    }

    public function bulkUnarchive(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:users,user_id'
        ]);

        $ids = $request->input('ids');

        try {
            DB::transaction(function () use ($ids) {
                // Restore user accounts
                DB::table('users')->whereIn('user_id', $ids)->update(['status' => 'Active']);

                // Restore SPES records if they exist
                DB::table('spes_tbl')->whereIn('user_id', $ids)->update(['status' => 'Ongoing']);

                // Restore related availment records
                $spesIds = DB::table('spes_tbl')->whereIn('user_id', $ids)->pluck('spes_id');
                if ($spesIds->isNotEmpty()) {
                    DB::table('spes_availment_tbl')->whereIn('spes_id', $spesIds)->update(['status' => 'Ongoing']);
                }
            });

            return redirect()->back()->with('success', count($ids) . ' account(s) restored successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to restore accounts: ' . $e->getMessage());
        }
    }

    public function getAllIds()
    {
        $ids = DB::table('users')
            ->where('role', '!=', 'Admin')
            ->pluck('user_id')
            ->toArray();

        return response()->json(['ids' => $ids]);
    }

}
