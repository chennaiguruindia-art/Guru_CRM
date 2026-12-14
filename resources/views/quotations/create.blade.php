@extends('layouts.app')
@section('title', 'Add Quotation')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-file-text-fill text-success me-2"></i>Add Quotation</h4>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('quotations.index') }}" class="text-success text-decoration-none">Quotations</a></li>
            <li class="breadcrumb-item active">Add New</li>
        </ol></nav>
    </div>
    <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ route('quotations.store') }}">
    @csrf
    <div class="row g-4">
        {{-- Left Card: Client & Basic Details --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-person-vcard text-success me-2"></i>Client & Quotation Details</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Quotation Number</label>
                            <input type="text" name="quotation_number"
                                   class="form-control @error('quotation_number') is-invalid @enderror"
                                   value="{{ old('quotation_number', $nextQuotationNumber ?? '') }}"
                                   placeholder="e.g. QT-2026-0001">
                            @error('quotation_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control @error('date') is-invalid @enderror"
                                   value="{{ old('date', now('Asia/Kolkata')->format('Y-m-d')) }}" required>
                            @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold text-secondary">Select Existing Client (Optional)</label>
                            <select name="customer_id" id="existingCustomerSelect" class="form-select">
                                <option value="">— Type Manually Below —</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}"
                                            data-name="{{ $c->name }}"
                                            data-address="{{ trim(implode(', ', array_filter([$c->address, $c->city, $c->state, $c->pincode]))) }}"
                                            data-contact="{{ $c->phone }}"
                                            @selected(old('customer_id', $customerId) == $c->id)>
                                        {{ $c->name }} ({{ $c->customer_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Client Name <span class="text-danger">*</span></label>
                            <input type="text" name="client_name" id="clientNameInput"
                                   class="form-control @error('client_name') is-invalid @enderror"
                                   value="{{ old('client_name') }}" placeholder="e.g. Infosys Tech Park" required>
                            @error('client_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Contact <span class="text-danger">*</span></label>
                            <input type="text" name="contact" id="contactInput"
                                   class="form-control @error('contact') is-invalid @enderror"
                                   value="{{ old('contact') }}" placeholder="Phone / Contact number" required>
                            @error('contact') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Client Address</label>
                            <textarea name="client_address" id="clientAddressInput" rows="3"
                                      class="form-control @error('client_address') is-invalid @enderror"
                                      placeholder="Full site / client address…">{{ old('client_address') }}</textarea>
                            @error('client_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Remarks</label>
                            <textarea name="remarks" rows="3"
                                      class="form-control @error('remarks') is-invalid @enderror"
                                      placeholder="Additional remarks or notes…">{{ old('remarks') }}</textarea>
                            @error('remarks') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Card: Service, Area, Frequency, Values & Status --}}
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
                               value="{{ old('type_of_service') }}"
                               placeholder="e.g. Landscaping, Indoor Plants AMC, Maintenance">
                        @error('type_of_service') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold text-secondary">Area</label>
                            <input type="text" name="area"
                                   class="form-control @error('area') is-invalid @enderror"
                                   value="{{ old('area') }}" placeholder="e.g. 15,000 Sq.ft">
                            @error('area') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold text-secondary">Frequency</label>
                            <input type="text" name="frequency"
                                   class="form-control @error('frequency') is-invalid @enderror"
                                   value="{{ old('frequency') }}" placeholder="e.g. Monthly, Weekly, One-Time">
                            @error('frequency') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Approximate Value (₹)</label>
                        <input type="number" step="0.01" min="0" name="approximate_value"
                               class="form-control @error('approximate_value') is-invalid @enderror"
                               value="{{ old('approximate_value') }}" placeholder="0.00">
                        @error('approximate_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Approved Value</label>
                        <input type="text" name="approved_value"
                               class="form-control @error('approved_value') is-invalid @enderror"
                               value="{{ old('approved_value') }}" placeholder="Enter approved value or text note">
                        @error('approved_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold text-secondary">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(['Sent', 'Under Review', 'Approved', 'Rejected'] as $s)
                                <option value="{{ $s }}" @selected(old('status', 'Sent') === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success py-2 fw-semibold shadow-sm">
                    <i class="bi bi-check2-circle me-1"></i>Save Quotation
                </button>
                <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary">Cancel</a>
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
