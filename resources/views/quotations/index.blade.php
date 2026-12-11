@extends('layouts.app')
@section('title', 'Quotations')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-file-text-fill text-success me-2"></i>Quotations</h4>
        <p class="text-muted small mb-0">Create, import, and manage all client quotations.</p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <a href="{{ route('quotations.sample_template') }}" class="btn btn-outline-success shadow-sm" title="Download Sample CSV Template">
            <i class="bi bi-file-earmark-arrow-down me-1"></i>Sample Data
        </a>
        <button type="button" class="btn btn-outline-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#importQuotationsModal">
            <i class="bi bi-file-earmark-excel me-1"></i>Import Excel / CSV
        </button>
        <a href="{{ route('quotations.create') }}" class="btn btn-success shadow-sm">
            <i class="bi bi-plus-lg me-1"></i>Add Quotation
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('quotations.index') }}">
            <div class="row g-2">
                <div class="col-12 col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search quotation no, client name, contact, service, area…"
                           value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        @foreach(['Sent', 'Under Review', 'Approved', 'Rejected'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                @if(auth()->user()->canSeeAllBranches() && !empty($branches) && $branches->isNotEmpty())
                <div class="col-6 col-md-2">
                    <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string)request('branch_id') === (string)$b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-sm flex-fill"><i class="bi bi-search me-1"></i>Filter</button>
                    <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-crm align-middle mb-0">
            <thead>
                <tr>
                    <th>Quotation No</th>
                    <th>Date</th>
                    <th>Client Name</th>
                    <th>Contact</th>
                    <th>Type of Service</th>
                    <th>Area</th>
                    <th>Frequency</th>
                    <th>Approx. Value</th>
                    <th>Approved Value</th>
                    <th>Status</th>
                    @if(auth()->user()->canSeeAllBranches())
                    <th>Branch</th>
                    @endif
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($quotations as $quotation)
                <tr>
                    <td>
                        <a href="{{ route('quotations.show', $quotation) }}" class="fw-semibold text-success text-decoration-none">
                            {{ $quotation->quotation_number }}
                        </a>
                    </td>
                    <td class="small text-nowrap">{{ $quotation->date?->format('d M Y') }}</td>
                    <td>
                        <div class="fw-semibold small text-dark">{{ $quotation->client_name ?: ($quotation->customer?->name ?? '—') }}</div>
                        @if($quotation->client_address)
                            <div class="text-muted text-truncate" style="max-width: 180px; font-size: 0.75rem;" title="{{ $quotation->client_address }}">
                                {{ $quotation->client_address }}
                            </div>
                        @endif
                    </td>
                    <td class="small">{{ $quotation->contact ?: ($quotation->customer?->phone ?? '—') }}</td>
                    <td class="small">{{ $quotation->type_of_service ?: '—' }}</td>
                    <td class="small">{{ $quotation->area ?: '—' }}</td>
                    <td class="small">{{ $quotation->frequency ?: '—' }}</td>
                    <td class="fw-semibold small">
                        ₹{{ number_format((float) ($quotation->approximate_value ?? $quotation->grand_total), 2) }}
                    </td>
                    <td class="small fw-semibold text-primary">{{ $quotation->approved_value ?: '—' }}</td>
                    <td>
                        <span class="badge
                            @if($quotation->status === 'Approved') bg-success
                            @elseif($quotation->status === 'Rejected') bg-danger
                            @elseif($quotation->status === 'Draft') bg-secondary
                            @elseif($quotation->status === 'Sent') bg-info text-dark
                            @elseif($quotation->status === 'Under Review' || $quotation->status === 'Pending') bg-warning text-dark
                            @else bg-secondary @endif">
                            {{ $quotation->status }}
                        </span>
                    </td>
                    @if(auth()->user()->canSeeAllBranches())
                    <td class="small">{{ $quotation->branch?->name ?? '—' }}</td>
                    @endif
                    <td class="text-end">
                        <div class="d-flex justify-content-end gap-1">
                            <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-sm btn-outline-success" title="View"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <a href="{{ route('quotations.print', $quotation) }}" class="btn btn-sm btn-outline-secondary" title="Print" target="_blank"><i class="bi bi-printer"></i></a>
                            <button type="button" class="btn btn-sm btn-outline-info btn-prospector" data-id="{{ $quotation->id }}" data-name="{{ $quotation->quotation_number }}" title="Move to Prospectors"><i class="bi bi-person-lines-fill"></i></button>
                            @if($quotation->customer_id)
                            <a href="{{ route('customers.show', $quotation->customer_id) }}" class="btn btn-sm btn-success text-white" title="Converted Client (Convertors)"><i class="bi bi-person-check-fill"></i></a>
                            @else
                            <button type="button" class="btn btn-sm btn-outline-success btn-convert-client" data-id="{{ $quotation->id }}" data-name="{{ $quotation->quotation_number }}" title="Convert to Client (Convertors)"><i class="bi bi-person-check"></i></button>
                            @endif
                            <button class="btn btn-sm btn-outline-danger btn-delete" data-id="{{ $quotation->id }}" data-name="{{ $quotation->quotation_number }}" title="Delete"><i class="bi bi-trash"></i></button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ auth()->user()->canSeeAllBranches() ? 12 : 11 }}" class="text-center py-5">
                        <i class="bi bi-file-text fs-1 text-muted d-block mb-2"></i>
                        <span class="text-muted">No quotations yet. <a href="{{ route('quotations.create') }}">Add your first quotation</a>.</span>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($quotations->hasPages())
    <div class="card-footer bg-white py-3">{{ $quotations->withQueryString()->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- Import Quotations Modal --}}
