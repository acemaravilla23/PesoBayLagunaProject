<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class AttendanceTrackingController extends Controller
{
    /**
     * Display attendance tracking dashboard
     */
    public function index(Request $request)
    {
        // Get current month/year or from request
        $year = $request->input('year', now()->year);
        $month = $request->input('month', now()->month);

        // Get deployed SPES for attendance tracking
        $deployedSpes = $this->getDeployedSpes($year, $month);

        // Get attendance data for the month
        $attendanceData = $this->getAttendanceData($year, $month);

        // Get holidays for the month
        $holidays = $this->getHolidays($year, $month);

        return Inertia::render('Admin/AttendanceTracking', [
            'deployedSpes' => $deployedSpes,
            'attendanceData' => $attendanceData,
            'holidays' => $holidays,
            'currentYear' => $year,
            'currentMonth' => $month,
            'monthName' => Carbon::createFromDate($year, $month)->format('F'),
            'daysInMonth' => Carbon::createFromDate($year, $month)->daysInMonth,
            'firstDayOfMonth' => Carbon::createFromDate($year, $month)->startOfMonth(),
        ]);
    }

    /**
     * Get deployed SPES for attendance tracking
     */
    protected function getDeployedSpes($year, $month)
    {
        return DB::table('deployment_tbl')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->join('organization_tbl', 'deployment_tbl.org_id', '=', 'organization_tbl.org_id')
            ->where('deployment_tbl.status', 'Deployed')
            ->where(function ($query) use ($year, $month) {
                $query->where(function ($q) use ($year, $month) {
                    // Active deployments for this month
                    $q->whereYear('deployment_tbl.start_date', '<=', $year)
                      ->whereMonth('deployment_tbl.start_date', '<=', $month)
                      ->where(function ($subQ) use ($year, $month) {
                          $subQ->whereNull('deployment_tbl.end_date')
                               ->orWhere(function ($endQ) use ($year, $month) {
                                   $endQ->whereYear('deployment_tbl.end_date', '>=', $year)
                                        ->whereMonth('deployment_tbl.end_date', '>=', $month);
                               });
                      });
                });
            })
            ->select([
                'deployment_tbl.deployment_id',
                'deployment_tbl.spes_id',
                'deployment_tbl.position_title',
                'deployment_tbl.start_date',
                'deployment_tbl.end_date',
                'spes_tbl.spes_id_no',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'organization_tbl.org_name',
                'organization_tbl.org_type',
            ])
            ->orderBy('personal_info_tbl.lastname')
            ->get();
    }

    /**
     * Get attendance data for the month
     */
    protected function getAttendanceData($year, $month)
    {
        return DB::table('spes_dtr_tbl')
            ->whereYear('date_worked', $year)
            ->whereMonth('date_worked', $month)
            ->get()
            ->groupBy('spes_id')
            ->map(function ($records) {
                return $records->keyBy('day');
            });
    }

    /**
     * Get holidays for the month
     */
    protected function getHolidays($year, $month)
    {
        // For now, return basic weekends and common holidays
        // You can expand this with a holidays table later
        $holidays = [];
        $daysInMonth = Carbon::createFromDate($year, $month)->daysInMonth;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::createFromDate($year, $month, $day);

            // Mark weekends
            if ($date->isWeekend()) {
                $holidays[$day] = $date->isSaturday() ? 'SATURDAY' : 'SUNDAY';
            }

            // Add common Philippine holidays (you can make this dynamic later)
            $monthDay = $month . '-' . $day;
            switch ($monthDay) {
                case '1-1':
                    $holidays[$day] = 'NEW YEAR\'S DAY';
                    break;
                case '6-12':
                    $holidays[$day] = 'INDEPENDENCE DAY';
                    break;
                case '12-25':
                    $holidays[$day] = 'CHRISTMAS DAY';
                    break;
                case '12-30':
                    $holidays[$day] = 'RIZAL DAY';
                    break;
            }
        }

        return $holidays;
    }

    /**
     * Save attendance record
     */
    public function saveAttendance(Request $request)
    {
        $validated = $request->validate([
            'spes_id' => 'required|integer',
            'deployment_id' => 'required|integer',
            'day' => 'required|integer|min:1|max:31',
            'date_worked' => 'required|date',
            'time_in_am' => 'nullable|date_format:H:i',
            'time_out_am' => 'nullable|date_format:H:i',
            'time_in_pm' => 'nullable|date_format:H:i',
            'time_out_pm' => 'nullable|date_format:H:i',
            'status' => 'required|in:Present,Absent,Late,Leave,Holiday',
            'remarks' => 'nullable|string',
        ]);

        // Calculate hours worked and undertime
        $calculations = $this->calculateHoursWorked($validated);
        $validated = array_merge($validated, $calculations);

        // Update or create attendance record
        DB::table('spes_dtr_tbl')->updateOrInsert(
            [
                'spes_id' => $validated['spes_id'],
                'deployment_id' => $validated['deployment_id'],
                'date_worked' => $validated['date_worked'],
                'day' => $validated['day'],
            ],
            array_merge($validated, [
                'updated_at' => now(),
            ])
        );

        return response()->json(['success' => true]);
    }

    /**
     * Calculate hours worked and undertime
     */
    protected function calculateHoursWorked($data)
    {
        $hoursWorked = 0;
        $lateMinutes = 0;
        $undertimeHours = 0;
        $undertimeMinutes = 0;

        // Define official hours (8:00 AM - 12:00 PM, 1:00 PM - 5:00 PM = 8 hours)
        $officialStartAM = '08:00';
        $officialEndAM = '12:00';
        $officialStartPM = '13:00';
        $officialEndPM = '17:00';
        $totalOfficialHours = 8;

        if ($data['status'] === 'Present' && $data['time_in_am'] && $data['time_out_pm']) {
            // Calculate AM hours
            if ($data['time_in_am'] && $data['time_out_am']) {
                $amHours = $this->calculateTimeDifference($data['time_in_am'], $data['time_out_am']);
                $hoursWorked += $amHours;
            }

            // Calculate PM hours
            if ($data['time_in_pm'] && $data['time_out_pm']) {
                $pmHours = $this->calculateTimeDifference($data['time_in_pm'], $data['time_out_pm']);
                $hoursWorked += $pmHours;
            }

            // Calculate late minutes
            if ($data['time_in_am'] && $data['time_in_am'] > $officialStartAM) {
                $lateMinutes = $this->calculateTimeDifference($officialStartAM, $data['time_in_am'], true);
            }

            // Calculate undertime
            $totalHours = $hoursWorked;
            if ($totalHours < $totalOfficialHours) {
                $undertime = $totalOfficialHours - $totalHours;
                $undertimeHours = floor($undertime);
                $undertimeMinutes = ($undertime - $undertimeHours) * 60;
            }
        }

        return [
            'hours_worked' => round($hoursWorked, 2),
            'late_minutes' => $lateMinutes,
            'undertime_hours' => round($undertimeHours, 2),
            'undertime_minutes' => round($undertimeMinutes),
        ];
    }

    /**
     * Calculate time difference in hours or minutes
     */
    protected function calculateTimeDifference($start, $end, $inMinutes = false)
    {
        $startTime = Carbon::createFromFormat('H:i', $start);
        $endTime = Carbon::createFromFormat('H:i', $end);

        $diff = $endTime->diffInMinutes($startTime);

        return $inMinutes ? $diff : $diff / 60;
    }

    /**
     * Bulk update attendance (mark holidays, weekends, etc.)
     */
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'spes_ids' => 'required|array',
            'spes_ids.*' => 'required|integer',
            'deployment_ids' => 'required|array',
            'deployment_ids.*' => 'required|integer',
            'days' => 'required|array',
            'days.*' => 'required|integer|min:1|max:31',
            'date_worked' => 'required|date',
            'status' => 'required|in:Present,Absent,Late,Leave,Holiday',
            'remarks' => 'nullable|string',
        ]);

        foreach ($validated['spes_ids'] as $index => $spesId) {
            $deploymentId = $validated['deployment_ids'][$index];

            foreach ($validated['days'] as $day) {
                DB::table('spes_dtr_tbl')->updateOrInsert(
                    [
                        'spes_id' => $spesId,
                        'deployment_id' => $deploymentId,
                        'date_worked' => $validated['date_worked'],
                        'day' => $day,
                    ],
                    [
                        'status' => $validated['status'],
                        'remarks' => $validated['remarks'],
                        'hours_worked' => 0,
                        'late_minutes' => 0,
                        'undertime_hours' => 0,
                        'undertime_minutes' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Get monthly summary for a SPES
     */
    public function getMonthlySummary(Request $request)
    {
        $validated = $request->validate([
            'spes_id' => 'required|integer',
            'year' => 'required|integer',
            'month' => 'required|integer|min:1|max:12',
        ]);

        $summary = DB::table('spes_dtr_tbl')
            ->where('spes_id', $validated['spes_id'])
            ->whereYear('date_worked', $validated['year'])
            ->whereMonth('date_worked', $validated['month'])
            ->selectRaw('
                COUNT(*) as total_days,
                SUM(CASE WHEN status = "Present" THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = "Absent" THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = "Late" THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = "Leave" THEN 1 ELSE 0 END) as leave_days,
                SUM(CASE WHEN status = "Holiday" THEN 1 ELSE 0 END) as holiday_days,
                SUM(hours_worked) as total_hours_worked,
                SUM(late_minutes) as total_late_minutes,
                SUM(undertime_hours) as total_undertime_hours,
                SUM(undertime_minutes) as total_undertime_minutes
            ')
            ->first();

        return response()->json($summary);
    }
}
