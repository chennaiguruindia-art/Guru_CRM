@extends('layouts.app')
@section('title', 'Employees')

@push('styles')
<style>
    #employees-page .employees-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        padding: 1.3rem 1.45rem;
        margin-bottom: 1.25rem;
        border: 1px solid #dcefe2;
        border-radius: 18px;
        background:
            radial-gradient(circle at 90% 0%, rgba(34, 197, 94, .12), transparent 30%),
            linear-gradient(120deg, #fff 0%, #f5fbf6 100%);
    }
    #employees-page .employees-hero h1 {
        display: flex;
        align-items: center;
        margin: 0 0 .25rem;
        color: #14251a;
        font-size: clamp(1.3rem, 2vw, 1.7rem);
        font-weight: 750;
        letter-spacing: -.04em;
    }
    #employees-page .employees-hero h1 i {
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: #ecfdf3;
        font-size: 1.1rem;
    }
    #employees-page .employees-hero p { color: #64746a; font-size: .84rem; }
    #employees-page .employees-actions { gap: .55rem !important; }
    #employees-page .employees-actions > .btn,
    #employees-page .employees-actions .btn-group .btn { min-height: 38px; border-radius: 10px; }
    #employees-page .employees-actions form > div {
        min-height: 38px;
        padding-inline: .7rem;
        border-color: #e2eae4 !important;
        border-radius: 10px !important;
    }
    #employees-page .employees-actions form select { width: 175px; }
    #employees-page .employees-table-card {
        overflow: hidden;
        border: 1px solid #e6ece8 !important;
        border-radius: 16px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .04) !important;
    }
    #employees-page .employees-table-heading {
        min-height: 64px;
        padding: .85rem 1.15rem;
        background: #fff;
    }
    #employees-page .employees-table { min-width: 1000px; }
    #employees-page .employees-table thead th {
        padding-top: .8rem;
        padding-bottom: .8rem;
        color: #718078;
        background: #f8faf8;
        font-size: .69rem;
        font-weight: 700;
        letter-spacing: .07em;
        white-space: nowrap;
    }
    #employees-page .employees-table tbody td { padding-top: .8rem; padding-bottom: .8rem; }
    #employees-page .employees-table tbody tr { transition: background .15s ease; }
    #employees-page .employees-table tbody tr:hover { background: #f8fbf8; }
    #employees-page .employees-table .btn { border-radius: 8px; }
    #employees-page .employees-alert {
        border: 1px solid #bbf7d0 !important;
        border-left: 4px solid #16a34a !important;
        border-radius: 13px;
    }
    @media (max-width: 991.98px) {
        #employees-page .employees-hero { align-items: flex-start; flex-direction: column; }
        #employees-page .employees-actions { width: 100%; }
    }
    @media (max-width: 575.98px) {
        #employees-page .employees-hero { padding: 1rem; }
        #employees-page .employees-actions { align-items: stretch !important; }
        #employees-page .employees-actions > * { max-width: 100%; }
        #employees-page .employees-actions form { flex: 1 1 100%; }
        #employees-page .employees-actions form > div,
        #employees-page .employees-actions form select { width: 100%; }
        #employees-page .employees-actions > a.btn-success { flex: 1 1 100%; justify-content: center; }
        #employees-page .employees-table-heading { align-items: flex-start !important; flex-direction: column; }
    }
</style>
@endpush

@section('content')
<div id="employees-page">
<div class="employees-hero">
    <div>
        <h1 class="fw-bold">
            <i class="bi {{ ($showDisabled ?? false) ? 'bi-person-x-fill text-warning' : 'bi-person-badge-fill text-success' }} me-2"></i>
            {{ ($showDisabled ?? false) ? 'Old Employees' : 'Employees & Staff' }}
        </h1>
        <p class="text-muted small mb-0">
            @if($showDisabled ?? false)
                Disabled / former employees. Re-enabling sets their new start date to today.
            @elseif(auth()->user()->canSeeAllBranches())
                Manage staff across all company branches.
            @else
                Manage staff for <span class="badge bg-success-subtle text-success border border-success-subtle">{{ auth()->user()->branchLabel() }}</span>.
            @endif
        </p>
    </div>
    <div class="employees-actions d-flex align-items-center gap-2 flex-wrap">
        @if(auth()->user()?->hasRole('super-admin'))
            <div class="btn-group btn-group-sm shadow-xs" role="group" aria-label="Employee visibility">
                <a href="{{ route('employees.index', array_filter(['branch_id' => request('branch_id')])) }}"
                   class="btn {{ !($showDisabled ?? false) ? 'btn-success' : 'btn-outline-secondary' }}">
                    <i class="bi bi-people me-1"></i>Active
                </a>
                <a href="{{ route('employees.old', array_filter(['branch_id' => request('branch_id')])) }}"
                   class="btn {{ ($showDisabled ?? false) ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary' }}">
                    <i class="bi bi-person-x-fill me-1"></i>Old Employees
                </a>
            </div>
        @endif
        @if(auth()->user()->canSeeAllBranches() && !empty($branches) && $branches->isNotEmpty())
            <form method="GET" action="{{ route('employees.index') }}" class="d-inline-block m-0">
                @if(request('department'))
                    <input type="hidden" name="department" value="{{ request('department') }}">
                @endif
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                <div class="d-flex align-items-center bg-white border rounded-pill px-2.5 py-1 shadow-xs">
                    <i class="bi bi-building text-muted me-1.5 small"></i>
                    <select name="branch_id" class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark shadow-none p-0 pe-4" style="cursor: pointer;" onchange="this.form.submit()">
                        <option value="">🏢 All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string)request('branch_id') === (string)$b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        @endif
        <a href="{{ route('employees.create') }}" class="btn btn-success shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Employee
        </a>
    </div>
