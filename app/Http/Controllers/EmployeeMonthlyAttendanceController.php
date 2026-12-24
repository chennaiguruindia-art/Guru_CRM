<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\EmployeeMonthlyAttendance;
use App\Models\Holiday;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeMonthlyAttendanceController extends Controller
{
    /**
     * Display the monthly attendance summary table or export Excel/CSV report.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $user = $request->user();
        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));

        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth, 'Asia/Kolkata');
        } catch (\Throwable $e) {
            $monthCarbon = now('Asia/Kolkata');
            $selectedMonth = $monthCarbon->format('Y-m');
        }

        // Branch scoping
        $canSeeAll = $user && $user->canSeeAllBranches();
        $branches = $canSeeAll
            ? Branch::where('status', 'active')->orderBy('name')->get()
            : collect();

        if (! $canSeeAll) {
            $selectedBranchId = $user ? $user->branchId() : null;
        } else {
            // Super Admin views monthly attendance strictly branch-wise
            $selectedBranchId = $request->filled('branch_id')
                ? (int) $request->input('branch_id')
                : ($branches->first()?->id);
        }

        // Auto-sync monthly attendance data for selected month & branch
        EmployeeMonthlyAttendance::syncForMonth($selectedMonth, $selectedBranchId);

        // Fetch records from employee_monthly_attendances table
        $query = EmployeeMonthlyAttendance::with(['employee', 'user', 'branchModel', 'branchApprover', 'superAdminApprover'])
            ->where('month', $selectedMonth);

        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%")
                  ->orWhere('branch', 'like', "%{$search}%");
            });
        }

        $records = $query->orderBy('user_name')->get();
        $detailsByEmployee = $this->buildMonthlyDetails($records, $monthCarbon);

        if ($request->input('export') === 'excel') {
            return $this->exportExcel($records, $detailsByEmployee, $monthCarbon, $selectedMonth);
        }

        $canApproveMonth = EmployeeMonthlyAttendance::canApproveMonth($selectedMonth);
        $approvalOpensDate = EmployeeMonthlyAttendance::approvalOpensDateLabel($selectedMonth);
        $isSuperAdmin = $user && $user->hasRole('super-admin');

        return view('hrm.monthly-attendance', compact(
            'records',
            'detailsByEmployee',
            'selectedMonth',
            'selectedBranchId',
            'branches',
            'canSeeAll',
            'monthCarbon',
            'canApproveMonth',
            'approvalOpensDate',
            'isSuperAdmin'
        ));
    }

    /**
     * Compute per-employee daily work hours, monthly work hours, and exact Leave/Absent/Half-Day/Permission dates.
     */
    protected function buildMonthlyDetails($records, Carbon $monthCarbon): array
    {
        $employeeIds = $records->pluck('employee_id')->unique()->filter()->values();
        $startOfMonth = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthCarbon->copy()->endOfMonth()->toDateString();
        $totalDays = $monthCarbon->daysInMonth;
        $today = now('Asia/Kolkata')->startOfDay();

        $allAttendances = Attendance::whereIn('employee_id', $employeeIds)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('employee_id');

        $details = [];
        $holidaysByBranch = [];
        $yearMonth = $monthCarbon->format('Y-m');

        foreach ($records as $row) {
            $branchKey = (string) ($row->branch_id ?? 'global');
            if (! array_key_exists($branchKey, $holidaysByBranch)) {
                $holidaysByBranch[$branchKey] = Holiday::forMonth($yearMonth, $row->branch_id, true);
            }
            $paidHolidays = $holidaysByBranch[$branchKey];

            $empAttendances = ($allAttendances->get($row->employee_id) ?? collect())
                ->keyBy(fn ($a) => Carbon::parse($a->date)->toDateString());

            $monthlyHours = 0.0;
            $leaveCount = 0;
            $halfDayCount = 0;
            $leaveDates = [];
            $absentDates = [];
            $halfDayDates = [];
            $permissionDates = [];
            $days = [];

            for ($day = 1; $day <= $totalDays; $day++) {
                $dayDate = $monthCarbon->copy()->day($day)->startOfDay();
                $dateKey = $dayDate->toDateString();
                $shortDate = $dayDate->format('d M');
                $dayName = $dayDate->format('D');

                if ($dayDate->isSunday()) {
                    $days[$day] = [
                        'date' => $shortDate,
                        'day_name' => $dayName,
                        'is_sunday' => true,
                        'check_in' => '—',
                        'check_out' => '—',
                        'worked_hours' => 0.0,
                        'status' => 'Sunday (Paid)',
                        'has_permission' => false,
                        'is_auto_checkout' => false,
                        'excel_cell' => 'Sunday (Paid)',
                    ];
                    continue;
                }

                if ($holiday = $paidHolidays->get($dateKey)) {
                    $days[$day] = [
                        'date' => $shortDate,
                        'day_name' => $dayName,
                        'is_sunday' => true,
                        'check_in' => '—',
                        'check_out' => '—',
                        'worked_hours' => 0.0,
                        'status' => 'Holiday (Paid)',
                        'has_permission' => false,
                        'is_auto_checkout' => false,
                        'excel_cell' => 'Holiday: ' . $holiday->title . ' (Paid)',
                    ];
                    continue;
                }

                $att = $empAttendances->get($dateKey);
                $dailyHours = 0.0;

                if ($att) {
                    if ($att->worked_hours !== null) {
                        $dailyHours = (float) $att->worked_hours;
                    } elseif ($att->check_in && $att->check_out) {
                        $in = Carbon::parse($dateKey . ' ' . Carbon::parse($att->check_in)->format('H:i:s'), 'Asia/Kolkata');
                        $out = Carbon::parse($dateKey . ' ' . Carbon::parse($att->check_out)->format('H:i:s'), 'Asia/Kolkata');
                        if ($out->lt($in)) {
                            $out->addDay();
                        }
                        $dailyHours = round($in->diffInMinutes($out) / 60, 2);
                    }

                    $monthlyHours += $dailyHours;
                    $hrsFormatted = number_format($dailyHours, 2);

                    if ($att->has_permission) {
                        $permissionDates[] = "{$shortDate} ({$hrsFormatted}h)";
                    }

                    if ($att->status === 'Leave') {
                        $leaveCount++;
                        $leaveDates[] = $shortDate;
                        $excelCell = 'Leave';
                    } elseif ($att->status === 'Holiday') {
                        $excelCell = 'Holiday (Paid)';
                    } elseif ($att->status === 'Absent') {
                        $absentDates[] = $shortDate;
                        $excelCell = $dailyHours > 0 ? "Absent ({$hrsFormatted}h)" : 'Absent';
                    } elseif ($att->status === 'Half-Day') {
                        $halfDayCount++;
                        $halfDayDates[] = "{$shortDate} ({$hrsFormatted}h)";
                        $excelCell = "Half-Day ({$hrsFormatted}h)";
                    } else {
                        $permSuffix = $att->has_permission ? ' + Perm' : '';
                        $excelCell = "Present{$permSuffix} ({$hrsFormatted}h)";
                    }

                    $days[$day] = [
                        'date' => $shortDate,
                        'day_name' => $dayName,
                        'is_sunday' => false,
                        'check_in' => $att->check_in ? Carbon::parse($att->check_in)->format('h:i A') : '—',
                        'check_out' => $att->check_out ? Carbon::parse($att->check_out)->format('h:i A') : '—',
                        'worked_hours' => $dailyHours,
                        'status' => $att->status,
                        'has_permission' => (bool) $att->has_permission,
                        'is_auto_checkout' => (bool) $att->is_auto_checkout,
                        'excel_cell' => $excelCell,
                    ];
                } else {
                    $isPastOrToday = $dayDate->lte($today);
                    if ($isPastOrToday) {
                        $absentDates[] = $shortDate;
                    }
                    $days[$day] = [
                        'date' => $shortDate,
                        'day_name' => $dayName,
                        'is_sunday' => false,
                        'check_in' => '—',
                        'check_out' => '—',
                        'worked_hours' => 0.0,
                        'status' => $isPastOrToday ? 'Absent' : 'Upcoming',
                        'has_permission' => false,
                        'is_auto_checkout' => false,
                        'excel_cell' => $isPastOrToday ? 'Absent' : '-',
                    ];
                }
            }

            $details[$row->employee_id] = [
                'monthly_work_hours' => round($monthlyHours, 2),
                'leave_count' => $leaveCount,
                'half_day_count' => $halfDayCount,
                'leave_dates' => $leaveDates,
                'absent_dates' => $absentDates,
                'half_day_dates' => $halfDayDates,
                'permission_dates' => $permissionDates,
                'days' => $days,
            ];
        }

        return $details;
    }

    /**
     * Stream an Excel-ready UTF-8 CSV report with summary, exact leave/permission dates,
     * monthly work hours, and day-by-day daily work hours.
     */
    protected function exportExcel($records, array $detailsByEmployee, Carbon $monthCarbon, string $selectedMonth): StreamedResponse
    {
        $fileName = "monthly_attendance_{$selectedMonth}.csv";
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $totalDays = $monthCarbon->daysInMonth;

        return response()->stream(function () use ($records, $detailsByEmployee, $monthCarbon, $totalDays) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for proper Excel rendering
            fwrite($handle, "\xEF\xBB\xBF");

            $headerRow = [
                'User ID',
                'Employee Code',
                'Employee Name',
                'Designation',
                'Branch',
                'Month',
                'Total Present (incl. Paid Sundays)',
                'Total Half-Days',
                'Total Leave',
                'Total Absent',
                'Paid Leave Balance',
                'Approved Paid Leave',
                'LOP Days',
                'Final Paid Days',
                'Approval Status',
                'No. of Permissions',
                'Monthly Work Hours (hrs)',
                'Leave Dates',
                'Absent Dates',
                'Half-Day Dates',
                'Permission Dates',
            ];

            for ($day = 1; $day <= $totalDays; $day++) {
                $d = $monthCarbon->copy()->day($day);
                $headerRow[] = $d->format('d M') . ' (' . $d->format('D') . ')';
            }

            fputcsv($handle, $headerRow);

            foreach ($records as $row) {
                $det = $detailsByEmployee[$row->employee_id] ?? null;

                $csvRow = [
                    $row->user_id ?? '-',
                    $row->employee_code,
                    $row->user_name,
                    $row->employee?->designation ?? 'Staff',
                    $row->branch ?: '-',
                    $monthCarbon->format('M Y'),
                    $row->total_present,
                    $det['half_day_count'] ?? 0,
                    $det['leave_count'] ?? 0,
                    $row->total_absent,
                    $row->isApproved() ? ($row->paid_leave_balance_snapshot ?? 0) : ($row->employee?->paid_leave_balance ?? 0),
                    $row->approved_paid_leave_days,
                    $row->lop_days,
                    $row->isApproved() ? $row->paid_days : '-',
                    ucfirst(str_replace('_', ' ', $row->approval_status ?? 'pending')),
                    $row->no_of_permission,
                    number_format((float) ($det['monthly_work_hours'] ?? 0), 2),
                    ! empty($det['leave_dates']) ? implode(', ', $det['leave_dates']) : 'None',
                    ! empty($det['absent_dates']) ? implode(', ', $det['absent_dates']) : 'None',
                    ! empty($det['half_day_dates']) ? implode(', ', $det['half_day_dates']) : 'None',
                    ! empty($det['permission_dates']) ? implode(', ', $det['permission_dates']) : 'None',
                ];

                for ($day = 1; $day <= $totalDays; $day++) {
                    $csvRow[] = $det['days'][$day]['excel_cell'] ?? '-';
                }

                fputcsv($handle, $csvRow);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Step 1 (Branch Admin) or Step 2 Final Approval (Super Admin) for a monthly attendance row.
     * Approval is only unlocked after the month has ended (e.g. Jan 1 for December).
     */
    public function approveRow(Request $request, EmployeeMonthlyAttendance $record): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyRole(['super-admin', 'admin']), 403, 'Unauthorized.');

        $isSuperAdmin = $user->hasRole('super-admin');

        if (! $isSuperAdmin && (int) $record->branch_id !== (int) $user->branchId()) {
            abort(403, 'You can only approve attendance for your own branch.');
        }

        if (! EmployeeMonthlyAttendance::canApproveMonth($record->month)) {
            $opensOn = EmployeeMonthlyAttendance::approvalOpensDateLabel($record->month);
            return back()->with('error', "Monthly attendance approval for {$record->month} is locked until the month ends. Approval opens on {$opensOn}.");
        }

        if ($record->isApproved()) {
            return back()->with('error', "Attendance for {$record->user_name} ({$record->month}) is already approved & locked.");
        }

        $validated = $request->validate([
            'approved_paid_leave_days' => ['required', 'numeric', 'min:0'],
            'approval_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = $record->employee;
        $availableBalance = (float) ($employee?->paid_leave_balance ?? 0);
        $maxAllowed = min((float) $record->total_absent, $availableBalance);
        $requested = (float) $validated['approved_paid_leave_days'];

        if ($requested > $maxAllowed + 0.0001) {
            return back()->with('error', "Approved Paid Leave cannot exceed {$maxAllowed} days (Absent: {$record->total_absent}, Balance: {$availableBalance}).");
        }

        if ($isSuperAdmin) {
            $record->applyFinalApproval($user, $requested, $validated['approval_remarks'] ?? null);

            AuditLogger::log('monthly_attendance_final_approve', 'employee_monthly_attendances', $record->id, null, [
                'employee_id' => $record->employee_id,
                'month' => $record->month,
                'approved_paid_leave_days' => $record->approved_paid_leave_days,
                'lop_days' => $record->lop_days,
                'paid_days' => $record->paid_days,
            ]);

            return back()->with('success', "Final approved & locked for {$record->user_name}: {$record->approved_paid_leave_days} Paid Leave day(s), {$record->lop_days} LOP day(s).");
        }

        // Branch Admin: Step 1 approval (does not deduct balance yet)
        $record->applyBranchApproval($user, $requested, $validated['approval_remarks'] ?? null);

        AuditLogger::log('monthly_attendance_branch_approve', 'employee_monthly_attendances', $record->id, null, [
            'employee_id' => $record->employee_id,
            'month' => $record->month,
            'proposed_paid_leave_days' => $record->approved_paid_leave_days,
            'projected_lop_days' => $record->lop_days,
        ]);

        return back()->with('success', "Branch approval submitted for {$record->user_name} ({$record->approved_paid_leave_days} Paid Leave, {$record->lop_days} LOP). Waiting for Super Admin final approval.");
    }

    /**
     * Reopen a locked/approved monthly attendance record (Super Admin only).
     * Refunds deducted paid leave days back to the employee's balance.
     */
    public function reopen(Request $request, EmployeeMonthlyAttendance $record): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('super-admin'), 403, 'Only Super Admin can reopen approved attendance.');

        $record->reopen();

        AuditLogger::log('monthly_attendance_reopen', 'employee_monthly_attendances', $record->id, null, [
            'employee_id' => $record->employee_id,
            'month' => $record->month,
        ]);

        return back()->with('success', "Attendance for {$record->user_name} ({$record->month}) reopened. Any deducted paid leave balance has been refunded.");
    }

    /**
     * Manually trigger re-sync from raw attendance records.
     */
    public function sync(Request $request): RedirectResponse
    {
        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));
        $branchId = $request->input('branch_id') ? (int) $request->input('branch_id') : null;

        EmployeeMonthlyAttendance::syncForMonth($selectedMonth, $branchId);

        return back()->with('success', "Attendance data for {$selectedMonth} successfully synchronized into the monthly table!");
    }
}
