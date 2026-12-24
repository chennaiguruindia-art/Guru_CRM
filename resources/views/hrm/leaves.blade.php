@extends('layouts.app')
@section('title', 'Leave Management - HRM Suite')

@section('content')
<div class="container-fluid px-0">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 pb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.4px;">
                    <i class="bi bi-calendar2-minus-fill text-success me-2"></i>Leave Management
                </h4>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 small fw-semibold">
                    Super Admin Only
                </span>
            </div>
            <p class="text-muted small mb-0">
                Record or approve staff leaves. Approved <strong>Paid / Casual / Sick</strong> leaves auto-mark attendance with <strong>no salary deduction</strong>.
            </p>
        </div>

        <form method="GET" action="{{ route('hrm.leaves.index') }}" class="d-flex align-items-center gap-2 flex-wrap">
            <select name="status" class="form-select form-select-sm rounded-pill bg-white" onchange="this.form.submit()" style="width: 140px;">
                <option value="">All Status</option>
                <option value="pending" @selected($statusFilter === 'pending')>Pending ({{ $pendingCount }})</option>
                <option value="approved" @selected($statusFilter === 'approved')>Approved ({{ $approvedCount }})</option>
                <option value="rejected" @selected($statusFilter === 'rejected')>Rejected ({{ $rejectedCount }})</option>
            </select>
            <select name="branch_id" class="form-select form-select-sm rounded-pill bg-white" onchange="this.form.submit()" style="width: 180px;">
                <option value="">All Branches</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" @selected($selectedBranchId == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="row g-4">
        {{-- Add Leave Form --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-plus-circle-fill text-success me-2"></i>Add / Grant Employee Leave
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('hrm.leaves.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Select Employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" @selected(old('employee_id') == $emp->id)>
                                        {{ $emp->name }} ({{ $emp->employee_code }}) — {{ $emp->branch?->name ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Leave Type <span class="text-danger">*</span></label>
                            <select name="leave_type" class="form-select" required>
                                <option value="paid">Paid Leave (No Salary Deduction)</option>
                                <option value="casual">Casual Leave (Paid)</option>
                                <option value="sick">Sick Leave (Paid)</option>
                                <option value="unpaid">Unpaid Leave (LOP Deduction)</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">From Date <span class="text-danger">*</span></label>
                                <input type="date" name="from_date" class="form-control" required value="{{ old('from_date', now('Asia/Kolkata')->toDateString()) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">To Date <span class="text-danger">*</span></label>
                                <input type="date" name="to_date" class="form-control" required value="{{ old('to_date', now('Asia/Kolkata')->toDateString()) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Reason</label>
                            <textarea name="reason" class="form-control" rows="2" placeholder="Optional reason">{{ old('reason') }}</textarea>
                        </div>

                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="auto_approve" value="1" id="autoApproveSwitch" checked>
                            <label class="form-check-label small fw-semibold" for="autoApproveSwitch">
                                Approve immediately & mark attendance
                            </label>
                        </div>

                        <button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Leave
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Leaves List --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-list-check text-primary me-2"></i>Leave Requests & History
                    </h6>
                    <span class="badge bg-light text-dark border rounded-pill px-3">{{ $leaves->total() }} Records</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-secondary small">
                            <tr>
                                <th class="ps-4 py-3">EMPLOYEE</th>
                                <th class="py-3">DATES</th>
                                <th class="py-3">TYPE</th>
                                <th class="py-3">STATUS</th>
                                <th class="pe-4 py-3 text-end">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaves as $leave)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">{{ $leave->employee?->name ?? 'Unknown' }}</div>
                                    <div class="small text-muted">
                                        {{ $leave->employee?->employee_code }} • {{ $leave->branch?->name ?? 'N/A' }}
                                    </div>
                                    @if($leave->reason)
                                        <div class="small text-muted fst-italic mt-1">"{{ $leave->reason }}"</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">
                                        {{ $leave->from_date->format('d M Y') }}
                                        @if(!$leave->from_date->equalTo($leave->to_date))
                                            – {{ $leave->to_date->format('d M Y') }}
                                        @endif
                                    </div>
                                    <div class="small text-muted">{{ $leave->total_days }} day(s)</div>
                                </td>
                                <td>
                                    @if($leave->isPaid())
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill text-capitalize">
                                            {{ $leave->leave_type }} (Paid)
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">
                                            Unpaid (LOP)
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($leave->status === 'approved')
                                        <span class="badge bg-success rounded-pill">Approved</span>
                                    @elseif($leave->status === 'rejected')
                                        <span class="badge bg-danger rounded-pill">Rejected</span>
                                    @else
                                        <span class="badge bg-warning text-dark rounded-pill">Pending</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if($leave->status !== 'approved')
                                            <form method="POST" action="{{ route('hrm.leaves.approve', $leave) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-success btn-sm rounded-pill px-2.5" title="Approve">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($leave->status === 'pending')
                                            <form method="POST" action="{{ route('hrm.leaves.reject', $leave) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-warning btn-sm rounded-pill px-2.5" title="Reject">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('hrm.leaves.destroy', $leave) }}" onsubmit="return confirm('Delete this leave record?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2.5" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar2-check fs-3 d-block mb-2 opacity-50"></i>
                                    No leave records found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($leaves->hasPages())
                    <div class="card-footer bg-white border-top py-3 px-4">
                        {{ $leaves->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
