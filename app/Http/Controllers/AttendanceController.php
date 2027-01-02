<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCheckinRequest;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Holiday;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\AttendanceRuleService;
use Illuminate\Support\Facades\Cache;

class AttendanceController extends Controller
{
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        // Auto-checkout any pending attendances across active employees if past 07:00 PM
        AttendanceRuleService::autoCheckOutPendingAttendances();

        // Run 45-day expired selfie cleanup once per day JIT (safe even if cron isn't running)
        $cleanupCacheKey = 'attendance_selfie_cleanup_' . now('Asia/Kolkata')->toDateString();
        Cache::remember($cleanupCacheKey, 86400, function () {
            return AttendanceRuleService::cleanupExpiredSelfies(45);
        });

        $user = $request->user();
        $today = now()->toDateString();
        $date = $request->input('date', $today);
        $search = $request->input('search');
        $department = $request->input('department');
        $statusFilter = $request->input('status');

        $carbonDate = Carbon::parse($date)->startOfDay();
        $todayCarbon = Carbon::parse($today)->startOfDay();
        if ($carbonDate->gt($todayCarbon)) {
            $carbonDate = $todayCarbon->copy();
            $date = $today;
        }

        $prevDate = $carbonDate->copy()->subDay()->toDateString();
        $nextDate = $carbonDate->copy()->addDay()->toDateString();
        $canGoNext = $carbonDate->lt($todayCarbon);
        $isSunday = $carbonDate->isSunday();
        $formattedDate = $carbonDate->format('d M Y');

        $employeeQuery = Employee::with('branch')->where('status', 'active');

        $branches = $user && $user->canSeeAllBranches()
            ? Branch::where('status', 'active')->orderBy('name')->get()
            : collect();

        $selectedBranchId = null;

        // Scoped to Branch Admin's branch, or Super Admin's selected branch (branch-wise only)
        if ($user && ! $user->canSeeAllBranches()) {
            $selectedBranchId = $user->branchId();
            if ($selectedBranchId === null) {
                $employeeQuery->whereRaw('1 = 0');
            } else {
                $employeeQuery->where('branch_id', $selectedBranchId);
            }
        } else {
            $selectedBranchId = $request->filled('branch_id')
                ? (int) $request->input('branch_id')
                : ($branches->first()?->id);

            if ($selectedBranchId) {
                $employeeQuery->where('branch_id', $selectedBranchId);
            } else {
                $employeeQuery->whereRaw('1 = 0');
            }
        }

