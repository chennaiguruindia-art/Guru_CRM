<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Leave;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureSuperAdmin($request);

        $statusFilter = $request->input('status');
        $selectedBranchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $branches = Branch::where('status', 'active')->orderBy('name')->get();
        $employees = Employee::with('branch')
            ->where('status', 'active')
            ->when($selectedBranchId, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->orderBy('name')
            ->get();

        $query = Leave::with(['employee.branch', 'approver'])->latest('from_date');

        if ($statusFilter && in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $statusFilter);
        }
        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        }

        $leaves = $query->paginate(20)->withQueryString();

        $pendingCount = Leave::where('status', 'pending')->count();
        $approvedCount = Leave::where('status', 'approved')->count();
        $rejectedCount = Leave::where('status', 'rejected')->count();

        return view('hrm.leaves', compact(
            'leaves',
            'employees',
            'branches',
            'statusFilter',
            'selectedBranchId',
            'pendingCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    public function store(Request $request): RedirectResponse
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
        $totalDays = $from->diffInDays($to) + 1;

        $autoApprove = $request->boolean('auto_approve', true);

        $leave = Leave::create([
            'employee_id' => $employee->id,
            'branch_id' => $employee->branch_id,
            'leave_type' => $validated['leave_type'],
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'total_days' => $totalDays,
            'reason' => $validated['reason'] ?? null,
            'status' => $autoApprove ? 'approved' : 'pending',
            'approved_by' => $autoApprove ? $request->user()->id : null,
            'approved_at' => $autoApprove ? now() : null,
        ]);

        if ($autoApprove) {
            $this->markLeaveAttendance($leave);
        }

        AuditLogger::log('create', 'leaves', $leave->id, null, [
            'employee_id' => $employee->id,
            'leave_type' => $leave->leave_type,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'status' => $leave->status,
        ]);

        return redirect()
            ->route('hrm.leaves.index')
            ->with('success', $autoApprove
                ? 'Leave recorded & approved. Attendance automatically updated.'
                : 'Leave request created as Pending.');
    }

    public function approve(Request $request, Leave $leave): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $leave->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'admin_remarks' => $request->input('admin_remarks', $leave->admin_remarks),
        ]);

        $this->markLeaveAttendance($leave);

        AuditLogger::log('approve', 'leaves', $leave->id);

        return redirect()
            ->route('hrm.leaves.index')
            ->with('success', 'Leave approved and attendance marked automatically.');
    }

    public function reject(Request $request, Leave $leave): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $leave->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'admin_remarks' => $request->input('admin_remarks'),
        ]);

        AuditLogger::log('reject', 'leaves', $leave->id);

        return redirect()
            ->route('hrm.leaves.index')
            ->with('success', 'Leave request rejected.');
    }

    public function destroy(Request $request, Leave $leave): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $leaveId = $leave->id;
        $leave->delete();

        AuditLogger::log('delete', 'leaves', $leaveId);

        return redirect()
            ->route('hrm.leaves.index')
            ->with('success', 'Leave record deleted.');
    }

    protected function markLeaveAttendance(Leave $leave): void
    {
        $from = Carbon::parse($leave->from_date)->startOfDay();
        $to = Carbon::parse($leave->to_date)->startOfDay();

        $isUnpaid = $leave->leave_type === 'unpaid';
        $status = $isUnpaid ? 'Absent' : 'Leave';
        $notes = $isUnpaid
            ? 'Unpaid Leave (LOP)'
            : ucfirst($leave->leave_type) . ' Leave (Paid)';

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($d->isSunday()) {
                continue;
            }

            Attendance::updateOrCreate(
                ['employee_id' => $leave->employee_id, 'date' => $d->toDateString()],
                ['status' => $status, 'notes' => $notes]
            );
        }
    }

    protected function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->hasRole('super-admin'), 403, 'Only Super Admin can manage leaves.');
    }
}
