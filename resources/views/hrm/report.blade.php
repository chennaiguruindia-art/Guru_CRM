@extends('layouts.app')
@section('title', 'HRM Monthly Attendance Report')

@push('styles')
<style>
    #hrm-report-page .hr-report-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        padding: 1.3rem 1.45rem;
        border: 1px solid #dcefe2;
        border-radius: 18px;
        background:
            radial-gradient(circle at 90% 0%, rgba(34, 197, 94, .12), transparent 30%),
            linear-gradient(120deg, #fff 0%, #f5fbf6 100%);
    }
    #hrm-report-page .hr-report-eyebrow {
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
    #hrm-report-page .hr-report-hero h1 {
        margin: 0;
        color: #14251a;
        font-size: clamp(1.3rem, 2vw, 1.7rem);
        font-weight: 750;
        letter-spacing: -.04em;
    }
    #hrm-report-page .hr-report-hero p { margin: .4rem 0 0; color: #64746a; font-size: .84rem; }
    #hrm-report-page .hr-report-hero > a { min-height: 39px; border-radius: 10px; }
    #hrm-report-page .hr-report-filter,
    #hrm-report-page .hr-report-table-card {
        border: 1px solid #e6ece8 !important;
        border-radius: 15px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .04) !important;
    }
    #hrm-report-page .hr-report-filter .card-body { padding: 1rem 1.15rem; }
    #hrm-report-page .hr-report-filter-title {
        display: flex;
        align-items: center;
        gap: .6rem;
        margin-bottom: .7rem;
        color: #33423a;
        font-size: .82rem;
        font-weight: 700;
    }
    #hrm-report-page .hr-report-filter-title i {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        color: #15803d;
        background: #edf8f0;
    }
    #hrm-report-page .hr-report-filters { gap: .6rem !important; }
    #hrm-report-page .hr-report-filters .form-select,
    #hrm-report-page .hr-report-filters .form-control {
        min-height: 39px;
        border-radius: 10px;
    }
    #hrm-report-page .hr-report-filters select { width: 205px; }
    #hrm-report-page .hr-report-filters input[type="month"] { width: 185px; }
    #hrm-report-page .hr-report-table-card { overflow: hidden; }
    #hrm-report-page .hr-report-table-heading {
        min-height: 68px;
        padding: .9rem 1.15rem;
        background: #fff;
    }
    #hrm-report-page .hr-report-table { min-width: 930px; }
    #hrm-report-page .hr-report-table thead th {
        padding-top: .8rem;
        padding-bottom: .8rem;
        color: #718078;
        background: #f8faf8;
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .07em;
        white-space: nowrap;
    }
    #hrm-report-page .hr-report-table tbody td { padding-top: .85rem; padding-bottom: .85rem; }
    #hrm-report-page .hr-report-table tbody tr { transition: background .15s ease; }
    #hrm-report-page .hr-report-table tbody tr:hover { background: #f8fbf8; }
    #hrm-report-page .hr-report-rate { width: 92px; margin-left: auto; }
    #hrm-report-page .hr-report-rate .progress { height: 5px; background: #edf1ee; }
    @media (max-width: 767.98px) {
        #hrm-report-page .hr-report-hero { align-items: flex-start; flex-direction: column; padding: 1.1rem; }
        #hrm-report-page .hr-report-hero > a { width: 100%; }
        #hrm-report-page .hr-report-filter .card-body { padding: .9rem; }
        #hrm-report-page .hr-report-filters > * { width: 100%; }
        #hrm-report-page .hr-report-filters select,
        #hrm-report-page .hr-report-filters input[type="month"] { width: 100%; }
        #hrm-report-page .hr-report-table-heading { align-items: flex-start !important; flex-direction: column; }
    }
</style>
@endpush

