@extends('layouts.app')
@section('title', 'Monthly Attendance')

@push('styles')
<style>
    #monthly-attendance-page .ma-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        padding: 1.35rem 1.5rem;
        border: 1px solid #dcefe2;
        border-radius: 18px;
        background:
            radial-gradient(circle at 90% 0%, rgba(34, 197, 94, .12), transparent 30%),
            linear-gradient(120deg, #fff 0%, #f5fbf6 100%);
    }
    #monthly-attendance-page .ma-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        margin-bottom: .35rem;
        color: #15803d;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
    #monthly-attendance-page .ma-hero h1 {
        margin: 0;
        color: #14251a;
        font-size: clamp(1.3rem, 2vw, 1.7rem);
        font-weight: 750;
        letter-spacing: -.04em;
    }
    #monthly-attendance-page .ma-hero-copy p {
        margin: .4rem 0 0;
        color: #64746a;
        font-size: .84rem;
    }
    #monthly-attendance-page .ma-hero-actions .btn {
        min-height: 39px;
        border-radius: 10px;
    }
    #monthly-attendance-page .ma-filter-card,
    #monthly-attendance-page .ma-stat-card,
    #monthly-attendance-page .ma-table-card {
        border: 1px solid #e6ece8 !important;
        border-radius: 15px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .04) !important;
    }
    #monthly-attendance-page .ma-filter-card .card-body { padding: 1rem 1.15rem; }
    #monthly-attendance-page .ma-filter-heading {
        display: flex;
        align-items: center;
        gap: .6rem;
        margin-bottom: .7rem;
        color: #33423a;
        font-size: .82rem;
        font-weight: 700;
    }
    #monthly-attendance-page .ma-filter-heading i,
    #monthly-attendance-page .ma-stat-icon {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        color: var(--ma-accent, #15803d);
        background: var(--ma-soft, #edf8f0);
    }
    #monthly-attendance-page .ma-filters { gap: .6rem !important; }
    #monthly-attendance-page .ma-filters .form-select,
    #monthly-attendance-page .ma-filters .form-control,
    #monthly-attendance-page .ma-filters .btn {
        min-height: 39px;
        border-radius: 10px;
    }
    #monthly-attendance-page .ma-filters .form-select { min-width: 150px; }
    #monthly-attendance-page .ma-filters .form-control { min-width: 145px; }
    #monthly-attendance-page .ma-filters > .form-select {
        width: 205px;
        flex: 0 0 205px;
    }
    #monthly-attendance-page .ma-filters > input[type="month"] {
        width: 185px;
        flex: 0 0 185px;
    }
    #monthly-attendance-page .ma-search {
        width: 300px;
        flex: 0 1 300px;
    }
    #monthly-attendance-page .ma-search .form-control { border-radius: 10px 0 0 10px; }
    #monthly-attendance-page .ma-search .btn { border-radius: 0 10px 10px 0; }
    #monthly-attendance-page .ma-stat-card {
        position: relative;
        overflow: hidden;
        min-height: 112px;
        border-radius: 14px !important;
        transition: transform .18s ease, box-shadow .18s ease;
    }
    #monthly-attendance-page .ma-stat-card::before {
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: var(--ma-accent, #16a34a);
        content: "";
    }
    #monthly-attendance-page .ma-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, .07) !important;
    }
    #monthly-attendance-page .ma-stat-value {
        color: #15241b;
        font-size: 1.55rem;
        font-weight: 750;
        letter-spacing: -.04em;
        line-height: 1.1;
    }
    #monthly-attendance-page .ma-stat-label {
        color: #718078;
        font-size: .74rem;
        font-weight: 700;
        letter-spacing: .07em;
        text-transform: uppercase;
    }
    #monthly-attendance-page .ma-table-card { overflow: hidden; }
    #monthly-attendance-page .ma-table-heading {
        min-height: 68px;
        padding: .9rem 1.15rem;
        background: #fff;
    }
    #monthly-attendance-page .ma-attendance-table { min-width: 920px; }
    #monthly-attendance-page .ma-attendance-table thead th {
        padding-top: .8rem;
        padding-bottom: .8rem;
        color: #718078;
        background: #f8faf8;
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .07em;
        white-space: nowrap;
    }
    #monthly-attendance-page .ma-attendance-table tbody td { padding-top: .85rem; padding-bottom: .85rem; }
    #monthly-attendance-page .ma-attendance-table tbody tr { transition: background .15s ease; }
    #monthly-attendance-page .ma-attendance-table tbody tr:hover { background: #f8fbf8; }
    #monthly-attendance-page .ma-daily-hours-btn {
        border-radius: 8px;
        font-size: .72rem;
    }
    #monthly-attendance-page .ma-branch-badge { border-radius: 8px; }
    #monthly-attendance-page .ma-modal .modal-content { border-radius: 16px; overflow: hidden; }
    #monthly-attendance-page .ma-modal .modal-header,
    #monthly-attendance-page .ma-modal .modal-footer { background: #f8faf8; }
    @media (max-width: 991.98px) {
        #monthly-attendance-page .ma-hero { align-items: flex-start; flex-direction: column; }
        #monthly-attendance-page .ma-hero-actions { width: 100%; }
        #monthly-attendance-page .ma-hero-actions .btn { flex: 1; }
    }
    @media (max-width: 575.98px) {
        #monthly-attendance-page .ma-hero { padding: 1.1rem; }
        #monthly-attendance-page .ma-hero-actions { display: grid !important; grid-template-columns: 1fr 1fr; }
        #monthly-attendance-page .ma-hero-actions form { display: contents !important; }
        #monthly-attendance-page .ma-hero-actions .btn { width: 100%; justify-content: center; }
        #monthly-attendance-page .ma-filter-card .card-body { padding: .9rem; }
        #monthly-attendance-page .ma-filters > * { width: 100%; flex: 1 1 100%; }
        #monthly-attendance-page .ma-filters .form-select,
        #monthly-attendance-page .ma-filters .form-control { width: 100%; }
        #monthly-attendance-page .ma-search { width: 100%; }
        #monthly-attendance-page .ma-stat-card { min-height: 104px; }
        #monthly-attendance-page .ma-table-heading { align-items: flex-start !important; flex-direction: column; }
    }
