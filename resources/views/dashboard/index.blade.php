@extends('layouts.app')

@section('title', 'Executive Dashboard')

@push('styles')
<style>
    #dashboard-page .dashboard-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        padding: 1.5rem 1.65rem;
        margin-bottom: 1.25rem;
        border: 1px solid #dcefe2;
        border-radius: 20px;
        background:
            radial-gradient(circle at 88% 0%, rgba(34, 197, 94, .12), transparent 28%),
            linear-gradient(120deg, #fff 0%, #f5fbf6 100%);
    }
    #dashboard-page .dashboard-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        margin-bottom: .45rem;
        color: #15803d;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
    #dashboard-page .dashboard-hero h1 {
        margin: 0;
        color: #14251a;
        font-size: clamp(1.35rem, 2vw, 1.8rem);
        font-weight: 750;
        letter-spacing: -.04em;
    }
    #dashboard-page .dashboard-hero p {
        margin: .35rem 0 0;
        color: #64746a;
        font-size: .88rem;
    }
    #dashboard-page .dashboard-actions { position: relative; z-index: 1; }
    #dashboard-page .dashboard-actions .btn {
        min-height: 40px;
        border-radius: 10px;
    }
    #dashboard-page .dashboard-filter-card {
        margin-bottom: 1.25rem;
        border: 1px solid #e6ece8 !important;
        border-radius: 16px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .035) !important;
    }
    #dashboard-page .dashboard-filter-card .card-body { padding: 1rem 1.15rem; }
    #dashboard-page .dashboard-filter-heading {
        display: flex;
        align-items: center;
        gap: .65rem;
        margin-bottom: .75rem;
        color: #33423a;
        font-size: .83rem;
        font-weight: 700;
    }
    #dashboard-page .dashboard-filter-heading i {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        color: #15803d;
        background: #edf8f0;
    }
    #dashboard-page .dashboard-filters { gap: .6rem !important; }
    #dashboard-page .dashboard-filter-control {
        min-height: 38px;
        padding: .35rem .7rem;
        border: 1px solid #e5ebe7;
        border-radius: 10px;
        background: #f9fbf9;
    }
    #dashboard-page .dashboard-filter-control select { min-width: 130px; }
    #dashboard-page .dashboard-filter-control .form-select:focus { box-shadow: none; }
    #dashboard-page .dashboard-filter-card .input-group { max-width: 205px; }
    #dashboard-page .dashboard-filter-card .input-group-text,
    #dashboard-page .dashboard-filter-card .form-control {
        min-height: 38px;
        border-color: #e5ebe7;
    }
    #dashboard-page .dashboard-filter-card .input-group-text { background: #f9fbf9; }
    #dashboard-page .dashboard-filter-card .form-control { border-radius: 0 10px 10px 0; }
    #dashboard-page .dashboard-active-filters { margin-left: auto; }
    #dashboard-page .todo-card {
        border: 1px solid #e7ece9 !important;
        border-radius: 16px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .035) !important;
    }
    #dashboard-page .todo-card > .d-flex {
        min-height: 62px;
        padding-inline: 1.25rem !important;
        background: #fff;
    }
    #dashboard-page .todo-card .p-3 { padding: 1rem 1.15rem !important; }
    #dashboard-page .todo-empty {
        display: grid;
        grid-template-columns: 42px auto;
        column-gap: .8rem;
        padding: .85rem 1rem;
        text-align: left;
    }
    #dashboard-page .todo-empty i {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        margin: 0;
        grid-column: 1;
        grid-row: 1 / 3;
        border-radius: 12px;
        background: #ecfdf3;
        font-size: 1.2rem;
    }
    #dashboard-page .todo-empty > div { grid-column: 2; grid-row: 1; align-self: end; }
    #dashboard-page .todo-empty small { display: block; grid-column: 2; grid-row: 2; margin-top: .15rem; }
    @media (min-width: 1200px) {
        #dashboard-page .dashboard-kpi-grid > .col-xl-2 { width: 25%; }
    }
    #dashboard-page .dashboard-chart-row > div > .card {
        border: 1px solid #e7ece9 !important;
        border-radius: 16px !important;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .035) !important;
        overflow: hidden;
    }
    #dashboard-page .card-kpi {
        min-height: 142px;
        border-radius: 15px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
    }
    #dashboard-page .card-kpi .card-kpi-label {
        color: #68766d;
        font-size: .8rem;
        font-weight: 600;
    }
    #dashboard-page .card-kpi h3,
    #dashboard-page .card-kpi h4,
    #dashboard-page .card-kpi h5 {
        font-size: 1.55rem;
        letter-spacing: -.04em;
    }
    #dashboard-page .card-kpi h4,
    #dashboard-page .card-kpi h5 { font-size: 1.3rem; }
    #dashboard-page .kpi-icon-box { width: 42px; height: 42px; border-radius: 12px; font-size: 1.2rem; }
    #dashboard-page .dashboard-chart-row .card-header {
        min-height: 58px;
        padding: .85rem 1rem !important;
        border-radius: 16px 16px 0 0;
    }
    #dashboard-page .dashboard-chart-row .card-body { padding: 1rem !important; }
    @media (max-width: 767.98px) {
        #dashboard-page .dashboard-hero { align-items: flex-start; flex-direction: column; padding: 1.15rem; }
        #dashboard-page .dashboard-actions { width: 100%; }
        #dashboard-page .dashboard-actions .btn { flex: 1; }
        #dashboard-page .dashboard-filter-card .card-body { padding: .9rem; }
        #dashboard-page .dashboard-filter-heading { margin-bottom: .6rem; }
        #dashboard-page .dashboard-active-filters { display: none !important; }
        #dashboard-page .card-kpi { min-height: 128px; padding: .8rem !important; }
        #dashboard-page .card-kpi h3 { font-size: 1.35rem; }
        #dashboard-page .card-kpi h4,
        #dashboard-page .card-kpi h5 { font-size: 1.05rem; }
    }
    @media (min-width: 768px) and (max-width: 1199.98px) {
        #dashboard-page .dashboard-kpi-grid > .col-xl-2 { width: 33.333333%; }
    }
    @media (max-width: 767.98px) {
        #dashboard-page .dashboard-kpi-grid > .col-xl-2 { width: 50%; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0" id="dashboard-page">
    <!-- Top Action Bar -->
    <div class="dashboard-hero">
        <div>
            <div class="dashboard-eyebrow"><i class="bi bi-flower1"></i> Operations Center</div>
            <h1>Horticulture Operations Dashboard</h1>
            <p>Live overview of visits, projects, nursery inventory and maintenance contracts.</p>
        </div>
        <div class="dashboard-actions d-flex align-items-center gap-2">
            <button id="refresh-stats-btn" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Refresh data</span>
            </button>
            <div class="dropdown">
                <button class="btn btn-success btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-plus-lg me-1"></i> Quick Create
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li><a class="dropdown-item py-2" href="{{ Route::has('leads.create') ? route('leads.create') : '#' }}"><i class="bi bi-funnel text-success me-2"></i> New Visit</a></li>
                    <li><a class="dropdown-item py-2" href="{{ Route::has('customers.create') ? route('customers.create') : '#' }}"><i class="bi bi-people text-primary me-2"></i> New Client</a></li>
                    @if(auth()->user()->hasPermission('employees.create'))
                        <li><a class="dropdown-item py-2" href="{{ route('employees.create') }}"><i class="bi bi-person-plus text-success me-2"></i> Add Employee</a></li>
                    @endif
                    @if(auth()->user()->hasPermission('attendance.view'))
                        <li><a class="dropdown-item py-2" href="{{ route('attendance.index') }}"><i class="bi bi-calendar-check text-info me-2"></i> Staff Attendance</a></li>
                    @endif
                    <li><a class="dropdown-item py-2" href="{{ Route::has('quotations.create') ? route('quotations.create') : '#' }}"><i class="bi bi-file-earmark-plus text-info me-2"></i> Create Quotation</a></li>
                    <li><a class="dropdown-item py-2" href="{{ Route::has('settings.index') ? route('settings.index') : '#' }}"><i class="bi bi-gear text-secondary me-2"></i> Global Settings</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="card dashboard-filter-card">
        <div class="card-body">
            <div class="dashboard-filter-heading">
                <i class="bi bi-sliders"></i>
                <span>View dashboard by</span>
            </div>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <form method="GET" action="{{ route('dashboard') }}" id="dashboard-filter-form" class="dashboard-filters d-flex align-items-center flex-wrap">
                @if(isset($branches) && $branches->isNotEmpty())
                    <div class="dashboard-filter-control d-flex align-items-center">
                        <i class="bi bi-building text-muted me-2 small"></i>
                        <select name="branch_id" class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark shadow-none p-0 pe-4" style="cursor: pointer;" onchange="this.form.submit()">
                            <option value="">All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ (string)($selectedBranchId ?? '') === (string)$b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="dashboard-filter-control d-flex align-items-center">
                    <i class="bi bi-clock-history text-muted me-2 small"></i>
                    <select name="period" id="filter-period-select" class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark shadow-none p-0 pe-4" style="cursor: pointer;" onchange="handlePeriodChange(this.value)">
                        <option value="all" {{ ($period ?? 'all') === 'all' ? 'selected' : '' }}>All Time</option>
                        <option value="today" {{ ($period ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="week" {{ ($period ?? '') === 'week' ? 'selected' : '' }}>This Week</option>
                        <option value="month" {{ ($period ?? '') === 'month' ? 'selected' : '' }}>This Month</option>
                        <option value="date" {{ ($period ?? '') === 'date' ? 'selected' : '' }}>Specific Date</option>
                        <option value="custom_month" {{ ($period ?? '') === 'custom_month' ? 'selected' : '' }}>Specific Month</option>
                    </select>
                </div>

                <div id="date-input-col" style="{{ ($period ?? '') === 'date' ? '' : 'display: none;' }}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 rounded-start-pill"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" name="date" class="form-control form-control-sm rounded-end-pill" value="{{ $selectedDate ?? now()->toDateString() }}" onchange="this.form.submit()">
                    </div>
                </div>

                <div id="month-input-col" style="{{ ($period ?? '') === 'custom_month' ? '' : 'display: none;' }}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 rounded-start-pill"><i class="bi bi-calendar-month"></i></span>
                        <input type="month" name="month" class="form-control form-control-sm rounded-end-pill" value="{{ $selectedMonth ?? now()->format('Y-m') }}" onchange="this.form.submit()">
                    </div>
                </div>

                @if(($selectedBranchId ?? null) || ($period ?? 'all') !== 'all')
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm text-nowrap d-inline-flex align-items-center gap-1" title="Reset all filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                @endif
            </form>

            @if(($selectedBranchId ?? null) || ($period ?? 'all') !== 'all')
                <div class="dashboard-active-filters d-none d-lg-flex align-items-center gap-2 text-nowrap">
                    @if($selectedBranchId ?? null)
                        @php $activeBranch = $branches->firstWhere('id', $selectedBranchId); @endphp
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1">
                            <i class="bi bi-geo-alt me-1"></i>{{ $activeBranch?->name ?? 'Branch #' . $selectedBranchId }}
                        </span>
                    @else
                        <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1">All Branches</span>
                    @endif
                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2.5 py-1">
                        <i class="bi bi-calendar-event me-1"></i>
                        @if(($period ?? '') === 'today') Today
                        @elseif(($period ?? '') === 'week') This Week
                        @elseif(($period ?? '') === 'month') This Month
                        @elseif(($period ?? '') === 'date') Date: {{ \Carbon\Carbon::parse($selectedDate ?? now())->format('d M Y') }}
                        @elseif(($period ?? '') === 'custom_month') Month: {{ \Carbon\Carbon::parse(($selectedMonth ?? now()->format('Y-m')) . '-01')->format('F Y') }}
                        @else All Time
                        @endif
                    </span>
                </div>
            @endif
            </div>
        </div>
    </div>

    <script>
    function handlePeriodChange(val) {
        const dateCol = document.getElementById('date-input-col');
        const monthCol = document.getElementById('month-input-col');
        if (val === 'date') {
            dateCol.style.display = '';
            monthCol.style.display = 'none';
        } else if (val === 'custom_month') {
            dateCol.style.display = 'none';
            monthCol.style.display = '';
        } else {
            dateCol.style.display = 'none';
            monthCol.style.display = 'none';
            document.getElementById('dashboard-filter-form').submit();
        }
    }
    </script>

    <!-- Needs Your Attention -->
    <div id="todo" class="card border-0 shadow-sm mb-4 todo-card">
        <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="todo-heading-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                <h6 class="mb-0 fw-bold">Needs Your Attention</h6>
                <span class="badge bg-success-subtle text-success" id="todo-count">{{ count($todo) }}</span>
            </div>
            <small class="text-muted"><i class="bi bi-arrow-down-up me-1"></i>Most urgent first</small>
        </div>

        <div class="p-3">
            <div class="row g-2" id="todo-list">
                @forelse($todo as $item)
                    <div class="col-12 col-md-6 col-xl-4">
                        <a href="{{ $item['url'] }}" class="todo-item severity-{{ $item['severity'] }}">
                            <span class="todo-icon sev-{{ $item['severity'] }}"><i class="bi {{ $item['icon'] }}"></i></span>
                            <span class="todo-body">
                                <span class="todo-title">{{ $item['title'] }}</span>
                                <span class="todo-meta">{{ $item['meta'] }}</span>
                                <span class="todo-label sev-text-{{ $item['severity'] }}">{{ $item['label'] }}</span>
                            </span>
                            <i class="bi bi-arrow-right todo-go"></i>
                        </a>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="todo-empty">
                            <i class="bi bi-check2-circle"></i>
                            <div class="fw-semibold text-dark">Nothing needs attention</div>
                            <small>Overdue invoices, due visits and tasks will appear here automatically.</small>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- KPI Cards Grid -->
    <div class="row g-3 mb-4 dashboard-kpi-grid">
        <!-- 1. Total Visits -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Total Visits</span>
                    <div class="kpi-icon-box bg-soft-primary"><i class="bi bi-funnel"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-dark" id="kpi-total_leads">{{ number_format($metrics['total_leads']) }}</h3>
                <small class="text-muted mt-1" style="font-size: 0.75rem;">All logged visits</small>
            </div>
        </div>

        <!-- 2. New Visits -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">New Visits</span>
                    <div class="kpi-icon-box bg-soft-info"><i class="bi bi-star"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-dark" id="kpi-new_leads">{{ number_format($metrics['new_leads']) }}</h3>
                <small class="text-info mt-1" style="font-size: 0.75rem;">Awaiting first contact</small>
            </div>
        </div>

        <!-- 3. Converted Visits -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Converted</span>
                    <div class="kpi-icon-box bg-soft-success"><i class="bi bi-check2-circle"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-success" id="kpi-converted_leads">{{ number_format($metrics['converted_leads']) }}</h3>
                <small class="text-success mt-1" style="font-size: 0.75rem;">Converted to clients</small>
            </div>
        </div>

        <!-- 4. Total Clients -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Clients</span>
                    <div class="kpi-icon-box bg-soft-forest"><i class="bi bi-people"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-dark" id="kpi-total_customers">{{ number_format($metrics['total_customers']) }}</h3>
                <small class="text-muted mt-1" style="font-size: 0.75rem;">Active client accounts</small>
            </div>
        </div>

        <!-- 5. Active Projects -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Active Projects</span>
                    <div class="kpi-icon-box bg-soft-warning"><i class="bi bi-kanban"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-warning" id="kpi-active_projects">{{ number_format($metrics['active_projects']) }}</h3>
                <small class="text-muted mt-1" style="font-size: 0.75rem;">In landscaping execution</small>
            </div>
        </div>

        <!-- 6. Completed Projects -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Completed</span>
                    <div class="kpi-icon-box bg-soft-success"><i class="bi bi-trophy"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-success" id="kpi-completed_projects">{{ number_format($metrics['completed_projects']) }}</h3>
                <small class="text-muted mt-1" style="font-size: 0.75rem;">Delivered projects</small>
            </div>
        </div>

        <!-- 7. Pending Quotations -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Pending Quotes</span>
                    <div class="kpi-icon-box bg-soft-warning"><i class="bi bi-file-earmark-text"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-dark" id="kpi-pending_quotations">{{ number_format($metrics['pending_quotations']) }}</h3>
                <small class="text-warning mt-1" style="font-size: 0.75rem;">Under review</small>
            </div>
        </div>

        <!-- 8. Approved Quotations -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Approved Quotes</span>
                    <div class="kpi-icon-box bg-soft-success"><i class="bi bi-check-all"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-success" id="kpi-approved_quotations">{{ number_format($metrics['approved_quotations']) }}</h3>
                <small class="text-success mt-1" style="font-size: 0.75rem;">Ready for Work Order</small>
            </div>
        </div>

        <!-- 9. Active AMC -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Active AMC</span>
                    <div class="kpi-icon-box bg-soft-forest"><i class="bi bi-shield-check"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-dark" id="kpi-active_amc">{{ number_format($metrics['active_amc']) }}</h3>
                <small class="text-muted mt-1" style="font-size: 0.75rem;">Garden maintenance contracts</small>
            </div>
        </div>

        <!-- 10. Pending Invoices -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Pending Invoices</span>
                    <div class="kpi-icon-box bg-soft-danger"><i class="bi bi-receipt"></i></div>
                </div>
                <h3 class="fw-bold mb-0 text-danger" id="kpi-pending_invoices">{{ number_format($metrics['pending_invoices']) }}</h3>
                <small class="text-danger mt-1" style="font-size: 0.75rem;">Unpaid billings</small>
            </div>
        </div>

        <!-- 11. Paid Amount -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Collections</span>
                    <div class="kpi-icon-box bg-soft-success"><i class="bi bi-cash"></i></div>
                </div>
                <h4 class="fw-bold mb-0 text-success" id="kpi-paid_amount">₹{{ number_format($metrics['paid_amount'], 2) }}</h4>
                <small class="text-muted mt-1" style="font-size: 0.75rem;">Total paid collections</small>
            </div>
        </div>

        <!-- 12. Pending & Overdue Amount -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-kpi p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Pending / Overdue</span>
                    <div class="kpi-icon-box bg-soft-danger"><i class="bi bi-exclamation-octagon"></i></div>
                </div>
                <h5 class="fw-bold mb-0 text-danger" id="kpi-pending_amount">₹{{ number_format($metrics['pending_amount']) }}</h5>
                <small class="text-danger mt-1" style="font-size: 0.75rem;">Overdue: ₹{{ number_format($metrics['overdue_amount']) }}</small>
            </div>
        </div>
    </div>

    <!-- Charts Row 1: Visits Analytics & Pipeline -->
    <div class="row g-4 mb-4 dashboard-chart-row">
        <!-- 1. Visits by Source -->
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-pie-chart text-success me-2"></i> Visits by Source
                    </h6>
                    <span class="badge bg-light text-muted">All Time</span>
                </div>
                <div class="card-body p-3">
                    <div style="height: 240px;">
                        <canvas id="chartLeadsSource"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Visits by Status -->
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-bar-chart text-primary me-2"></i> Visits by Status
                    </h6>
                    <span class="badge bg-light text-muted">Active Pipeline</span>
                </div>
                <div class="card-body p-3">
                    <div style="height: 240px;">
                        <canvas id="chartLeadsStatus"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Sales Pipeline Funnel -->
        <div class="col-12 col-md-12 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-funnel-fill text-warning me-2"></i> Sales Pipeline Conversion
                    </h6>
                    <span class="badge bg-light text-muted">Conversion Funnel</span>
                </div>
                <div class="card-body p-3">
                    <div style="height: 240px;">
                        <canvas id="chartSalesPipeline"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2: Revenue, Quotations, and Projects -->
    <div class="row g-4 mb-4 dashboard-chart-row">
        <!-- 4. Monthly Quotation Value -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-graph-up text-accent me-2" style="color: #0ea5e9;"></i> Monthly Quotation Trend
                    </h6>
                    <span class="badge bg-soft-success text-success">Last 6 Months</span>
                </div>
                <div class="card-body p-3">
                    <div style="height: 260px;">
                        <canvas id="chartMonthlyQuotation"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Monthly Revenue vs Expenses -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-cash-coin text-success me-2"></i> Monthly Revenue vs Expenses
                    </h6>
                    <span class="badge bg-light text-muted">Cash Flow (₹)</span>
                </div>
                <div class="card-body p-3">
                    <div style="height: 260px;">
                        <canvas id="chartMonthlyRevenue"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 3: Operations & Payments Aging -->
    <div class="row g-4 mb-4 dashboard-chart-row">
        <!-- 6. Project Status -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-diagram-3 text-info me-2"></i> Landscaping Projects Status
                    </h6>
                </div>
                <div class="card-body p-3">
                    <div style="height: 230px;">
                        <canvas id="chartProjectStatus"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. AMC Status -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-calendar2-check text-success me-2"></i> AMC Contracts Status
                    </h6>
                </div>
                <div class="card-body p-3">
                    <div style="height: 230px;">
                        <canvas id="chartAmcStatus"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 8. Pending Payments Aging -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-semibold text-dark">
                        <i class="bi bi-hourglass-split text-danger me-2"></i> Receivables Aging (₹)
                    </h6>
                </div>
                <div class="card-body p-3">
                    <div style="height: 230px;">
                        <canvas id="chartPendingAging"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