@section('content')
<div id="hrm-report-page">
    <div class="hr-report-hero mb-4">
        <div>
            <div class="hr-report-eyebrow"><i class="bi bi-file-earmark-bar-graph-fill"></i> HRM / Reports</div>
            <h1>Monthly Attendance Report</h1>
            <p>
                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ auth()->user()->branchLabel() }}</span>
                <span class="mx-1">·</span><strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</strong>
                <span class="mx-1">·</span>Attendance summary by employee
            </p>
        </div>
        <a href="{{ route('hrm.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to HRM
        </a>
    </div>

    <div class="card hr-report-filter mb-4">
        <div class="card-body">
            <div class="hr-report-filter-title">
                <i class="bi bi-sliders"></i>
                <span>Choose report period and branch</span>
            </div>
            <form method="GET" action="{{ route('hrm.report') }}" class="hr-report-filters d-flex align-items-center flex-wrap">
            @if(auth()->user()->canSeeAllBranches() && $branches->isNotEmpty())
                <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            @endif
            <input type="month" name="month" class="form-control form-control-sm" value="{{ $selectedMonth }}" onchange="this.form.submit()">
            </form>
        </div>
    </div>

<div class="card hr-report-table-card">
    <div class="card-header hr-report-table-heading d-flex justify-content-between align-items-center">
        <div>
            <div class="fw-bold text-dark"><i class="bi bi-clipboard-data me-2 text-success"></i>Attendance Summary</div>
            <div class="small text-muted mt-1">{{ $employees->count() }} employees · {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</div>
        </div>
        <span class="badge bg-light text-secondary border rounded-pill px-3 py-2">{{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('M Y') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table hr-report-table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Emp Code</th>
                    <th>Staff Name</th>
                    <th>Designation & Dept</th>
                    <th>Branch</th>
                    <th class="text-center text-success">Present Days</th>
                    <th class="text-center text-warning">Half-Days</th>
                    <th class="text-center text-danger">Absent Days</th>
                    <th class="text-center text-info">Leaves</th>
                    <th class="text-end">Attendance Rate</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                    @php
                        $records = $attendances->get($emp->id) ?? collect();
                        $present = $records->where('status', 'Present')->count();
                        $half = $records->where('status', 'Half-Day')->count();
                        $absent = $records->where('status', 'Absent')->count();
                        $leave = $records->where('status', 'Leave')->count();
                        $totalMarked = $present + $half + $absent + $leave;
                        $rate = $totalMarked > 0 ? round((($present + ($half * 0.5)) / $totalMarked) * 100) : 0;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('employees.show', $emp) }}" class="fw-semibold text-success text-decoration-none font-monospace">
                                {{ $emp->employee_code }}
                            </a>
                        </td>
                        <td class="fw-bold text-dark">{{ $emp->name }}</td>
                        <td>
                            <div>{{ $emp->designation }}</div>
                            <span class="badge bg-light text-dark border">{{ $emp->department }}</span>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $emp->branch?->name }}</span></td>
                        <td class="text-center fw-bold text-success">{{ $present }}</td>
                        <td class="text-center fw-bold text-warning">{{ $half }}</td>
                        <td class="text-center fw-bold text-danger">{{ $absent }}</td>
                        <td class="text-center fw-bold text-info">{{ $leave }}</td>
                        <td class="text-end">
                            <div class="hr-report-rate">
                                <div class="d-flex justify-content-end">
                                    <span class="badge {{ $rate >= 80 ? 'bg-success' : ($rate >= 50 ? 'bg-warning text-dark' : 'bg-danger') }} px-2 py-1">{{ $rate }}%</span>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar {{ $rate >= 80 ? 'bg-success' : ($rate >= 50 ? 'bg-warning' : 'bg-danger') }}"
                                         role="progressbar"
                                         style="width: {{ $rate }}%;"
                                         aria-valuenow="{{ $rate }}"
                                         aria-valuemin="0"
                                         aria-valuemax="100"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            No active staff found for this period.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
@endsection
