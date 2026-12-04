@extends('layouts.app')
@section('title', 'Quotation — ' . $quotation->quotation_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-file-text-fill text-success me-2"></i>{{ $quotation->quotation_number }}</h4>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('quotations.index') }}" class="text-success text-decoration-none">Quotations</a></li>
            <li class="breadcrumb-item active">{{ $quotation->quotation_number }}</li>
        </ol></nav>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('quotations.print', $quotation) }}" class="btn btn-outline-secondary btn-sm" target="_blank"><i class="bi bi-printer me-1"></i>Print / PDF</a>
        <form method="POST" action="{{ route('quotations.status', $quotation) }}" class="d-inline">
            @csrf @method('PATCH')
            <select name="status" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()" title="Update Status">
                @foreach(['Draft', 'Pending', 'Sent', 'Under Review', 'Approved', 'Rejected', 'Expired'] as $s)
                    <option value="{{ $s }}" @selected($quotation->status === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-md-5">
        <div class="row mb-4 border-bottom pb-3 align-items-center">
            <div class="col-md-7">
                <img src="{{ asset('logo/guru.png') }}" alt="Guru Living Assets" style="height: 44px; width: auto;" class="mb-2">
                <div class="text-muted small">Guru Integrated Services India Pvt Ltd</div>
            </div>
            <div class="col-md-5 text-md-end">
                <h4 class="fw-bold text-dark mb-1">QUOTATION</h4>
                <div class="text-success fw-semibold">{{ $quotation->quotation_number }}</div>
                <div class="small text-muted">Date: {{ $quotation->date?->format('d M Y') }}</div>
                <span class="badge mt-1
                    @if($quotation->status === 'Approved') bg-success
                    @elseif($quotation->status === 'Rejected') bg-danger
                    @elseif($quotation->status === 'Draft') bg-secondary
                    @elseif($quotation->status === 'Sent') bg-info text-dark
                    @else bg-warning text-dark @endif">
                    {{ $quotation->status }}
                </span>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded border h-100">
                    <div class="small text-muted text-uppercase fw-bold mb-2">Client Details</div>
                    <div class="mb-1"><span class="text-muted small">Client Name:</span> <strong class="text-dark">{{ $quotation->client_name ?: ($quotation->customer?->name ?? '—') }}</strong></div>
                    <div class="mb-1"><span class="text-muted small">Contact:</span> <span class="text-dark">{{ $quotation->contact ?: ($quotation->customer?->phone ?? '—') }}</span></div>
                    <div><span class="text-muted small">Client Address:</span> <span class="text-dark">{{ $quotation->client_address ?: ($quotation->customer?->address ?? '—') }}</span></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded border h-100">
                    <div class="small text-muted text-uppercase fw-bold mb-2">Service & Valuation</div>
                    <div class="mb-1"><span class="text-muted small">Type of Service:</span> <strong class="text-dark">{{ $quotation->type_of_service ?: '—' }}</strong></div>
                    <div class="mb-1"><span class="text-muted small">Area:</span> <span class="text-dark">{{ $quotation->area ?: '—' }}</span> &bull; <span class="text-muted small">Frequency:</span> <span class="text-dark">{{ $quotation->frequency ?: '—' }}</span></div>
                    <div class="mb-1"><span class="text-muted small">Approximate Value:</span> <strong class="text-success">₹{{ number_format((float) ($quotation->approximate_value ?? $quotation->grand_total), 2) }}</strong></div>
                    <div><span class="text-muted small">Approved Value:</span> <strong class="text-primary">{{ $quotation->approved_value ?: '—' }}</strong></div>
                </div>
            </div>
        </div>

        @if($quotation->remarks || $quotation->notes)
            <div class="p-3 bg-light rounded border mb-4">
                <div class="small text-muted text-uppercase fw-bold mb-1">Remarks</div>
                <div class="small text-dark">{{ $quotation->remarks ?: $quotation->notes }}</div>
            </div>
        @endif

        @if($quotation->items && $quotation->items->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>Item</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($quotation->items as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $item->item_type }}</td>
                            <td>{{ $item->item_name }}</td>
                            <td class="text-end">{{ $item->quantity }} {{ $item->unit }}</td>
                            <td class="text-end">₹{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-end fw-semibold">₹{{ number_format($item->total_amount, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
