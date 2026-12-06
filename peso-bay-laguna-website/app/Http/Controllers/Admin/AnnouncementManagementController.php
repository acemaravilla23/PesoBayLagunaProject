<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\General\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class AnnouncementManagementController extends Controller
{
    public function index(Request $request)
    {
        // Auto-unpublish announcements that have passed their expiry date
        $this->autoUnpublishExpiredAnnouncements();

        $query = Announcement::query();

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // Default to published announcements
            $query->where('status', 'Published');
        }

        // District filter
        if ($request->filled('district')) {
            if ($request->district !== 'All') {
                $query->where('district', $request->district);
            }
        }

        // Sort
        $sort = $request->get('sort', 'publish_date_desc');
        switch ($sort) {
            case 'title_asc':
                $query->orderBy('title', 'asc');
                break;
            case 'title_desc':
                $query->orderBy('title', 'desc');
                break;
            case 'publish_date_asc':
                $query->orderBy('publish_date', 'asc');
                break;
            case 'publish_date_desc':
                $query->orderBy('publish_date', 'desc');
                break;
            case 'priority_asc':
                $query->orderBy('priority', 'asc');
                break;
            case 'priority_desc':
                $query->orderBy('priority', 'desc');
                break;
            case 'created_at_asc':
                $query->orderBy('created_at', 'asc');
                break;
            case 'created_at_desc':
                $query->orderBy('created_at', 'desc');
                break;
            default:
                $query->orderBy('publish_date', 'desc');
                break;
        }

        $perPage = $request->get('perPage', 10);
        $perPage = $perPage === 'All' ? 999999 : (int) $perPage;

        $announcements = $query->paginate($perPage);

        return Inertia::render('Admin/AnnouncementManagement', [
            'announcements' => $announcements,
            'filters' => $request->only(['search', 'status', 'district', 'sort', 'perPage']),
            'perPage' => $request->get('perPage', '10'),
            'status' => $request->get('status', 'Published'),
            'district' => $request->get('district', 'All'),
            'search' => $request->get('search', ''),
            'sort' => $sort,
        ]);
    }

    private function autoUnpublishExpiredAnnouncements()
    {
        $today = now();

        // Auto-archive announcements that have passed their expiry date
        Announcement::where('status', 'Published')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->update([
                'status' => 'Archived',
                'is_published' => false
            ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'announcement_type' => 'required|in:General,Urgent,Event,Application,Orientation,Deployment,Payroll',
            'target_audience' => 'required|in:All,Applicants,SPES,Staff',
            'spes_batch_id' => 'nullable|exists:spes_batch_tbl,spes_batch_id',
            'district' => 'required|in:All,Local,Provincial',
            'priority' => 'required|in:Low,Normal,High,Critical',
            'publish_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:publish_date',
            'status' => 'required|in:Published,Unpublished,Archived',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['is_published'] = $validated['status'] === 'Published';

        Announcement::create($validated);

        return redirect()->route('announcement_management')
            ->with('success', 'Announcement created successfully.');
    }

    public function show(Announcement $announcement)
    {
        return response()->json($announcement);
    }

    public function edit(Announcement $announcement)
    {
        return response()->json($announcement);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'announcement_type' => 'required|in:General,Urgent,Event,Application,Orientation,Deployment,Payroll',
            'target_audience' => 'required|in:All,Applicants,SPES,Staff',
            'spes_batch_id' => 'nullable|exists:spes_batch_tbl,spes_batch_id',
            'district' => 'required|in:All,Local,Provincial',
            'priority' => 'required|in:Low,Normal,High,Critical',
            'publish_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:publish_date',
            'status' => 'required|in:Published,Unpublished,Archived',
        ]);

        $validated['is_published'] = $validated['status'] === 'Published';
        $announcement->update($validated);

        return redirect()->route('announcement_management')
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('announcement_management')
            ->with('success', 'Announcement deleted successfully.');
    }

    public function toggleStatus(Announcement $announcement)
    {
        $newStatus = $announcement->status === 'Published' ? 'Unpublished' : 'Published';
        $announcement->update([
            'status' => $newStatus,
            'is_published' => $newStatus === 'Published'
        ]);

        return redirect()->route('announcement_management')
            ->with('success', "Announcement " . strtolower($newStatus) . " successfully.");
    }

    public function bulkUpdateStatus(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:announcements_tbl,announcement_id',
            'status' => 'required|in:Published,Unpublished,Archived',
        ]);

        Announcement::whereIn('announcement_id', $validated['ids'])
            ->update([
                'status' => $validated['status'],
                'is_published' => $validated['status'] === 'Published'
            ]);

        return redirect()->route('announcement_management')
            ->with('success', count($validated['ids']) . ' announcement(s) updated successfully.');
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:announcements_tbl,announcement_id',
        ]);

        Announcement::whereIn('announcement_id', $validated['ids'])->delete();

        return redirect()->route('announcement_management')
            ->with('success', count($validated['ids']) . ' announcement(s) deleted successfully.');
    }
}
