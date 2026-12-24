<?php

namespace App\Http\Controllers\Api;

use App\Models\Employee;
use App\Models\Leave;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends BaseApiController
{
    /**
     * Employee Portal: list the authenticated employee's own leaves.
     */
    public function portalIndex(Request $request): JsonResponse
    {
        $employee = $request->user()?->employee;
        if (! $employee) {
            return $this->errorResponse('Employee profile not linked to this account.', 404);
        }

        $leaves = Leave::where('employee_id', $employee->id)
            ->latest('from_date')
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginatedResponse($leaves, 'My leaves loaded');
    }

    /**
     * Employee Portal: apply for a leave (created as Pending for Super Admin approval).
     */
    public function portalStore(Request $request): JsonResponse
    {
        $employee = $request->user()?->employee;
        if (! $employee) {
            return $this->errorResponse('Employee profile not linked to this account.', 404);
        }

        $validated = $request->validate([
            'leave_type' => ['required', 'in:paid,casual,sick,unpaid'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $from = Carbon::parse($validated['from_date'])->startOfDay();
        $to = Carbon::parse($validated['to_date'])->startOfDay();

        $leave = Leave::create([
            'employee_id' => $employee->id,
            'branch_id' => $employee->branch_id,
            'leave_type' => $validated['leave_type'],
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'total_days' => $from->diffInDays($to) + 1,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        AuditLogger::log('create', 'leaves', $leave->id, null, [
            'employee_id' => $employee->id,
            'leave_type' => $leave->leave_type,
            'from_date' => $leave->from_date->toDateString(),
            'to_date' => $leave->to_date->toDateString(),
            'status' => 'pending',
        ]);

        return $this->successResponse($leave, 'Leave request submitted for Super Admin approval', 201);
    }

    /**
     * Super Admin: list all leave requests with filters & summary counts.
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $query = Leave::with(['employee:id,name,employee_code,branch_id', 'branch:id,name', 'approver:id,name'])
            ->latest('from_date');

        if ($status = $request->input('status')) {
            if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->input('branch_id'));
        }

        $leaves = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginatedResponse($leaves, 'Leaves loaded');
    }

    /**
     * Super Admin: create a leave (optionally approved immediately).
     */
    public function store(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type' => ['required', 'in:paid,casual,sick,unpaid'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:500'],
            'auto_approve' => ['nullable', 'boolean'],
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);
        $from = Carbon::parse($validated['from_date'])->startOfDay();
        $to = Carbon::parse($validated['to_date'])->startOfDay();
        $autoApprove = $request->has('auto_approve') ? $request->boolean('auto_approve') : true;

        $leave = Leave::create([
            'employee_id' => $employee->id,
            'branch_id' => $employee->branch_id,
            'leave_type' => $validated['leave_type'],
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'total_days' => $from->diffInDays($to) + 1,
            'reason' => $validated['reason'] ?? null,
            'status' => $autoApprove ? 'approved' : 'pending',
            'approved_by' => $autoApprove ? $request->user()->id : null,
            'approved_at' => $autoApprove ? now() : null,
        ]);

        if ($autoApprove) {
            $leave->markAttendance();
        }

        AuditLogger::log('create', 'leaves', $leave->id, null, [
            'employee_id' => $employee->id,
            'leave_type' => $leave->leave_type,
            'status' => $leave->status,
        ]);

        return $this->successResponse(
            $leave->load(['employee:id,name,employee_code', 'branch:id,name']),
            $autoApprove ? 'Leave approved and attendance marked.' : 'Leave created as pending.',
            201
        );
    }

    /**
     * Super Admin: approve a leave request and mark attendance.
     */
    public function approve(Request $request, Leave $leave): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $leave->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'admin_remarks' => $request->input('admin_remarks', $leave->admin_remarks),
        ]);

        $leave->markAttendance();
        AuditLogger::log('approve', 'leaves', $leave->id);

        return $this->successResponse($leave->fresh(), 'Leave approved and attendance marked.');
    }

    /**
     * Super Admin: reject a leave request.
     */
    public function reject(Request $request, Leave $leave): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $leave->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'admin_remarks' => $request->input('admin_remarks'),
        ]);

        AuditLogger::log('reject', 'leaves', $leave->id);

        return $this->successResponse($leave->fresh(), 'Leave request rejected.');
    }

    /**
     * Super Admin: delete a leave record.
     */
    public function destroy(Request $request, Leave $leave): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $leaveId = $leave->id;
        $leave->delete();

        AuditLogger::log('delete', 'leaves', $leaveId);

        return $this->successResponse(null, 'Leave record deleted.');
    }

    protected function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->hasRole('super-admin'), 403, 'Only Super Admin can manage leaves.');
    }
}