</div>

@if(session('login_credentials'))
<div class="alert alert-success employees-alert shadow-sm mb-4">
    <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-key-fill fs-5 text-success"></i>
        <h6 class="mb-0 fw-bold text-success">HRM Portal Login Account Created!</h6>
    </div>
    <p class="small text-muted mb-2">Share these credentials with the employee so they can sign in to their HRM Portal:</p>
    <div class="p-3 bg-white rounded border d-inline-block small font-monospace">
        <div><strong class="text-secondary">Login ID (Employee Code):</strong> <span class="text-success fw-bold">{{ session('login_credentials.username') }}</span></div>
        <div><strong class="text-secondary">Mobile Number:</strong> <span>{{ session('login_credentials.phone') }}</span></div>
        <div><strong class="text-secondary">Password:</strong> <span class="text-danger fw-bold">{{ session('login_credentials.password') }}</span></div>
    </div>
</div>
@endif

<div class="card employees-table-card">
    <div class="card-header employees-table-heading d-flex justify-content-between align-items-center">
        <div>
            <div class="fw-bold text-dark"><i class="bi bi-people-fill me-2 text-success"></i>{{ ($showDisabled ?? false) ? 'Former Employees' : 'Employee Directory' }}</div>
            <div class="small text-muted mt-1">{{ $employees->total() }} {{ Str::plural('employee', $employees->total()) }} in this list</div>
        </div>
        <span class="badge bg-light text-secondary border rounded-pill px-3 py-2">{{ ($showDisabled ?? false) ? 'Disabled' : 'Active Staff' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table employees-table table-crm align-middle mb-0">
            <thead>
                <tr>
                    <th>Emp Code</th>
                    <th>Name</th>
                    <th>Designation</th>
                    @if(!($showDisabled ?? false))
                    <th>Department</th>
                    @endif
                    <th>Branch</th>
                    <th>Phone</th>
                    @if($showDisabled ?? false)
                    <th>Joining Date</th>
                    <th>Ending Date</th>
                    @else
                    <th>Type</th>
                    @endif
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                <tr>
                    <td>
                        @if($showDisabled ?? false)
                            <span class="fw-semibold text-secondary font-monospace">{{ $emp->employee_code }}</span>
                        @else
                            <a href="{{ route('employees.show', $emp) }}" class="fw-semibold text-success text-decoration-none font-monospace">{{ $emp->employee_code }}</a>
                        @endif
                    </td>
                    <td class="fw-semibold text-dark">{{ $emp->name }}</td>
                    <td>{{ $emp->designation }}</td>
                    @if(!($showDisabled ?? false))
                    <td><span class="badge bg-light text-dark border">{{ $emp->department }}</span></td>
                    @endif
                    <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $emp->branch?->name ?? '—' }}</span></td>
                    <td class="small">{{ $emp->phone }}</td>
                    @if($showDisabled ?? false)
                    <td class="small text-nowrap">{{ $emp->joining_date ? $emp->joining_date->format('d M Y') : '—' }}</td>
                    <td class="small text-nowrap text-danger fw-semibold">{{ $emp->deleted_at ? $emp->deleted_at->timezone('Asia/Kolkata')->format('d M Y') : '—' }}</td>
                    @else
                    <td class="small">{{ $emp->employee_type }}</td>
                    @endif
                    <td>
                        @if($showDisabled ?? false)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-lock-fill me-1"></i>Disabled</span>
                        @else
                            <span class="badge {{ $emp->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($emp->status) }}</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end gap-1">
                            @if($showDisabled ?? false)
                                @if(auth()->user()?->hasRole('super-admin'))
                                    <form action="{{ route('employees.enable', $emp->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Re-enable {{ $emp->name }} ({{ $emp->employee_code }})? Their new start date will be set to today ({{ now('Asia/Kolkata')->format('d M Y') }}).');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Re-Enable Employee">
                                            <i class="bi bi-unlock-fill me-1"></i>Re-Enable
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('employees.show', $emp) }}" class="btn btn-sm btn-outline-success" title="View Profile"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('employees.edit', $emp) }}" class="btn btn-sm btn-outline-primary" title="Edit Employee"><i class="bi bi-pencil"></i></a>
                                @if(auth()->user()?->hasRole('super-admin'))
                                    <form action="{{ route('employees.disable', $emp) }}" method="POST" class="d-inline" onsubmit="return confirm('Disable {{ $emp->name }} ({{ $emp->employee_code }})? Their data will remain in the database, be hidden from active lists, and their CRM/Portal access will be locked.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Disable / Lock Employee">
                                            <i class="bi bi-lock-fill"></i>
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('employees.destroy', $emp) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete employee {{ $emp->name }} ({{ $emp->employee_code }})?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Employee">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5">
                        @if($showDisabled ?? false)
                            <i class="bi bi-person-x fs-1 text-muted d-block mb-2"></i>
                            <span class="text-muted">No old / disabled employees found.</span>
                        @else
                            <i class="bi bi-person-badge fs-1 text-muted d-block mb-2"></i>
                            <span class="text-muted">No employees registered. <a href="{{ route('employees.create') }}">Add an employee</a>.</span>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($employees->hasPages())
    <div class="card-footer bg-white py-3">{{ $employees->withQueryString()->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
</div>
@endsection
