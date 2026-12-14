@extends('layouts.app')
@section('title', 'Edit Quotation — ' . $quotation->quotation_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-pencil-square text-warning me-2"></i>Edit {{ $quotation->quotation_number }}</h4>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ old('return_url', $returnUrl ?? route('quotations.index')) }}" class="text-success text-decoration-none">Quotations</a></li>
            <li class="breadcrumb-item active">Edit</li>
        </ol></nav>
    </div>
    <a href="{{ old('return_url', $returnUrl ?? route('quotations.index')) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ route('quotations.update', $quotation) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="return_url" value="{{ old('return_url', $returnUrl ?? route('quotations.index')) }}">
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-person-vcard text-success me-2"></i>Client & Quotation Details</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Quotation Number <span class="text-danger">*</span></label>
                            <input type="text" name="quotation_number"
                                   class="form-control @error('quotation_number') is-invalid @enderror"
                                   value="{{ old('quotation_number', $quotation->quotation_number) }}" required>
                            @error('quotation_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control @error('date') is-invalid @enderror"
                                   value="{{ old('date', $quotation->date?->format('Y-m-d')) }}" required>
                            @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold text-secondary">Linked Client (Optional)</label>
                            <select name="customer_id" id="existingCustomerSelect" class="form-select">
                                <option value="">— Manual Client Entry —</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}"
                                            data-name="{{ $c->name }}"
                                            data-address="{{ trim(implode(', ', array_filter([$c->address, $c->city, $c->state, $c->pincode]))) }}"
                                            data-contact="{{ $c->phone }}"
                                            @selected(old('customer_id', $quotation->customer_id) == $c->id)>
                                        {{ $c->name }} ({{ $c->customer_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Client Name <span class="text-danger">*</span></label>
                            <input type="text" name="client_name" id="clientNameInput"
                                   class="form-control @error('client_name') is-invalid @enderror"
                                   value="{{ old('client_name', $quotation->client_name ?: $quotation->customer?->name) }}" required>
                            @error('client_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Contact <span class="text-danger">*</span></label>
                            <input type="text" name="contact" id="contactInput"
                                   class="form-control @error('contact') is-invalid @enderror"
                                   value="{{ old('contact', $quotation->contact ?: $quotation->customer?->phone) }}" required>
                            @error('contact') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Client Address</label>
                            <textarea name="client_address" id="clientAddressInput" rows="3"
                                      class="form-control @error('client_address') is-invalid @enderror">{{ old('client_address', $quotation->client_address ?: $quotation->customer?->address) }}</textarea>
                            @error('client_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Remarks</label>
                            <textarea name="remarks" rows="3"
                                      class="form-control @error('remarks') is-invalid @enderror">{{ old('remarks', $quotation->remarks ?: $quotation->notes) }}</textarea>
                            @error('remarks') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-sliders text-warning me-2"></i>Service & Value</h6>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Type of Service</label>
                        <input type="text" name="type_of_service"
                               class="form-control @error('type_of_service') is-invalid @enderror"
                               value="{{ old('type_of_service', $quotation->type_of_service) }}">
                        @error('type_of_service') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold text-secondary">Area</label>
                            <input type="text" name="area"
                                   class="form-control @error('area') is-invalid @enderror"
                                   value="{{ old('area', $quotation->area) }}">
                            @error('area') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold text-secondary">Frequency</label>
                            <input type="text" name="frequency"
                                   class="form-control @error('frequency') is-invalid @enderror"
                                   value="{{ old('frequency', $quotation->frequency) }}">
                            @error('frequency') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Approximate Value (₹)</label>
                        <input type="number" step="0.01" min="0" name="approximate_value"
                               class="form-control @error('approximate_value') is-invalid @enderror"
                               value="{{ old('approximate_value', $quotation->approximate_value ?? $quotation->grand_total) }}">
                        @error('approximate_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Approved Value</label>
                        <input type="text" name="approved_value"
                               class="form-control @error('approved_value') is-invalid @enderror"
                               value="{{ old('approved_value', $quotation->approved_value) }}" placeholder="Enter approved value or text note">
                        @error('approved_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold text-secondary">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(['Sent', 'Under Review', 'Approved', 'Rejected'] as $s)
                                <option value="{{ $s }}" @selected(old('status', $quotation->status) === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-warning py-2 fw-semibold text-dark shadow-sm">
                    <i class="bi bi-check2 me-1"></i>Update Quotation
                </button>
                <a href="{{ old('return_url', $returnUrl ?? route('quotations.index')) }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.getElementById('existingCustomerSelect')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('clientNameInput').value = opt.dataset.name || '';
    document.getElementById('clientAddressInput').value = opt.dataset.address || '';
    document.getElementById('contactInput').value = opt.dataset.contact || '';
});
</script>
@endpush
@endsection
