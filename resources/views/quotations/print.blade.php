<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $quotation->quotation_number }} — Quotation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @page { size: A4; margin: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #1e293b; background: #fff; padding: 14mm; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="d-flex justify-content-end mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-3">Print / Save PDF</button>
</div>

<div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
    <div>
        <img src="{{ asset('logo/guru.png') }}" alt="Guru Living Assets" style="height: 46px; width: auto;" class="mb-1">
        <div class="small text-muted">Guru Integrated Services India Pvt Ltd</div>
    </div>
    <div class="text-end">
        <h4 class="fw-bold mb-0">QUOTATION</h4>
        <div class="text-success fw-semibold">{{ $quotation->quotation_number }}</div>
        <div class="small text-muted">Date: {{ $quotation->date?->format('d M Y') }}</div>
        <div class="small"><strong>Status:</strong> {{ $quotation->status }}</div>
    </div>
</div>

<table class="table table-bordered">
    <tbody>
        <tr><th style="width: 32%;" class="table-light">Date</th><td>{{ $quotation->date?->format('d M Y') }}</td></tr>
        <tr><th class="table-light">Client Name</th><td class="fw-semibold">{{ $quotation->client_name ?: ($quotation->customer?->name ?? '—') }}</td></tr>
        <tr><th class="table-light">Client Address</th><td>{{ $quotation->client_address ?: ($quotation->customer?->address ?? '—') }}</td></tr>
        <tr><th class="table-light">Contact</th><td>{{ $quotation->contact ?: ($quotation->customer?->phone ?? '—') }}</td></tr>
        <tr><th class="table-light">Type of Service</th><td>{{ $quotation->type_of_service ?: '—' }}</td></tr>
        <tr><th class="table-light">Area</th><td>{{ $quotation->area ?: '—' }}</td></tr>
        <tr><th class="table-light">Frequency</th><td>{{ $quotation->frequency ?: '—' }}</td></tr>
        <tr><th class="table-light">Approximate Value</th><td class="fw-bold text-success">₹{{ number_format((float) ($quotation->approximate_value ?? $quotation->grand_total), 2) }}</td></tr>
        <tr><th class="table-light">Approved Value</th><td class="fw-bold text-primary">{{ $quotation->approved_value ?: '—' }}</td></tr>
        <tr><th class="table-light">Remarks</th><td>{{ $quotation->remarks ?: ($quotation->notes ?: '—') }}</td></tr>
    </tbody>
</table>

<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