<div class="modal fade" id="importQuotationsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('quotations.import') }}" enctype="multipart/form-data" id="importQuotationsForm">
                @csrf
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="bi bi-file-earmark-excel-fill text-success me-2"></i>Import Quotations from Excel / CSV
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info small py-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Upload a <strong>.csv</strong> file (saved from Excel). You can enter your own <strong>Quotation Number</strong> and <strong>Branch</strong> in the CSV, or leave them blank to auto-assign.
                    </div>
                    @if(auth()->user()->canSeeAllBranches() && !empty($branches) && $branches->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Default Branch (for rows without Branch column)</label>
                        <select name="branch_id" class="form-select form-select-sm">
                            <option value="">-- Select Branch (Optional) --</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Choose Excel / CSV File <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" id="quotationImportFileInput" accept=".csv,text/csv" class="form-control" required>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small text-muted">
                        <span>Need the column format?</span>
                        <a href="{{ route('quotations.sample_template') }}" class="text-success fw-semibold text-decoration-none">
                            <i class="bi bi-download me-1"></i>Download Sample Data
                        </a>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-3 fw-semibold" id="importQuotationsSubmitBtn">
                        <i class="bi bi-upload me-1"></i>Upload & Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Move to Prospectors Modal --}}
<div class="modal fade" id="prospectorModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form id="prospector-form" method="POST">@csrf
                <div class="modal-header"><h5 class="modal-title text-info"><i class="bi bi-person-lines-fill me-1"></i>Move to Prospectors</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><p class="text-muted small mb-0">Move quotation <strong id="prospector-name"></strong> to <strong>Prospectors</strong>?</p></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info btn-sm text-white">Move to Prospectors</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Convert to Client (Convertors) Modal --}}
<div class="modal fade" id="convertClientModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form id="convert-client-form" method="POST">@csrf
                <div class="modal-header"><h5 class="modal-title text-success"><i class="bi bi-person-check-fill me-1"></i>Convertors</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><p class="text-muted small mb-0">Convert quotation <strong id="convert-client-name"></strong> to <strong>Client (Convertors)</strong>?</p></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm">Convert to Client</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form id="delete-form" method="POST">@csrf @method('DELETE')
                <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-trash me-1"></i>Delete Quotation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><p class="text-muted small mb-0">Delete <strong id="delete-name"></strong>?</p></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-prospector').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('prospector-name').textContent = this.dataset.name;
        document.getElementById('prospector-form').action = `/quotations/${this.dataset.id}/prospector`;
        new bootstrap.Modal(document.getElementById('prospectorModal')).show();
    });
});
document.querySelectorAll('.btn-convert-client').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('convert-client-name').textContent = this.dataset.name;
        document.getElementById('convert-client-form').action = `/quotations/${this.dataset.id}/convert`;
        new bootstrap.Modal(document.getElementById('convertClientModal')).show();
    });
});
document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('delete-name').textContent = this.dataset.name;
        document.getElementById('delete-form').action = `/quotations/${this.dataset.id}`;
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
});

document.getElementById('quotationImportFileInput')?.addEventListener('change', function () {
    if (this.files && this.files.length > 0) {
        const btn = document.getElementById('importQuotationsSubmitBtn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Uploading...';
        }
        document.getElementById('importQuotationsForm').submit();
    }
});
</script>
@endpush
