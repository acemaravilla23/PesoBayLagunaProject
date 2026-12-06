<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class PayrollManagementController extends Controller
{
    /**
     * Display payroll management dashboard
     */
    public function index(Request $request)
    {
        $perPage = $request->input('perPage', '10');
        $search = $request->input('search', '');
        $status = $request->input('status', 'All');
        $sort = $request->input('sort', 'recent');
        $period = $request->input('period', 'All');

        // Build base query for payroll records
        $query = $this->buildBaseQuery();

        // Apply filters
        $this->applyFilters($query, $search, $status, $period);

        // Apply sorting
        $this->applySorting($query, $sort);

        // Get paginated results
        $payrolls = $query->paginate((int)$perPage);

        // Get payroll periods for filter
        $payrollPeriods = $this->getPayrollPeriods();

        // Get summary statistics
        $summary = $this->getPayrollSummary($status, $period);

        return Inertia::render('Admin/PayrollManagement', [
            'payrolls' => $payrolls,
            'payrollPeriods' => $payrollPeriods,
            'summary' => $summary,
            'perPage' => $perPage,
            'status' => $status,
            'search' => $search,
            'sort' => $sort,
            'period' => $period,
        ]);
    }

    /**
     * Build base query for payroll records
     */
    protected function buildBaseQuery()
    {
        return DB::table('payroll_tbl')
            ->join('payroll_period_tbl', 'payroll_tbl.period_id', '=', 'payroll_period_tbl.period_id')
            ->join('spes_tbl', 'payroll_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->join('spes_info_tbl', 'spes_tbl.spes_info_id', '=', 'spes_info_tbl.spes_info_id')
            ->join('personal_info_tbl', 'spes_info_tbl.personal_id', '=', 'personal_info_tbl.personal_id')
            ->join('deployment_tbl', 'payroll_tbl.deployment_id', '=', 'deployment_tbl.deployment_id')
            ->join('organization_tbl', 'deployment_tbl.org_id', '=', 'organization_tbl.org_id')
            ->select([
                'payroll_tbl.*',
                'payroll_period_tbl.period_name',
                'payroll_period_tbl.start_date as period_start',
                'payroll_period_tbl.end_date as period_end',
                'spes_tbl.spes_id_no',
                'personal_info_tbl.firstname',
                'personal_info_tbl.middle',
                'personal_info_tbl.lastname',
                'personal_info_tbl.suffix',
                'deployment_tbl.position_title',
                'organization_tbl.org_name',
                'organization_tbl.org_type',
            ]);
    }

    /**
     * Apply filters to the query
     */
    protected function applyFilters($query, $search, $status, $period)
    {
        // Search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('personal_info_tbl.firstname', 'like', "%{$search}%")
                  ->orWhere('personal_info_tbl.lastname', 'like', "%{$search}%")
                  ->orWhere('spes_tbl.spes_id_no', 'like', "%{$search}%")
                  ->orWhere('organization_tbl.org_name', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($status !== 'All') {
            $query->where('payroll_tbl.payment_status', $status);
        }

        // Period filter
        if ($period !== 'All') {
            $query->where('payroll_tbl.period_id', $period);
        }
    }

    /**
     * Apply sorting to the query
     */
    protected function applySorting($query, $sort)
    {
        switch ($sort) {
            case 'recent':
                $query->orderBy('payroll_tbl.created_at', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('personal_info_tbl.lastname', 'asc')
                      ->orderBy('personal_info_tbl.firstname', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('personal_info_tbl.lastname', 'desc')
                      ->orderBy('personal_info_tbl.firstname', 'desc');
                break;
            case 'amount_asc':
                $query->orderBy('payroll_tbl.net_pay', 'asc');
                break;
            case 'amount_desc':
                $query->orderBy('payroll_tbl.net_pay', 'desc');
                break;
            default:
                $query->orderBy('payroll_tbl.created_at', 'desc');
                break;
        }
    }

    /**
     * Get payroll periods for filter dropdown
     */
    protected function getPayrollPeriods()
    {
        return DB::table('payroll_period_tbl')
            ->select(['period_id', 'period_name', 'start_date', 'end_date', 'status'])
            ->orderBy('start_date', 'desc')
            ->get();
    }

    /**
     * Get payroll summary statistics
     */
    protected function getPayrollSummary($status, $period)
    {
        $query = DB::table('payroll_tbl');

        if ($status !== 'All') {
            $query->where('payment_status', $status);
        }

        if ($period !== 'All') {
            $query->where('period_id', $period);
        }

        return $query->selectRaw('
            COUNT(*) as total_records,
            SUM(CASE WHEN payment_status = "Pending" THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN payment_status = "Paid" THEN 1 ELSE 0 END) as paid_count,
            SUM(CASE WHEN payment_status = "Failed" THEN 1 ELSE 0 END) as failed_count,
            SUM(gross_pay) as total_gross_pay,
            SUM(net_pay) as total_net_pay,
            SUM(total_deductions) as total_deductions
        ')->first();
    }

    /**
     * Create payroll period
     */
    public function createPeriod(Request $request)
    {
        $validated = $request->validate([
            'spes_batch_id' => 'required|exists:spes_batch_tbl,spes_batch_id',
            'period_name' => 'required|string|max:100',
            'period_type' => 'required|in:Weekly,Bi-Weekly,Monthly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'cutoff_date' => 'required|date',
            'release_date' => 'nullable|date|after:cutoff_date',
        ]);

        $period = DB::table('payroll_period_tbl')->insertGetId(array_merge($validated, [
            'status' => 'Draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['success' => true, 'period_id' => $period]);
    }

    /**
     * Generate payroll for a period
     */
    public function generatePayroll(Request $request)
    {
        $validated = $request->validate([
            'period_id' => 'required|exists:payroll_period_tbl,period_id',
            'daily_wage' => 'required|numeric|min:0',
        ]);

        $periodId = $validated['period_id'];
        $dailyWage = $validated['daily_wage'];

        // Get period details
        $period = DB::table('payroll_period_tbl')->where('period_id', $periodId)->first();

        if (!$period) {
            return response()->json(['error' => 'Payroll period not found'], 404);
        }

        // Get deployed SPES for this period
        $deployedSpes = $this->getDeployedSpesForPeriod($period);

        $generatedCount = 0;

        foreach ($deployedSpes as $spes) {
            // Calculate attendance data
            $attendanceData = $this->calculateAttendanceForPeriod($spes->spes_id, $period);

            // Calculate payroll based on 60/40 split
            $payrollData = $this->calculatePayroll($attendanceData, $dailyWage);

            // Insert or update payroll record
            DB::table('payroll_tbl')->updateOrInsert(
                [
                    'period_id' => $periodId,
                    'spes_id' => $spes->spes_id,
                    'deployment_id' => $spes->deployment_id,
                ],
                array_merge($payrollData, [
                    'updated_at' => now(),
                ])
            );

            $generatedCount++;
        }

        // Update period status
        DB::table('payroll_period_tbl')
            ->where('period_id', $periodId)
            ->update(['status' => 'Processing', 'updated_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "Generated payroll for {$generatedCount} SPES scholars",
            'generated_count' => $generatedCount,
        ]);
    }

    /**
     * Get deployed SPES for a payroll period
     */
    protected function getDeployedSpesForPeriod($period)
    {
        return DB::table('deployment_tbl')
            ->join('spes_tbl', 'deployment_tbl.spes_id', '=', 'spes_tbl.spes_id')
            ->where('deployment_tbl.status', 'Deployed')
            ->where(function ($query) use ($period) {
                $query->where(function ($q) use ($period) {
                    // Active deployments during the period
                    $q->where('deployment_tbl.start_date', '<=', $period->end_date)
                      ->where(function ($subQ) use ($period) {
                          $subQ->whereNull('deployment_tbl.end_date')
                               ->orWhere('deployment_tbl.end_date', '>=', $period->start_date);
                      });
                });
            })
            ->select([
                'deployment_tbl.deployment_id',
                'deployment_tbl.spes_id',
                'deployment_tbl.start_date',
                'deployment_tbl.end_date',
            ])
            ->get();
    }

    /**
     * Calculate attendance data for a period
     */
    protected function calculateAttendanceForPeriod($spesId, $period)
    {
        $attendance = DB::table('spes_dtr_tbl')
            ->where('spes_id', $spesId)
            ->whereBetween('date_worked', [$period->start_date, $period->end_date])
            ->selectRaw('
                COUNT(*) as total_days,
                SUM(CASE WHEN status = "Present" THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = "Absent" THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = "Late" THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = "Leave" THEN 1 ELSE 0 END) as leave_days,
                SUM(hours_worked) as total_hours_worked,
                SUM(late_minutes) as total_late_minutes,
                SUM(undertime_hours) as total_undertime_hours,
                SUM(undertime_minutes) as total_undertime_minutes
            ')
            ->first();

        return $attendance ?: (object) [
            'total_days' => 0,
            'present_days' => 0,
            'absent_days' => 0,
            'late_days' => 0,
            'leave_days' => 0,
            'total_hours_worked' => 0,
            'total_late_minutes' => 0,
            'total_undertime_hours' => 0,
            'total_undertime_minutes' => 0,
        ];
    }

    /**
     * Calculate payroll based on 60/40 split
     */
    protected function calculatePayroll($attendanceData, $dailyWage)
    {
        // SPES 60/40 split calculation
        $spesPortion = $dailyWage * 0.60; // 60% for SPES
        $governmentPortion = $dailyWage * 0.40; // 40% for government

        // Calculate gross pay based on days worked
        $daysWorked = $attendanceData->present_days;
        $grossPay = $spesPortion * $daysWorked;

        // Calculate deductions
        $lateDeductions = $this->calculateLateDeductions($attendanceData, $spesPortion);
        $undertimeDeductions = $this->calculateUndertimeDeductions($attendanceData, $spesPortion);
        $otherDeductions = 0; // Can be configured later

        $totalDeductions = $lateDeductions + $undertimeDeductions + $otherDeductions;
        $netPay = $grossPay - $totalDeductions;

        return [
            'days_worked' => $daysWorked,
            'hours_worked' => $attendanceData->total_hours_worked,
            'hourly_rate' => $spesPortion / 8, // Assuming 8 hours per day
            'gross_pay' => round($grossPay, 2),
            'late_deductions' => round($lateDeductions, 2),
            'undertime_deductions' => round($undertimeDeductions, 2),
            'other_deductions' => round($otherDeductions, 2),
            'total_deductions' => round($totalDeductions, 2),
            'net_pay' => round($netPay, 2),
            'payment_method' => 'Cash',
            'payment_status' => 'Pending',
            'created_at' => now(),
        ];
    }

    /**
     * Calculate late deductions
     */
    protected function calculateLateDeductions($attendanceData, $dailyRate)
    {
        // Deduct 1 hour worth for every 30 minutes late
        $lateHours = $attendanceData->total_late_minutes / 60;
        $hourlyRate = $dailyRate / 8;

        return $lateHours * $hourlyRate;
    }

    /**
     * Calculate undertime deductions
     */
    protected function calculateUndertimeDeductions($attendanceData, $dailyRate)
    {
        // Deduct for undertime hours
        $undertimeHours = $attendanceData->total_undertime_hours + ($attendanceData->total_undertime_minutes / 60);
        $hourlyRate = $dailyRate / 8;

        return $undertimeHours * $hourlyRate;
    }

    /**
     * Update payroll status
     */
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'payroll_ids' => 'required|array',
            'payroll_ids.*' => 'required|exists:payroll_tbl,payroll_id',
            'status' => 'required|in:Pending,Paid,Failed',
            'payment_date' => 'nullable|date',
        ]);

        DB::table('payroll_tbl')
            ->whereIn('payroll_id', $validated['payroll_ids'])
            ->update([
                'payment_status' => $validated['status'],
                'payment_date' => $validated['payment_date'] ?? null,
                'updated_at' => now(),
            ]);

        return response()->json(['success' => true]);
    }

    /**
     * Get payroll details
     */
    public function show($id)
    {
        $payroll = $this->buildBaseQuery()
            ->where('payroll_tbl.payroll_id', $id)
            ->first();

        if (!$payroll) {
            return response()->json(['error' => 'Payroll record not found'], 404);
        }

        return response()->json($payroll);
    }
}