</style>
@endpush

@section('content')
@php
    $monthlyPresentTotal = (float) $records->sum('total_present');
    $monthlyAbsentTotal = (float) $records->sum('total_absent');
    $monthlyPermissionTotal = (int) $records->sum('no_of_permission');
    $monthlyLopTotal = (float) $records->sum('lop_days');
    $pendingCount = $records->filter(fn ($r) => $r->isPending())->count();
    $branchApprovedCount = $records->filter(fn ($r) => $r->isBranchApproved())->count();
    $finalApprovedCount = $records->filter(fn ($r) => $r->isApproved())->count();
@endphp
<div class="container-fluid px-0" id="monthly-attendance-page">
    <div class="ma-hero mb-4">
        <div class="ma-hero-copy">
            <div class="ma-eyebrow"><i class="bi bi-calendar3-range-fill"></i> HRM / Attendance</div>
            <h1>Monthly Attendance</h1>
            <p>
                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ auth()->user()->branchLabel() }}</span>
                <span class="mx-1">·</span><strong>{{ $monthCarbon->format('F Y') }}</strong>
                <span class="mx-1">·</span>Employee attendance and work-hour overview
            </p>
        </div>
        <div class="ma-hero-actions d-flex align-items-center gap-2 flex-wrap">
            <form method="POST" action="{{ route('hrm.monthly_attendance.sync') }}" class="d-inline">
            @csrf
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            @if($selectedBranchId)
                <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
            @endif
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-arrow-clockwise me-1"></i> Sync records
                </button>
            </form>

            <a href="{{ route('hrm.monthly_attendance', array_filter(['month' => $selectedMonth, 'branch_id' => $selectedBranchId, 'search' => request('search'), 'export' => 'excel'])) }}"
               class="btn btn-primary btn-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Download Excel
            </a>

            <a href="{{ route('hrm.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to HRM
            </a>
        </div>
    </div>

    <div class="card ma-filter-card mb-4">
        <div class="card-body">
            <div class="ma-filter-heading">
                <i class="bi bi-sliders"></i>
                <span>Choose branch, month or employee</span>
            </div>
            <form method="GET" action="{{ route('hrm.monthly_attendance') }}" class="ma-filters d-flex align-items-center flex-wrap">
                @if($canSeeAll && $branches->isNotEmpty())
                    <select name="branch_id" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ $selectedBranchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                @endif

                <input type="month" name="month" class="form-control form-control-sm" value="{{ $selectedMonth }}" onchange="this.form.submit()">

                <div class="input-group input-group-sm ma-search">
                    <input type="text" name="search" class="form-control" placeholder="Search staff or code..." value="{{ request('search') }}">
                    <button class="btn btn-outline-secondary" type="submit" aria-label="Search staff"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card ma-stat-card h-100 p-3" style="--ma-accent:#6366f1;--ma-soft:#eef2ff;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="ma-stat-label">Staff Members</span>
                    <span class="ma-stat-icon"><i class="bi bi-people-fill"></i></span>
                </div>
                <div class="ma-stat-value">{{ $records->count() }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card ma-stat-card h-100 p-3" style="--ma-accent:#16a34a;--ma-soft:#ecfdf3;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="ma-stat-label">Present Days</span>
                    <span class="ma-stat-icon"><i class="bi bi-check2-circle"></i></span>
                </div>
                <div class="ma-stat-value">{{ number_format($monthlyPresentTotal, fmod($monthlyPresentTotal, 1) == 0 ? 0 : 1) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card ma-stat-card h-100 p-3" style="--ma-accent:#ef4444;--ma-soft:#fff1f2;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="ma-stat-label">Absent Days</span>
                    <span class="ma-stat-icon"><i class="bi bi-person-x-fill"></i></span>
                </div>
                <div class="ma-stat-value">{{ number_format($monthlyAbsentTotal, fmod($monthlyAbsentTotal, 1) == 0 ? 0 : 1) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card ma-stat-card h-100 p-3" style="--ma-accent:#f59e0b;--ma-soft:#fffbeb;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="ma-stat-label">Permissions</span>
                    <span class="ma-stat-icon"><i class="bi bi-clock-history"></i></span>
                </div>
                <div class="ma-stat-value">{{ $monthlyPermissionTotal }}</div>
            </div>
        </div>
    </div>

    {{-- Corporate Approval Window Banner --}}
    @if(! $canApproveMonth)
        <div class="alert border-0 shadow-sm mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2"
             style="background:#fffbeb;border-left:4px solid #d97706 !important;border-radius:14px;">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-warning-subtle text-warning-emphasis flex-shrink-0" style="width:40px;height:40px;">
                    <i class="bi bi-lock-fill fs-5"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark small">Month-End Approval Locked</div>
                    <div class="text-muted small">
                        {{ $monthCarbon->format('F Y') }} is still in progress. Two-step approval (Branch Admin &rarr; Super Admin) opens on <strong>{{ $approvalOpensDate }}</strong>.
                    </div>
                </div>
            </div>
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-2">
                Opens {{ $approvalOpensDate }}
            </span>
        </div>
    @else
        <div class="alert border-0 shadow-sm mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2"
             style="background:#f0fdf4;border-left:4px solid #16a34a !important;border-radius:14px;">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-success-subtle text-success flex-shrink-0" style="width:40px;height:40px;">
                    <i class="bi bi-shield-check fs-5"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark small">Approval Window Open &middot; {{ $monthCarbon->format('F Y') }}</div>
                    <div class="text-muted small">
                        Step 1: Branch Admin enters Paid Leave days &amp; approves &nbsp;&rarr;&nbsp; Step 2: Super Admin finalizes, deducts Paid Leave balance &amp; locks LOP for Payslips.
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-2">Pending: {{ $pendingCount }}</span>
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3 py-2">Branch Approved: {{ $branchApprovedCount }}</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2">Final Approved: {{ $finalApprovedCount }}</span>
            </div>
        </div>
    @endif

    <div class="card ma-table-card">
        <div class="card-header ma-table-heading d-flex justify-content-between align-items-center">
            <div>
                <div class="fw-bold text-dark"><i class="bi bi-table me-2 text-success"></i>Monthly Attendance &amp; Leave Approval</div>
                <div class="small text-muted mt-1">{{ $records->count() }} employees &middot; {{ $monthCarbon->format('F Y') }} &middot; Total LOP: <strong class="text-danger">{{ number_format($monthlyLopTotal, fmod($monthlyLopTotal, 1) == 0 ? 0 : 1) }}</strong> days</div>
            </div>
            <span class="badge bg-light text-secondary border rounded-pill px-3 py-2">{{ $monthCarbon->format('M Y') }}</span>
        </div>

        <div class="table-responsive">
            <table class="table ma-attendance-table table-hover align-middle mb-0" style="min-width:1180px;">
                <thead>
                    <tr class="text-uppercase small fw-bold">
                        <th>Employee</th>
                        <th class="text-center text-success">Present</th>
                        <th class="text-center text-danger">Absent</th>
                        <th class="text-center text-warning">Perm.</th>
                        <th class="text-center text-primary">Work Hrs</th>
                        <th class="text-center">PL Balance</th>
                        <th class="text-center" style="width:140px;">Approved PL</th>
                        <th class="text-center text-danger">LOP Days</th>
                        <th class="text-center">Approval Status</th>
                        <th class="text-end pe-3" style="width:200px;">Action</th>
                    </tr>
                </thead>
            <tbody>
                @forelse($records as $row)
                    @php
                        $det = $detailsByEmployee[$row->employee_id] ?? [
                            'monthly_work_hours' => 0,
                            'days' => [],
                        ];
                        $isFinal = $row->isApproved();
                        $isBranchOk = $row->isBranchApproved();
                        $empBalance = $isFinal
                            ? (float) ($row->paid_leave_balance_snapshot ?? ($row->employee?->paid_leave_balance ?? 0))
                            : (float) ($row->employee?->paid_leave_balance ?? 0);
                        $empTotal = (float) ($row->employee?->paid_leave_total ?? 18);
                        $maxAllowedPl = min((float) $row->total_absent, (float) ($row->employee?->paid_leave_balance ?? 0));
                        $currentApprovedPl = (float) $row->approved_paid_leave_days;
                        $currentLop = $isFinal || $isBranchOk
                            ? (float) $row->lop_days
                            : max(0.0, (float) $row->total_absent - $currentApprovedPl);
                        $canEditThisRow = $canApproveMonth && ! $isFinal && ($isSuperAdmin || ! $isBranchOk);
                        $formId = 'approve-form-' . $row->id;
                    @endphp
                    <tr class="{{ $isFinal ? 'table-success bg-opacity-10' : '' }}" data-absent="{{ $row->total_absent }}" data-balance="{{ $empBalance }}">
                        <td>
                            <div class="fw-bold text-dark">{{ $row->user_name }}</div>
                            <div class="small text-muted d-flex align-items-center gap-2 flex-wrap">
                                <a href="{{ route('employees.show', $row->employee_id) }}" class="fw-semibold text-success font-monospace text-decoration-none">{{ $row->employee_code }}</a>
                                <span>&middot;</span>
                                <span>{{ $row->branch ?: '—' }}</span>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill fw-bold">
                                {{ fmod($row->total_present, 1) == 0 ? (int)$row->total_present : $row->total_present }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill fw-bold">
                                {{ fmod($row->total_absent, 1) == 0 ? (int)$row->total_absent : $row->total_absent }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded-pill fw-bold">
                                {{ $row->no_of_permission }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="fw-bold text-primary font-monospace small">
                                {{ number_format($det['monthly_work_hours'], 2) }}h
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary px-2 py-0 mt-1 view-daily-hrs-btn ma-daily-hours-btn"
                                    data-name="{{ $row->user_name }}"
                                    data-code="{{ $row->employee_code }}"
                                    data-total-hrs="{{ number_format($det['monthly_work_hours'], 2) }}"
                                    data-days='@json(array_values($det["days"]))'>
                                <i class="bi bi-clock-history me-1"></i>Daily
                            </button>
                        </td>
                        <td class="text-center">
                            <div class="fw-bold text-dark font-monospace">{{ fmod($empBalance, 1) == 0 ? (int)$empBalance : $empBalance }} <span class="text-muted fw-normal small">/ {{ fmod($empTotal, 1) == 0 ? (int)$empTotal : $empTotal }}</span></div>
                            @if($isFinal)
                                <div class="text-success" style="font-size:0.7rem;">After: {{ fmod((float)($row->employee?->paid_leave_balance ?? 0), 1) == 0 ? (int)($row->employee?->paid_leave_balance ?? 0) : ($row->employee?->paid_leave_balance ?? 0) }}</div>
                            @else
                                <div class="text-muted ma-remaining-preview" style="font-size:0.7rem;">After: {{ fmod(max(0, $empBalance - $currentApprovedPl), 1) == 0 ? (int)max(0, $empBalance - $currentApprovedPl) : max(0, $empBalance - $currentApprovedPl) }}</div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($canEditThisRow)
                                <form id="{{ $formId }}" method="POST" action="{{ route('hrm.monthly_attendance.approve', $row) }}">
                                    @csrf
                                    <input type="number"
                                           name="approved_paid_leave_days"
                                           class="form-control form-control-sm text-center font-monospace fw-bold ma-pl-input"
                                           step="0.5"
                                           min="0"
                                           max="{{ $maxAllowedPl }}"
                                           value="{{ fmod($currentApprovedPl, 1) == 0 ? (int)$currentApprovedPl : $currentApprovedPl }}"
                                           style="max-width:96px;margin:0 auto;">
                                    <div class="text-muted" style="font-size:0.68rem;">Max: {{ fmod($maxAllowedPl, 1) == 0 ? (int)$maxAllowedPl : $maxAllowedPl }}</div>
                                </form>
                            @else
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill font-monospace fw-bold">
                                    {{ fmod($currentApprovedPl, 1) == 0 ? (int)$currentApprovedPl : $currentApprovedPl }}
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $currentLop > 0 ? 'bg-danger text-white' : 'bg-success-subtle text-success border border-success-subtle' }} px-2 py-1 rounded-pill font-monospace fw-bold ma-lop-preview">
                                {{ fmod($currentLop, 1) == 0 ? (int)$currentLop : $currentLop }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($isFinal)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                    <i class="bi bi-lock-fill me-1"></i>Approved
                                </span>
                                @if($row->superAdminApprover)
                                    <div class="text-muted mt-1" style="font-size:0.68rem;">{{ $row->superAdminApprover->name }}</div>
                                @endif
                            @elseif($isBranchOk)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1 rounded-pill">
                                    <i class="bi bi-hourglass-split me-1"></i>Branch Approved
                                </span>
                                @if($row->branchApprover)
                                    <div class="text-muted mt-1" style="font-size:0.68rem;">{{ $row->branchApprover->name }}</div>
                                @endif
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded-pill">
                                    <i class="bi bi-clock me-1"></i>Pending
                                </span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @if($isFinal)
                                @if($isSuperAdmin)
                                    <form method="POST" action="{{ route('hrm.monthly_attendance.reopen', $row) }}" class="d-inline" onsubmit="return confirm('Reopen {{ $row->user_name }} ({{ $monthCarbon->format('M Y') }})? Deducted paid leave days will be refunded.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reopen
                                        </button>
                                    </form>
                                @else
                                    <span class="text-success small fw-semibold"><i class="bi bi-check2-all me-1"></i>Locked</span>
                                @endif
                            @elseif(! $canApproveMonth)
                                <span class="badge bg-light text-muted border rounded-pill px-2 py-1"><i class="bi bi-lock me-1"></i>Locked</span>
                            @elseif($isSuperAdmin)
                                <button type="submit" form="{{ $formId }}" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold shadow-xs">
                                    <i class="bi bi-shield-check me-1"></i>Final Approve
                                </button>
                            @elseif(! $isBranchOk)
                                <button type="submit" form="{{ $formId }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold shadow-xs">
                                    <i class="bi bi-check2-circle me-1"></i>Branch Approve
                                </button>
                            @else
                                <span class="text-info small fw-semibold">Awaiting Super Admin</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            No monthly attendance records found for <strong>{{ $monthCarbon->format('F Y') }}</strong>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Daily Work Hours Breakdown Modal -->
<div class="modal fade ma-modal" id="dailyHoursModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom bg-light">
                <div>
                    <h6 class="modal-title fw-bold text-dark mb-0" id="dailyModalTitle">Daily Work Hours</h6>
                    <small class="text-muted" id="dailyModalSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr class="small text-uppercase text-muted">
                                <th class="ps-3">Date</th>
                                <th>Day</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th class="text-end">Daily Work Hrs</th>
                                <th class="text-center">Status</th>
                                <th class="pe-3 text-center">Permission</th>
                            </tr>
                        </thead>
                        <tbody id="dailyHoursModalBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light border-top d-flex justify-content-between">
                <span class="fw-bold text-primary font-monospace" id="dailyModalTotalHrs"></span>
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Live corporate preview for Approved Paid Leave -> LOP & Remaining Balance
    document.querySelectorAll('.ma-pl-input').forEach(input => {
        input.addEventListener('input', function () {
            const tr = this.closest('tr');
            if (!tr) return;
            const absent = parseFloat(tr.dataset.absent || '0');
            const balance = parseFloat(tr.dataset.balance || '0');
            const max = Math.min(absent, balance);
            let val = parseFloat(this.value || '0');
            if (isNaN(val) || val < 0) val = 0;
            if (val > max) {
                val = max;
                this.value = Number.isInteger(val) ? val : val.toFixed(1);
            }
            const lop = Math.max(0, absent - val);
            const rem = Math.max(0, balance - val);
            const lopBadge = tr.querySelector('.ma-lop-preview');
            const remEl = tr.querySelector('.ma-remaining-preview');
            if (lopBadge) {
                lopBadge.textContent = Number.isInteger(lop) ? lop : lop.toFixed(1);
                lopBadge.className = 'badge px-2 py-1 rounded-pill font-monospace fw-bold ma-lop-preview ' +
                    (lop > 0 ? 'bg-danger text-white' : 'bg-success-subtle text-success border border-success-subtle');
            }
            if (remEl) {
                remEl.textContent = 'After: ' + (Number.isInteger(rem) ? rem : rem.toFixed(1));
            }
        });
    });

    const modalEl = document.getElementById('dailyHoursModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);

    document.querySelectorAll('.view-daily-hrs-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const name = this.dataset.name;
            const code = this.dataset.code;
            const totalHrs = this.dataset.totalHrs;
            const days = JSON.parse(this.dataset.days || '[]');

            document.getElementById('dailyModalTitle').textContent = `${name} (${code}) — Daily Work Hours`;
            document.getElementById('dailyModalSubtitle').textContent = `Month: {{ $monthCarbon->format('F Y') }}`;
            document.getElementById('dailyModalTotalHrs').textContent = `Monthly Total Work Hours: ${totalHrs} hrs`;

            const tbody = document.getElementById('dailyHoursModalBody');
            tbody.innerHTML = days.map(d => {
                let statusBadge = `<span class="badge bg-secondary-subtle text-secondary">${d.status}</span>`;
                if (d.status === 'Present') statusBadge = '<span class="badge bg-success-subtle text-success">Present</span>';
                else if (d.status === 'Half-Day') statusBadge = '<span class="badge bg-warning-subtle text-warning-emphasis">Half-Day</span>';
                else if (d.status === 'Leave') statusBadge = '<span class="badge bg-info-subtle text-info-emphasis">Leave</span>';
                else if (d.status === 'Absent') statusBadge = '<span class="badge bg-danger-subtle text-danger">Absent</span>';
                else if (d.is_sunday) statusBadge = '<span class="badge bg-primary-subtle text-primary">Sunday (Paid)</span>';

                const permBadge = d.has_permission
                    ? '<span class="badge bg-warning text-dark">Yes</span>'
                    : '<span class="text-muted">—</span>';

                const autoTag = d.is_auto_checkout
                    ? ' <span class="badge bg-warning-subtle text-warning-emphasis" style="font-size:0.65rem;">Auto</span>'
                    : '';

                return `
                    <tr class="${d.is_sunday ? 'table-light' : ''}">
                        <td class="ps-3 fw-semibold">${d.date}</td>
                        <td class="text-muted small">${d.day_name}</td>
                        <td class="font-monospace small">${d.check_in}</td>
                        <td class="font-monospace small">${d.check_out}${autoTag}</td>
                        <td class="text-end font-monospace fw-bold text-primary">${Number(d.worked_hours).toFixed(2)} hrs</td>
                        <td class="text-center">${statusBadge}</td>
                        <td class="pe-3 text-center">${permBadge}</td>
                    </tr>
                `;
            }).join('');

            modal.show();
        });
    });
});
</script>
@endpush
@endsection
