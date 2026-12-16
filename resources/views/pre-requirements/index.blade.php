@extends('layouts.app')
@section('title', 'Pre-Requirements')

@push('styles')
<style>
    .pr-page-header {
        padding: 1.35rem 1.5rem;
        border: 1px solid rgba(22, 163, 74, 0.12);
        border-radius: 18px;
        background:
            radial-gradient(circle at 92% 15%, rgba(22, 163, 74, 0.11), transparent 28%),
            linear-gradient(135deg, #fff 0%, #f8fcf9 100%);
    }
    .pr-page-icon {
        width: 44px;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        color: #fff;
        background: linear-gradient(135deg, #22c55e, #15803d);
        box-shadow: 0 8px 18px rgba(22, 163, 74, 0.18);
        font-size: 1.15rem;
    }
    .pr-add-btn {
        min-height: 42px;
        padding-inline: 1rem;
        border-radius: 11px;
        box-shadow: 0 8px 18px rgba(22, 163, 74, 0.14);
    }
    .pr-branch-bar {
        padding: 0.65rem;
        border: 1px solid var(--hort-border);
        border-radius: 14px;
        background: #fff;
    }
    .pr-branch-bar .btn {
        border: 0;
        border-radius: 9px;
    }
    .pr-summary-card {
        position: relative;
        overflow: hidden;
        border: 1px solid var(--hort-border) !important;
        border-radius: 16px !important;
    }
    .pr-summary-card::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: var(--pr-accent);
    }
    .pr-summary-card .card-body { min-height: 128px; }
    .pr-summary-icon {
        width: 48px;
        height: 48px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        border-radius: 13px;
        background: var(--pr-soft);
        color: var(--pr-accent);
    }
    .pr-filter-card {
        border-radius: 16px !important;
        background: #fff;
    }
    .pr-filter-card .form-control,
    .pr-filter-card .form-select {
        min-height: 38px;
        border-radius: 9px;
    }
    .pr-table-card {
        border-radius: 16px !important;
        overflow: hidden;
    }
    .pr-table-toolbar {
        min-height: 62px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.9rem 1.1rem;
        border-bottom: 1px solid var(--hort-border);
        background: #fff;
    }
    .pr-count-pill {
        min-width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: var(--hort-primary-light);
        color: var(--hort-primary-dark);
        font-size: 0.78rem;
        font-weight: 700;
    }
    .pr-table-card .table-crm tbody td {
        padding-top: 1rem;
        padding-bottom: 1rem;
    }
    .pr-row-title {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
    }
    .pr-row-dot {
        width: 8px;
        height: 8px;
        margin-top: 0.38rem;
        flex: 0 0 auto;
        border-radius: 50%;
        background: #94a3b8;
        box-shadow: 0 0 0 4px #f1f5f9;
    }
    .pr-row-dot.approved { background: #22c55e; box-shadow: 0 0 0 4px #dcfce7; }
    .pr-row-dot.cancelled { background: #ef4444; box-shadow: 0 0 0 4px #fee2e2; }
    .pr-row-dot.pending { background: #f59e0b; box-shadow: 0 0 0 4px #fef3c7; }
    .pr-action-group {
        display: inline-flex;
        justify-content: flex-end;
        gap: 0.35rem;
    }
    .pr-action-group .btn { min-width: 34px; }
    .pr-modal .modal-content { border: 0; }
    .pr-modal .form-control,
    .pr-modal .form-select {
        min-height: 44px;
        border-radius: 10px;
    }
    @media (max-width: 767.98px) {
        .pr-page-header { padding: 1rem; }
        .pr-page-icon { width: 40px; height: 40px; }
        .pr-add-btn { width: 100%; }
        .pr-summary-card .card-body { min-height: 112px; }
        .pr-table-toolbar { align-items: flex-start; }
        .pr-action-group { white-space: nowrap; }
    }
</style>
@endpush

@section('content')
<div class="pr-page-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="pr-page-icon"><i class="bi bi-clipboard-check"></i></span>
        <div>
            <h4 class="fw-bold mb-1 text-dark">Pre-Requirements</h4>
            <p class="text-muted small mb-0">Daily requirement requests, approval status and payment proof.</p>
        </div>
    </div>
    @if(auth()->user()?->hasPermission('pre_requirements.create'))
        <button type="button" class="btn btn-success pr-add-btn" data-bs-toggle="modal" data-bs-target="#addPreRequirementModal">
            <i class="bi bi-plus-lg me-1"></i> Add Daily Requirement
        </button>
    @endif
</div>

@if($isSuperAdmin && $branches->isNotEmpty())
<div class="pr-branch-bar d-flex flex-wrap align-items-center gap-1 mb-3">
    <span class="small fw-semibold text-muted px-2"><i class="bi bi-building me-1"></i>Branch</span>
    <a href="{{ route('pre-requirements.index', request()->except(['branch_id', 'page'])) }}"
       class="btn btn-sm {{ !$selectedBranchId ? 'btn-success' : 'btn-light text-muted' }}">
        All Branches
    </a>
    @foreach($branches as $branch)
        <a href="{{ route('pre-requirements.index', array_merge(request()->except('page'), ['branch_id' => $branch->id])) }}"
           class="btn btn-sm {{ (int) $selectedBranchId === $branch->id ? 'btn-success' : 'btn-light text-muted' }}">
            {{ $branch->name }}
        </a>
    @endforeach
</div>
@endif

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card pr-summary-card h-100" style="--pr-accent:#0ea5e9;--pr-soft:#e0f2fe;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Expected Cost</div>
                    <div class="fs-4 fw-bold text-primary mt-1">₹{{ number_format((float) $summary['total_expected'], 2) }}</div>
                    <div class="small text-muted">Pending + Approved expected</div>
                </div>
                <div class="pr-summary-icon">
                    <i class="bi bi-calculator fs-5"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card pr-summary-card h-100" style="--pr-accent:#f59e0b;--pr-soft:#fef3c7;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Pending Requests</div>
                    <div class="fs-4 fw-bold text-warning mt-1">₹{{ number_format((float) $summary['pending_total'], 2) }}</div>
                    <div class="small text-muted">{{ $summary['pending_count'] }} {{ Str::plural('item', $summary['pending_count']) }} awaiting approval</div>
                </div>
                <div class="pr-summary-icon">
                    <i class="bi bi-hourglass-split fs-5"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card pr-summary-card h-100" style="--pr-accent:#16a34a;--pr-soft:#dcfce7;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Paid Amount</div>
                    <div class="fs-4 fw-bold text-success mt-1">₹{{ number_format((float) $summary['approved_total'], 2) }}</div>
                    <div class="small text-muted">
                        {{ $summary['approved_count'] }} approved
                        @if((float) $summary['difference_total'] > 0)
                            · <span class="text-success fw-semibold">₹{{ number_format((float) $summary['difference_total'], 2) }} saved</span>
                        @elseif((float) $summary['difference_total'] < 0)
                            · <span class="text-danger fw-semibold">₹{{ number_format(abs((float) $summary['difference_total']), 2) }} extra</span>
                        @endif
                    </div>
                </div>
                <div class="pr-summary-icon">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card pr-summary-card h-100" style="--pr-accent:#ef4444;--pr-soft:#fee2e2;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Cancelled</div>
                    <div class="fs-4 fw-bold text-danger mt-1">{{ $summary['cancelled_count'] }}</div>
                    <div class="small text-muted">Declined / cancelled requests</div>
                </div>
                <div class="pr-summary-icon">
                    <i class="bi bi-x-circle-fill fs-5"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="card pr-filter-card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('pre-requirements.index') }}" class="row g-2 align-items-end">
            @if($isSuperAdmin && $selectedBranchId)
                <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
            @endif
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Requirement title, details, remarks...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="Pending" @selected(request('status') === 'Pending')>Pending</option>
                    <option value="Approved" @selected(request('status') === 'Approved')>Approved</option>
                    <option value="Cancelled" @selected(request('status') === 'Cancelled')>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('pre-requirements.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card pr-table-card border-0 shadow-sm">
    <div class="pr-table-toolbar">
        <div>
            <div class="fw-bold text-dark">Requirement Requests</div>
            <div class="small text-muted">{{ $preRequirements->total() }} {{ Str::plural('request', $preRequirements->total()) }} in this view</div>
        </div>
        <span class="pr-count-pill">{{ $preRequirements->total() }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-crm align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 115px;">Date</th>
                    <th>Daily Requirement Details</th>
                    <th style="width: 140px;">Expected Cost</th>
                    <th style="width: 140px;">Paid Amount</th>
                    <th style="width: 120px;">Status</th>
                    <th style="width: 200px;">Payment Proof</th>
                    <th class="text-end" style="width: 170px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($preRequirements as $item)
                <tr>
                    <td class="small fw-semibold text-nowrap">
                        {{ $item->requirement_date?->format('d M Y') ?? '—' }}
                    </td>
                    <td>
                        <div class="pr-row-title">
                            <span class="pr-row-dot {{ strtolower($item->status) }}"></span>
                            <div>
                                <div class="fw-semibold text-dark">{{ $item->title }}</div>
                                @if($item->details)
                                    <div class="small text-muted mt-1">{{ $item->details }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="small text-muted mt-1">
                            <span>By: {{ $item->creator?->name ?? 'System' }}</span>
                            @if($isSuperAdmin && $item->branch)
                                <span class="ms-2 badge bg-light text-dark border">{{ $item->branch->name }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="fw-bold text-dark text-nowrap">
                        ₹{{ number_format((float) $item->cost, 2) }}
                    </td>
                    <td class="text-nowrap">
                        @if($item->status === 'Approved')
                            @php
                                $paidVal = (float) ($item->paid_amount ?? $item->cost);
                                $diffVal = (float) $item->cost - $paidVal;
                            @endphp
                            <div class="fw-bold text-success">₹{{ number_format($paidVal, 2) }}</div>
                            @if($diffVal > 0.009)
                                <div class="text-primary small">Saved: ₹{{ number_format($diffVal, 2) }}</div>
                            @elseif($diffVal < -0.009)
                                <div class="text-danger small">Extra: ₹{{ number_format(abs($diffVal), 2) }}</div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if($item->status === 'Approved')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                <i class="bi bi-check-circle me-1"></i>Approved
                            </span>
                        @elseif($item->status === 'Cancelled')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                <i class="bi bi-x-circle me-1"></i>Cancelled
                            </span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                <i class="bi bi-hourglass-split me-1"></i>Pending
                            </span>
                        @endif
                    </td>
                    <td class="small">
                        @if($item->status === 'Approved')
                            @if($item->paid_at)
                                <div class="text-muted">{{ $item->paid_at->format('d M Y, h:i A') }}</div>
                            @endif
                        @elseif($item->status === 'Cancelled')
                            <div class="text-danger">Cancelled{{ $item->approver ? ' by ' . $item->approver->name : '' }}</div>
                        @else
                            <span class="text-muted">Awaiting Super Admin</span>
                        @endif

                        @if($item->payment_remarks)
                            <div class="text-muted fst-italic mt-1">{{ $item->payment_remarks }}</div>
                        @endif

                        @if($item->payment_image)
                            @php
                                $proofBaseDate = $item->payment_image_uploaded_at ?? $item->paid_at ?? $item->updated_at;
                            @endphp
                            <button type="button"
                                class="btn btn-sm btn-outline-primary mt-1 py-0 px-2"
                                data-bs-toggle="modal"
                                data-bs-target="#imagePreviewModal"
                                data-image-url="{{ asset('storage/' . $item->payment_image) }}"
                                data-image-title="{{ $item->title }}">
                                <i class="bi bi-image me-1"></i> View Proof
                            </button>
                            @if($proofBaseDate)
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    Auto-deletes: {{ $proofBaseDate->copy()->addDays(60)->format('d M Y') }}
                                </div>
                            @endif
                        @elseif($item->status === 'Approved' && $item->paid_at && $item->paid_at->lte(now()->subDays(60)))
                            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                <i class="bi bi-clock-history me-1"></i>Proof auto-deleted (60d)
                            </div>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="pr-action-group">
                        @if($isSuperAdmin)
                            <button type="button"
                                class="btn btn-sm {{ $item->status === 'Pending' ? 'btn-success' : 'btn-outline-success' }}"
                                data-bs-toggle="modal"
                                data-bs-target="#processModal"
                                data-action="{{ route('pre-requirements.process', $item) }}"
                                data-title="{{ $item->title }}"
                                data-cost="{{ $item->cost }}"
                                data-paid="{{ $item->paid_amount ?? $item->cost }}"
                                data-status="{{ $item->status === 'Cancelled' ? 'Cancelled' : 'Approved' }}"
                                data-remarks="{{ $item->payment_remarks }}">
                                <i class="bi bi-cash-coin me-1"></i> {{ $item->status === 'Pending' ? 'Pay & Approve' : 'Update' }}
                            </button>
                        @endif

                        @if(($isSuperAdmin || $item->status === 'Pending') && auth()->user()?->hasPermission('pre_requirements.edit'))
                            <button type="button"
                                class="btn btn-sm btn-outline-secondary"
                                data-bs-toggle="modal"
                                data-bs-target="#editPreRequirementModal"
                                data-action="{{ route('pre-requirements.update', $item) }}"
                                data-date="{{ $item->requirement_date?->format('Y-m-d') }}"
                                data-title="{{ $item->title }}"
                                data-details="{{ $item->details }}"
                                data-cost="{{ $item->cost }}"
                                title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                        @endif

                        @if(($isSuperAdmin || $item->status === 'Pending') && auth()->user()?->hasPermission('pre_requirements.delete'))
                            <form method="POST" action="{{ route('pre-requirements.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Delete this pre-requirement?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="bi bi-clipboard-check fs-1 text-muted d-block mb-2"></i>
                        <span class="text-muted">No pre-requirements recorded yet.</span>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($preRequirements->hasPages())
        <div class="card-footer bg-white py-3">{{ $preRequirements->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- Add Daily Requirement Modal --}}
@if(auth()->user()?->hasPermission('pre_requirements.create'))
<div class="modal fade pr-modal" id="addPreRequirementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('pre-requirements.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-success me-2"></i>Add Daily Pre-Requirement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if($isSuperAdmin && $branches->isNotEmpty())
                <div class="mb-3">
                    <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                    <select name="branch_id" class="form-select" required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) ($selectedBranchId ?? $branches->first()->id) === $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="mb-3">
                    <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                    <input type="date" name="requirement_date" value="{{ old('requirement_date', date('Y-m-d')) }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Requirement Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" class="form-control" placeholder="e.g., Site soil & manure transport" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Daily Requirement Details</label>
                    <textarea name="details" rows="3" class="form-control" placeholder="Enter full details, quantity, or site info...">{{ old('details') }}</textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Expected Cost (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="cost" value="{{ old('cost') }}" class="form-control" placeholder="0.00" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Submit Requirement</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Edit Modal --}}
<div class="modal fade pr-modal" id="editPreRequirementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="editPreRequirementForm" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Pre-Requirement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if($isSuperAdmin && $branches->isNotEmpty())
                <div class="mb-3">
                    <label class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                    <select name="branch_id" class="form-select" required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) ($selectedBranchId ?? $branches->first()->id) === $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="mb-3">
                    <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                    <input type="date" name="requirement_date" id="edit_req_date" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Requirement Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="edit_req_title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Daily Requirement Details</label>
                    <textarea name="details" id="edit_req_details" rows="3" class="form-control"></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Expected Cost (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="cost" id="edit_req_cost" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- Super Admin Pay / Approve / Cancel Modal --}}
@if($isSuperAdmin)
<div class="modal fade pr-modal" id="processModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="processForm" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-cash-coin text-success me-2"></i>Pay & Update Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    <div class="fw-semibold text-dark" id="proc_title"></div>
                    <div class="text-muted">Expected Cost: ₹<span id="proc_requested_cost"></span></div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Action / Status <span class="text-danger">*</span></label>
                    <select name="status" id="proc_status" class="form-select" required>
                        <option value="Approved">Approved (Paid)</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="mb-3" id="proc_paid_wrap">
                    <label class="form-label fw-semibold">Paid Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="paid_amount" id="proc_paid_amount" class="form-control">
                    <div class="form-text fw-semibold mt-1" id="proc_diff_text"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Attach Payment Proof Image</label>
                    <input type="file" name="payment_image" accept="image/*" class="form-control">
                    <div class="form-text">Upload screenshot or receipt (JPG, PNG, WEBP, max 5MB).</div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Remarks (Optional)</label>
                    <textarea name="payment_remarks" id="proc_remarks" rows="2" class="form-control" placeholder="UPI ref / payment note / reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success">Save & Update Status</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Image Preview Modal --}}
<div class="modal fade pr-modal" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="preview_image_title">Payment Proof</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img id="preview_image_src" src="" alt="Payment Proof" class="img-fluid rounded shadow-sm" style="max-height: 75vh;">
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editPreRequirementModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('editPreRequirementForm').action = btn.dataset.action;
            document.getElementById('edit_req_date').value = btn.dataset.date || '';
            document.getElementById('edit_req_title').value = btn.dataset.title || '';
            document.getElementById('edit_req_details').value = btn.dataset.details || '';
            document.getElementById('edit_req_cost').value = btn.dataset.cost || '';
        });
    }

    const processModal = document.getElementById('processModal');
    const procStatus = document.getElementById('proc_status');
    const procPaidWrap = document.getElementById('proc_paid_wrap');
    const procPaidInput = document.getElementById('proc_paid_amount');
    const procDiffText = document.getElementById('proc_diff_text');
    let currentExpectedCost = 0;

    function updateDiffPreview() {
        if (!procDiffText || !procPaidInput) return;
        const paid = parseFloat(procPaidInput.value);
        if (isNaN(paid)) {
            procDiffText.textContent = '';
            return;
        }
        const diff = currentExpectedCost - paid;
        if (diff > 0.009) {
            procDiffText.className = 'form-text fw-semibold mt-1 text-primary';
            procDiffText.textContent = 'Saved vs Expected: ₹' + diff.toFixed(2);
        } else if (diff < -0.009) {
            procDiffText.className = 'form-text fw-semibold mt-1 text-danger';
            procDiffText.textContent = 'Extra above Expected: ₹' + Math.abs(diff).toFixed(2);
        } else {
            procDiffText.className = 'form-text fw-semibold mt-1 text-success';
            procDiffText.textContent = 'Matches Expected Cost';
        }
    }

    function togglePaidField() {
        if (!procStatus || !procPaidWrap) return;
        const isApproved = procStatus.value === 'Approved';
        procPaidWrap.style.display = isApproved ? '' : 'none';
        if (procPaidInput) {
            procPaidInput.required = isApproved;
        }
    }

    if (procStatus) {
        procStatus.addEventListener('change', togglePaidField);
    }

    if (procPaidInput) {
        procPaidInput.addEventListener('input', updateDiffPreview);
    }

    if (processModal) {
        processModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            currentExpectedCost = parseFloat(btn.dataset.cost || 0);
            document.getElementById('processForm').action = btn.dataset.action;
            document.getElementById('proc_title').textContent = btn.dataset.title || '';
            document.getElementById('proc_requested_cost').textContent = currentExpectedCost.toFixed(2);
            document.getElementById('proc_paid_amount').value = btn.dataset.paid || btn.dataset.cost || '';
            document.getElementById('proc_status').value = btn.dataset.status || 'Approved';
            document.getElementById('proc_remarks').value = btn.dataset.remarks || '';
            togglePaidField();
            updateDiffPreview();
        });
    }

    const imgModal = document.getElementById('imagePreviewModal');
    if (imgModal) {
        imgModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('preview_image_src').src = btn.dataset.imageUrl || '';
            document.getElementById('preview_image_title').textContent = (btn.dataset.imageTitle || 'Payment') + ' — Payment Proof';
        });
    }
});
</script>
@endpush
@endsection
