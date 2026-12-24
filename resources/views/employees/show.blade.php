@extends('layouts.app')
@section('title', 'Employee — ' . $employee->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-person-badge-fill text-success me-2"></i>{{ $employee->name }}</h4>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0"><li class="breadcrumb-item"><a href="{{ route('employees.index') }}" class="text-success text-decoration-none">Employees</a></li><li class="breadcrumb-item active">{{ $employee->employee_code }}</li></ol></nav>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employees.edit', $employee) }}" class="btn btn-success btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form action="{{ route('employees.destroy', $employee) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete employee {{ $employee->name }} ({{ $employee->employee_code }})?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-trash me-1"></i>Delete
            </button>
        </form>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-info-circle text-success me-2"></i>Employee Profile</h6>
        <span class="badge {{ $employee->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($employee->status) }}</span>
    </div>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-sm-6"><label class="text-muted small d-block">Employee Code</label><span class="fw-semibold text-success font-monospace fs-6">{{ $employee->employee_code }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Branch</label><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">{{ $employee->branch?->name ?? 'No Branch' }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Designation / Role</label><span class="fw-semibold text-dark">{{ $employee->designation }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Phone</label><span class="fw-semibold">{{ $employee->phone }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Email</label><span>{{ $employee->email ?: '—' }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Date of Birth (DOB)</label><span>{{ $employee->dob?->format('d M Y') ?? '—' }}</span></div>
            <div class="col-sm-6">
                <label class="text-muted small d-block">Blood Group</label>
                @if($employee->blood_group)
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-droplet-fill me-1"></i>{{ $employee->blood_group }}</span>
                @else
                    <span>—</span>
                @endif
            </div>
            <div class="col-sm-6"><label class="text-muted small d-block">Emergency Contact</label><span class="fw-semibold text-dark">{{ $employee->emergency_contact ?: '—' }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Employment Type</label><span>{{ $employee->employee_type }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Joining Date</label><span>{{ $employee->joining_date?->format('d M Y') ?? '—' }}</span></div>
            <div class="col-sm-6"><label class="text-muted small d-block">Monthly Salary</label><span class="fw-semibold text-dark">₹{{ number_format($employee->salary, 2) }}</span></div>
            <div class="col-sm-6">
                <label class="text-muted small d-block">Paid Leave Balance (Individual Quota)</label>
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1 font-monospace fw-bold">
                    {{ fmod((float)($employee->paid_leave_balance ?? 0), 1) == 0 ? (int)($employee->paid_leave_balance ?? 0) : ($employee->paid_leave_balance ?? 0) }}
                    /
                    {{ fmod((float)($employee->paid_leave_total ?? 18), 1) == 0 ? (int)($employee->paid_leave_total ?? 18) : ($employee->paid_leave_total ?? 18) }} days remaining
                </span>
            </div>
            <div class="col-sm-6">
                <label class="text-muted small d-block">Portal Login Password</label>
                @if($employee->hasPortalPassword())
                    @php $plainPw = $employee->portal_password_plain; @endphp
                    <div class="d-flex align-items-center gap-2 flex-wrap mt-1">
                        @if($plainPw !== null)
                            <div class="d-inline-flex align-items-center gap-2 bg-light border rounded px-2 py-1 font-monospace small">
                                <span id="show-emp-pw-text" data-password="{{ e($plainPw) }}" data-visible="0">••••••••</span>
                                <button type="button" id="show-emp-pw-toggle" class="btn btn-link btn-sm p-0 text-secondary" title="Show/Hide Password" style="line-height: 1;">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button type="button" id="show-emp-pw-copy" class="btn btn-link btn-sm p-0 text-success" data-password="{{ e($plainPw) }}" title="Copy Password" style="line-height: 1;">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Password Set</span>
                        @endif
                        @if(auth()->user()?->hasAnyRole(['super-admin', 'admin']))
                            <form action="{{ route('employees.reset-password', $employee) }}" method="POST" class="d-inline" onsubmit="return confirm('Reset portal password for {{ $employee->name }}? They will be asked to create a new password on their next login.');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning py-0 px-2">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Password
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mt-1">Not Set Yet (Employee will create on first login)</span>
                @endif
            </div>
            <div class="col-sm-6">
                <label class="text-muted small d-block">System Login Account</label>
                @if($employee->user)
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Active ({{ $employee->name }})</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border">No system login</span>
                @endif
            </div>
            @if($employee->address)
            <div class="col-12"><label class="text-muted small d-block">Address</label><p class="bg-light p-3 rounded mb-0 small">{{ $employee->address }}</p></div>
            @endif
        </div>
    </div>
</div>

{{-- Banking, PF & Statutory Details --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-bank text-success me-2"></i>Bank & Statutory Details (PF / UAN / PAN)</h6>
        <span class="badge bg-success-subtle text-success border border-success-subtle">Salary Credit</span>
    </div>
    <div class="card-body p-4">
        <div class="row g-3 small">
            <div class="col-sm-6"><label class="text-muted d-block">PF Number</label><span class="fw-semibold text-dark font-monospace">{{ $employee->pf_number ?: '— Not Set' }}</span></div>
            <div class="col-sm-6"><label class="text-muted d-block">UAN Number</label><span class="fw-semibold text-dark font-monospace">{{ $employee->uan_number ?: '— Not Set' }}</span></div>
            <div class="col-sm-6"><label class="text-muted d-block">PAN Number</label><span class="font-monospace fw-semibold">{{ $employee->pan_number ?: '—' }}</span></div>
            <div class="col-sm-6"><label class="text-muted d-block">Bank Name</label><span class="fw-semibold text-dark">{{ $employee->bank_name ?: '—' }}</span></div>
            <div class="col-sm-6"><label class="text-muted d-block">Account Number</label><span class="fw-semibold font-monospace">{{ $employee->bank_account_number ?: '—' }}</span></div>
            <div class="col-sm-6"><label class="text-muted d-block">IFSC Code</label><span class="font-monospace fw-semibold">{{ $employee->bank_ifsc ?: '—' }}</span></div>
        </div>
    </div>
</div>

{{-- Salary Structure & Custom Split --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Configured Salary Component Breakdown</h6>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Gross: ₹{{ number_format($employee->salary, 2) }}</span>
    </div>
    <div class="card-body p-4">
        @if($employee->basic_salary > 0)
            <div class="row g-3 small">
                <div class="col-sm-6 col-md-3">
                    <span class="text-muted d-block">Basic Salary:</span>
                    <strong class="text-dark">₹{{ number_format($employee->basic_salary, 2) }}</strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <span class="text-muted d-block">HRA:</span>
                    <strong class="text-dark">₹{{ number_format($employee->hra, 2) }}</strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <span class="text-muted d-block">Conveyance Allowance:</span>
                    <strong class="text-dark">₹{{ number_format($employee->conveyance_allowance, 2) }}</strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <span class="text-muted d-block">Special Allowance:</span>
                    <strong class="text-dark">₹{{ number_format($employee->special_allowance, 2) }}</strong>
                </div>
                @if($employee->other_allowance > 0)
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted d-block">Other Allowance:</span>
                        <strong class="text-dark">₹{{ number_format($employee->other_allowance, 2) }}</strong>
                    </div>
                @endif
            </div>
            <div class="alert alert-light border small mt-3 mb-0 text-muted">
                <i class="bi bi-check-circle-fill text-success me-1"></i>Custom salary split configured by Admin.
            </div>
        @else
            <div class="alert alert-light border small mb-0 text-muted">
                <i class="bi bi-info-circle text-primary me-1"></i>Default statutory split applies: 50% Basic (₹{{ number_format($employee->salary * 0.5, 2) }}), 30% HRA (₹{{ number_format($employee->salary * 0.3, 2) }}), 10% Conveyance (₹{{ number_format($employee->salary * 0.1, 2) }}), 10% Special Allowance (₹{{ number_format($employee->salary * 0.1, 2) }}).
            </div>
        @endif
    </div>
</div>

{{-- Uploaded Employment Documents --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold text-dark"><i class="bi bi-file-earmark-pdf text-primary me-2"></i>Uploaded Employment Documents</h6>
        @if($employee->has_previous_experience)
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Has Previous Experience</span>
        @else
            <span class="badge bg-light text-muted border">Fresher / No Prior Experience</span>
        @endif
    </div>
    <div class="card-body">
        @php
            $adminDocs = [
                ['Aadhaar Card PDF', 'aadhaar_document_path', 'aadhaar'],
                ['Bank Account Proof PDF', 'bank_account_document_path', 'bank-account'],
                ['Degree Certificate PDF', 'degree_certificate_path', 'degree-certificate'],
                ['Marksheet PDF', 'marksheet_path', 'marksheet'],
                ['Experience Letter PDF', 'experience_letter_path', 'experience-letter'],
                ['Relieving Letter PDF', 'relieving_letter_path', 'relieving-letter'],
                ['Payslip PDF', 'previous_payslip_1_path', 'payslip-1'],
            ];
        @endphp
        <div class="row g-3">
            @foreach($adminDocs as [$label, $col, $type])
                <div class="col-md-4 col-sm-6">
                    <div class="p-2 px-3 rounded border bg-light d-flex align-items-center justify-content-between gap-2">
                        <span class="small fw-semibold text-dark">{{ $label }}</span>
                        @if($employee->{$col})
                            <a href="{{ route('employees.documents.download', [$employee, $type]) }}"
                               class="btn btn-sm btn-outline-success rounded-pill px-2 py-0" style="font-size: 0.75rem;">
                                <i class="bi bi-download me-1"></i>PDF
                            </a>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Not Uploaded</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Recent Attendance History --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="mb-0 fw-semibold text-dark"><i class="bi bi-clock-history text-success me-2"></i>Attendance Log</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employee->attendances->sortByDesc('date')->take(15) as $att)
                    <tr>
                        <td class="fw-semibold">{{ \Carbon\Carbon::parse($att->date)->format('d M Y (l)') }}</td>
                        <td>
                            @if($att->status === 'Present')
                                <span class="badge bg-success-subtle text-success">Present</span>
                            @elseif($att->status === 'Half-Day')
                                <span class="badge bg-warning-subtle text-warning">Half-Day</span>
                            @elseif($att->status === 'Leave')
                                <span class="badge bg-info-subtle text-info">Leave</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Absent</span>
                            @endif
                        </td>
                        <td>{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '—' }}</td>
                        <td>{{ $att->check_out ? \Carbon\Carbon::parse($att->check_out)->format('h:i A') : '—' }}</td>
                        <td class="text-muted small">{{ $att->notes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No attendance records found yet for this employee.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('show-emp-pw-toggle');
    const text = document.getElementById('show-emp-pw-text');
    const copy = document.getElementById('show-emp-pw-copy');
    if (toggle && text) {
        toggle.addEventListener('click', function () {
            const icon = this.querySelector('i');
            if (text.dataset.visible === '1') {
                text.textContent = '••••••••';
                text.dataset.visible = '0';
                icon.className = 'bi bi-eye';
            } else {
                text.textContent = text.dataset.password;
                text.dataset.visible = '1';
                icon.className = 'bi bi-eye-slash';
            }
        });
    }
    if (copy) {
        copy.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(this.dataset.password || '');
                const icon = this.querySelector('i');
                if (icon) {
                    icon.className = 'bi bi-check2';
                    setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 1200);
                }
            } catch (e) {}
        });
    }
});
</script>
@endpush
