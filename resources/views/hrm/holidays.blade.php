@extends('layouts.app')
@section('title', 'Holiday Management - HRM Suite')

@section('content')
<div class="container-fluid px-0">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 pb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.4px;">
                    <i class="bi bi-calendar-event-fill text-success me-2"></i>Holiday Management
                </h4>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 small fw-semibold">
                    Super Admin Only
                </span>
            </div>
            <p class="text-muted small mb-0">
                Add company/public holidays — attendance is automatically marked as <strong>Paid Holiday</strong> with <strong>no salary deduction</strong>.
            </p>
        </div>

        <form method="GET" action="{{ route('hrm.holidays.index') }}" class="d-flex align-items-center gap-2 flex-wrap">
            <select name="year" class="form-select form-select-sm rounded-pill bg-white" onchange="this.form.submit()" style="width: 110px;">
                @for($y = now()->year - 1; $y <= now()->year + 2; $y++)
                    <option value="{{ $y }}" @selected($selectedYear == $y)>{{ $y }}</option>
                @endfor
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
        {{-- Add Holiday Form (Super Admin Only) --}}
        @if($isSuperAdmin ?? auth()->user()?->hasRole('super-admin'))
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-plus-circle-fill text-success me-2"></i>Add New Holiday
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('hrm.holidays.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Holiday Name <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Pongal, Christmas, Republic Day" required value="{{ old('title') }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Holiday Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" required value="{{ old('date', now('Asia/Kolkata')->toDateString()) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Branch</label>
                            <select name="branch_id" class="form-select">
                                <option value="">All Branches (Company-wide)</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Holiday Type</label>
                            <select name="type" class="form-select">
                                <option value="public" @selected(old('type') === 'public')>Public Holiday</option>
                                <option value="company" @selected(old('type') === 'company')>Company Holiday</option>
                                <option value="optional" @selected(old('type') === 'optional')>Optional / Festival</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="isPaidSwitch" checked>
                                <label class="form-check-label small fw-semibold" for="isPaidSwitch">
                                    Paid Holiday (No Salary Deduction)
                                </label>
                            </div>
                            <div class="form-text small">When enabled, attendance is auto-marked as Holiday and treated as Paid Leave in payslips.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Notes / Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Optional remarks">{{ old('description') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Holiday & Mark Attendance
                        </button>
                    </form>
                </div>
            </div>
        </div>

        @endif

        {{-- Holidays List --}}
        <div class="{{ ($isSuperAdmin ?? auth()->user()?->hasRole('super-admin')) ? 'col-lg-8' : 'col-12' }}">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-list-ul text-primary me-2"></i>Holidays in {{ $selectedYear }}
                    </h6>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if(auth()->user()?->hasAnyRole(['super-admin', 'admin']))
                            <form method="GET" action="{{ route('hrm.holidays.index') }}" class="m-0">
                                <input type="hidden" name="year" value="{{ $selectedYear }}">
                                <select name="branch_id" class="form-select form-select-sm rounded-pill bg-white fw-semibold" onchange="this.form.submit()" style="min-width: 170px;">
                                    <option value="">All Branches</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}" @selected($selectedBranchId == $b->id)>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                        <span class="badge bg-light text-dark border rounded-pill px-3">{{ $holidays->count() }} Holidays</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-secondary small">
                            <tr>
                                <th class="ps-4 py-3">DATE</th>
                                <th class="py-3">HOLIDAY NAME</th>
                                <th class="py-3">BRANCH</th>
                                <th class="py-3">TYPE</th>
                                <th class="py-3">SALARY</th>
                                @if($isSuperAdmin ?? auth()->user()?->hasRole('super-admin'))
                                    <th class="pe-4 py-3 text-end">ACTION</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($holidays as $h)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">
                                    {{ $h->date->format('d M Y') }}
                                    <div class="small text-muted fw-normal">{{ $h->date->format('l') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $h->title }}</div>
                                    @if($h->description)
                                        <div class="small text-muted">{{ $h->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $h->branch?->name ?? 'All Branches' }}
                                    </span>
                                </td>
                                <td class="text-capitalize small">{{ $h->type }}</td>
                                <td>
                                    @if($h->is_paid)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                            Paid Leave (No Deduction)
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill">Unpaid</span>
                                    @endif
                                </td>
                                @if($isSuperAdmin ?? auth()->user()?->hasRole('super-admin'))
                                <td class="pe-4 text-end">
                                    <form method="POST" action="{{ route('hrm.holidays.destroy', $h) }}" onsubmit="return confirm('Delete this holiday?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2.5">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ ($isSuperAdmin ?? auth()->user()?->hasRole('super-admin')) ? 6 : 5 }}" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-3 d-block mb-2 opacity-50"></i>
                                    No holidays configured for {{ $selectedYear }} yet.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