        if (! empty($search)) {
            $employeeQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (! empty($department)) {
            $employeeQuery->where('department', $department);
        }

        $employees = $employeeQuery->orderBy('name')->get();
        $employeeIds = $employees->pluck('id');

        $attendances = Attendance::with('employee')
            ->whereIn('employee_id', $employeeIds)
            ->where('date', $date)
            ->get()
            ->keyBy('employee_id');

        $holiday = Holiday::forDateAndBranch($date, $selectedBranchId, false);
        $isPaidHoliday = $holiday && $holiday->is_paid;

        $unmarkedCount = $employees->filter(fn ($emp) => ! $attendances->has($emp->id))->count();

        // Filter by attendance status if requested
        if (! empty($statusFilter)) {
            $employees = $employees->filter(function ($emp) use ($attendances, $statusFilter, $isSunday, $isPaidHoliday) {
                $att = $attendances->get($emp->id);
                if (strcasecmp($statusFilter, 'Week Off') === 0) {
                    return ($isSunday && $att === null) || ($att && strcasecmp($att->status, 'Week Off') === 0);
                }
                if (strcasecmp($statusFilter, 'Holiday') === 0) {
                    return ($isPaidHoliday && $att === null) || ($att && strcasecmp($att->status, 'Holiday') === 0);
                }
                if (strcasecmp($statusFilter, 'Absent') === 0) {
                    return (! $isSunday && ! $isPaidHoliday && $att === null) || ($att && strcasecmp($att->status, 'Absent') === 0);
                }
                if ($statusFilter === 'Not Marked') {
                    return $att === null;
                }
                return $att && strcasecmp($att->status, $statusFilter) === 0;
            });
        }

        $presentCount = $attendances->where('status', 'Present')->count();
        $absentCount = $attendances->where('status', 'Absent')->count() + (($isSunday || $isPaidHoliday) ? 0 : $unmarkedCount);
        $weekOffCount = $attendances->where('status', 'Week Off')->count() + ($isSunday ? $unmarkedCount : 0);
        $leaveCount = $attendances->where('status', 'Leave')->count() + $attendances->where('status', 'Holiday')->count() + ($isPaidHoliday && ! $isSunday ? $unmarkedCount : 0);
        $halfDayCount = $attendances->where('status', 'Half-Day')->count();

        // Export to CSV if requested
        if ($request->input('export') === 'csv') {
            return $this->exportCsv($employees, $attendances, $date);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $attendances]);
        }

        $departments = Employee::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->pluck('department');

        $pendingCheckinRequests = AttendanceCheckinRequest::with(['employee', 'branch'])
            ->where('status', AttendanceCheckinRequest::STATUS_PENDING)
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where(function ($sub) use ($selectedBranchId) {
                    $sub->where('branch_id', $selectedBranchId)
                        ->orWhereHas('employee', fn ($eq) => $eq->where('branch_id', $selectedBranchId));
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('requested_time')
            ->get();

        return view('attendance.index', compact(
            'employees',
            'attendances',
            'date',
            'today',
            'prevDate',
            'nextDate',
            'canGoNext',
            'formattedDate',
            'presentCount',
            'absentCount',
            'weekOffCount',
            'leaveCount',
            'halfDayCount',
            'isSunday',
            'holiday',
            'isPaidHoliday',
            'branches',
            'selectedBranchId',
            'departments',
            'search',
            'department',
            'statusFilter',
            'pendingCheckinRequests'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $today = now()->toDateString();
        $date = $request->input('date', $today);
        if (Carbon::parse($date)->startOfDay()->gt(Carbon::parse($today)->startOfDay())) {
            return redirect()->route('attendance.index', ['date' => $today])->with('error', 'Cannot mark attendance for a future date.');
        }
        $entries = $request->input('attendance', []);
        $checkIns = $request->input('check_in', []);
        $checkOuts = $request->input('check_out', []);

        // Only allow updating employees within the user's branch
        $allowedEmployeeIds = null;
        if ($user && ! $user->canSeeAllBranches()) {
            $allowedEmployeeIds = Employee::where('branch_id', $user->branchId())->pluck('id')->all();
        }

        foreach ($entries as $employeeId => $status) {
            if ($allowedEmployeeIds !== null && ! in_array((int) $employeeId, $allowedEmployeeIds, true)) {
                continue;
            }

            $updateData = ['status' => $status];
            if (isset($checkIns[$employeeId]) && $checkIns[$employeeId] !== '') {
                $updateData['check_in'] = $checkIns[$employeeId];
            }
            if (isset($checkOuts[$employeeId]) && $checkOuts[$employeeId] !== '') {
                $updateData['check_out'] = $checkOuts[$employeeId];
            }

            Attendance::updateOrCreate(
                ['employee_id' => $employeeId, 'date' => $date],
                $updateData
            );
        }

        AuditLogger::log('update', 'attendances', 0);

        return redirect()->route('attendance.index', ['date' => $date])->with('success', 'Attendance updated successfully!');
    }

    /**
     * Accept a late check-in request (Super Admin OR respective Branch Admin).
     */
    public function approveCheckinRequest(Request $request, AttendanceCheckinRequest $checkinRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyRole(['super-admin', 'admin']), 403, 'Unauthorized.');

        if (! $user->canSeeAllBranches()) {
            $userBranchId = (int) $user->branchId();
            $matchesBranch = (int) $checkinRequest->branch_id === $userBranchId
                || (int) ($checkinRequest->employee?->branch_id) === $userBranchId;
            if (! $matchesBranch) {
                abort(403, 'You can only approve check-in requests for your own branch.');
            }
        }

        if (! $checkinRequest->isPending()) {
            return back()->with('info', 'This check-in request has already been reviewed.');
        }

        $attendance = $checkinRequest->approveBy($user, $request->input('review_remarks'));

        AuditLogger::log('approve_late_checkin', 'attendance_checkin_requests', $checkinRequest->id, null, [
            'employee_id' => $checkinRequest->employee_id,
            'attendance_id' => $attendance->id,
            'requested_time' => $checkinRequest->requested_time,
        ]);

        return back()->with('success', "Late check-in approved for {$checkinRequest->employee?->name} at " . Carbon::parse($checkinRequest->requested_time, 'Asia/Kolkata')->format('h:i A') . '.');
    }

    /**
     * Reject a late check-in request (Super Admin OR respective Branch Admin).
     */
    public function rejectCheckinRequest(Request $request, AttendanceCheckinRequest $checkinRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyRole(['super-admin', 'admin']), 403, 'Unauthorized.');

        if (! $user->canSeeAllBranches()) {
            $userBranchId = (int) $user->branchId();
            $matchesBranch = (int) $checkinRequest->branch_id === $userBranchId
                || (int) ($checkinRequest->employee?->branch_id) === $userBranchId;
            if (! $matchesBranch) {
                abort(403, 'You can only reject check-in requests for your own branch.');
            }
        }

        if (! $checkinRequest->isPending()) {
            return back()->with('info', 'This check-in request has already been reviewed.');
        }

        $checkinRequest->rejectBy($user, $request->input('review_remarks'));

        AuditLogger::log('reject_late_checkin', 'attendance_checkin_requests', $checkinRequest->id);

        return back()->with('success', "Late check-in request rejected for {$checkinRequest->employee?->name}.");
    }

    protected function exportCsv($employees, $attendances, string $date): StreamedResponse
    {
        $fileName = "attendance_{$date}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $isSunday = Carbon::parse($date)->isSunday();
        $defaultStatus = $isSunday ? 'Week Off' : 'Absent';

        return response()->stream(function () use ($employees, $attendances, $date, $defaultStatus) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Date',
                'Employee Code',
                'Employee Name',
                'Department',
                'Designation',
                'Status',
                'In Time',
                'In Address',
                'In Latitude',
                'In Longitude',
                'Out Time',
                'Out Address',
                'Out Latitude',
                'Out Longitude',
            ]);

            foreach ($employees as $emp) {
                $att = $attendances->get($emp->id);
                fputcsv($handle, [
                    $date,
                    $emp->employee_code,
                    $emp->name,
                    $emp->department ?? '-',
                    $emp->designation ?? '-',
                    $att ? $att->status : $defaultStatus,
                    $att && $att->check_in ? Carbon::parse($att->check_in)->format('H:i') : '-',
                    $att?->check_in_address ?? '-',
                    $att?->check_in_latitude ?? '-',
                    $att?->check_in_longitude ?? '-',
                    $att && $att->check_out ? Carbon::parse($att->check_out)->format('H:i') : '-',
                    $att?->check_out_address ?? '-',
                    $att?->check_out_latitude ?? '-',
                    $att?->check_out_longitude ?? '-',
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }
}
