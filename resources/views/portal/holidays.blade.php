@extends('layouts.portal')
@section('title', 'Holidays & Leaves')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark">
            <i class="bi bi-calendar-event-fill text-success me-2"></i>Holidays &amp; Leaves
        </h4>
        <div class="text-muted small">
            Company &amp; branch holidays applicable to
            <strong>{{ $employee?->branch?->name ?? 'All Branches' }}</strong>
            and your leave history.
        </div>
    </div>

    <form method="GET" action="{{ route('portal.holidays') }}" class="m-0">
        <select name="year" class="form-select form-select-sm rounded-pill bg-white fw-semibold" onchange="this.form.submit()" style="min-width: 110px;">
            @for($y = now('Asia/Kolkata')->year - 1; $y <= now('Asia/Kolkata')->year + 2; $y++)
                <option value="{{ $y }}" @selected($selectedYear == $y)>{{ $y }}</option>
            @endfor
        </select>
    </form>
</div>

<div class="row g-4">
    {{-- Branch-wise Holidays --}}
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-calendar2-check-fill text-success me-2"></i>Holidays in {{ $selectedYear }}
                </h6>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">
                    {{ $holidays->count() }} {{ Str::plural('Holiday', $holidays->count()) }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-2">DATE</th>
                            <th class="py-2">HOLIDAY</th>
                            <th class="py-2">BRANCH</th>
                            <th class="pe-4 py-2 text-end">TYPE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($holidays as $h)
                        <tr>
                            <td class="ps-4 fw-semibold text-dark text-nowrap">
                                {{ $h->date->format('d M Y') }}
                                <div class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $h->date->format('l') }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $h->title }}</div>
                                @if($h->description)
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $h->description }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $h->branch?->name ?? 'All Branches' }}
                                </span>
                            </td>
                            <td class="pe-4 text-end text-nowrap">
                                @if($h->is_paid)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Paid Holiday</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill">Unpaid</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-3 d-block mb-2 opacity-50"></i>
                                No holidays listed for {{ $selectedYear }}.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- My Leaves --}}
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-calendar2-minus-fill text-primary me-2"></i>My Leaves ({{ $selectedYear }})
                </h6>
                <span class="badge bg-light text-dark border rounded-pill px-3">
                    {{ $leaves->count() }} {{ Str::plural('Record', $leaves->count()) }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="bg-light text-secondary">
                        <tr>
                            <th class="ps-4 py-2">DATES</th>
                            <th class="py-2">TYPE</th>
                            <th class="pe-4 py-2 text-end">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaves as $lv)
                        <tr>
                            <td class="ps-4 text-nowrap">
                                <div class="fw-semibold text-dark">
                                    {{ \Carbon\Carbon::parse($lv->from_date)->format('d M') }}
                                    @if($lv->to_date && $lv->to_date != $lv->from_date)
                                        – {{ \Carbon\Carbon::parse($lv->to_date)->format('d M') }}
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $lv->total_days }} {{ Str::plural('day', $lv->total_days) }}</div>
                            </td>
                            <td class="text-capitalize fw-semibold">{{ $lv->leave_type }}</td>
                            <td class="pe-4 text-end">
                                @if($lv->status === 'approved')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Approved</span>
                                @elseif($lv->status === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Rejected</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">Pending</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                                No leave records for {{ $selectedYear }}.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
