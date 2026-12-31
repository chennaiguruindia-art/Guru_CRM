<?php

namespace App\Http\Controllers\Api;

use App\Models\EmployeeMonthlyAttendance;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeMonthlyAttendanceController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));

        try {
            $monthCarbon = Carbon::createFromFormat('!Y-m', $selectedMonth, 'Asia/Kolkata');
        } catch (\Throwable) {
            $monthCarbon = now('Asia/Kolkata');
            $selectedMonth = $monthCarbon->format('Y-m');
        }

        $canSeeAll = $user && $user->canSeeAllBranches();
        $branchId = $canSeeAll
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branchId());

        if (! $canSeeAll && $branchId === null) {
            return $this->successResponse([
                'month' => $selectedMonth,
                'can_approve_month' => EmployeeMonthlyAttendance::canApproveMonth($selectedMonth),
                'approval_opens_date' => EmployeeMonthlyAttendance::approvalOpensDateLabel($selectedMonth),
                'records' => [],
            ], 'Monthly attendance retrieved');
        }

        EmployeeMonthlyAttendance::syncForMonth($selectedMonth, $branchId);

        $query = EmployeeMonthlyAttendance::with([
            'employee:id,name,employee_code,designation,branch_id,paid_leave_total,paid_leave_balance',
            'branchModel:id,name,code,location',
            'branchApprover:id,name',
            'superAdminApprover:id,name',
        ])->where('month', $selectedMonth);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $records = $query->orderBy('user_name')->get();

        return $this->successResponse([
            'month' => $selectedMonth,
            'month_label' => $monthCarbon->format('F Y'),
            'can_approve_month' => EmployeeMonthlyAttendance::canApproveMonth($selectedMonth),
            'approval_opens_date' => EmployeeMonthlyAttendance::approvalOpensDateLabel($selectedMonth),
            'records' => $records,
        ], 'Monthly attendance retrieved successfully');
    }

    public function sync(Request $request): JsonResponse
    {
        $user = $request->user();
        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));
        $branchId = ($user && ! $user->canSeeAllBranches())
            ? $user->branchId()
            : ($request->filled('branch_id') ? (int) $request->input('branch_id') : null);

        EmployeeMonthlyAttendance::syncForMonth($selectedMonth, $branchId);

        return $this->successResponse(null, "Attendance data for {$selectedMonth} synchronized successfully.");
    }

    public function approve(Request $request, EmployeeMonthlyAttendance $record): JsonResponse
    {
        $user = $request->user();
        $isSuperAdmin = $user && $user->hasRole('super-admin');

        if (! $isSuperAdmin && (int) $record->branch_id !== (int) $user?->branchId()) {
            return $this->errorResponse('You can only approve attendance for your own branch.', 403);
        }

        if (! EmployeeMonthlyAttendance::canApproveMonth($record->month)) {
            $opensOn = EmployeeMonthlyAttendance::approvalOpensDateLabel($record->month);
            return $this->errorResponse("Monthly attendance approval for {$record->month} is locked until the month ends. Approval opens on {$opensOn}.", 422);
        }

        if ($record->isApproved()) {
            return $this->errorResponse("Attendance for {$record->user_name} ({$record->month}) is already approved & locked.", 422);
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
            return $this->errorResponse("Approved Paid Leave cannot exceed {$maxAllowed} days (Absent: {$record->total_absent}, Balance: {$availableBalance}).", 422);
        }

        if ($isSuperAdmin) {
            $record->applyFinalApproval($user, $requested, $validated['approval_remarks'] ?? null);
            AuditLogger::log('monthly_attendance_final_approve', 'employee_monthly_attendances', $record->id, null, [
                'employee_id' => $record->employee_id,
                'month' => $record->month,
                'approved_paid_leave_days' => $record->approved_paid_leave_days,
                'lop_days' => $record->lop_days,
                'paid_days' => $record->paid_days,
                'channel' => 'api',
            ]);

            return $this->successResponse(
                $record->fresh(['employee', 'branchApprover', 'superAdminApprover']),
                "Final approved & locked: {$record->approved_paid_leave_days} Paid Leave day(s), {$record->lop_days} LOP day(s)."
            );
        }

        $record->applyBranchApproval($user, $requested, $validated['approval_remarks'] ?? null);
        AuditLogger::log('monthly_attendance_branch_approve', 'employee_monthly_attendances', $record->id, null, [
            'employee_id' => $record->employee_id,
            'month' => $record->month,
            'proposed_paid_leave_days' => $record->approved_paid_leave_days,
            'projected_lop_days' => $record->lop_days,
            'channel' => 'api',
        ]);

        return $this->successResponse(
            $record->fresh(['employee', 'branchApprover']),
            "Branch approval submitted ({$record->approved_paid_leave_days} Paid Leave, {$record->lop_days} LOP). Waiting for Super Admin final approval."
        );
    }

    public function reopen(Request $request, EmployeeMonthlyAttendance $record): JsonResponse
    {
        $record->reopen();

        AuditLogger::log('monthly_attendance_reopen', 'employee_monthly_attendances', $record->id, null, [
            'employee_id' => $record->employee_id,
            'month' => $record->month,
            'channel' => 'api',
        ]);

        return $this->successResponse($record->fresh(['employee']), 'Monthly attendance reopened and paid leave balance refunded.');
    }
}
