<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuotationRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Quotation;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuotationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $query = Quotation::with(['customer', 'salesPerson', 'branch'])->orderBy('id', 'asc');

        if ($user && ! $user->canSeeAllBranches()) {
            $branchId = $user->branchId();
            if ($branchId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('branch_id', $branchId);
            }
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%")
                  ->orWhere('contact', 'like', "%{$search}%")
                  ->orWhere('type_of_service', 'like', "%{$search}%")
                  ->orWhere('area', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $quotations = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $quotations,
            ]);
        }

        session(['quotations_return_url' => $request->fullUrl()]);

        $branches = $user && $user->canSeeAllBranches()
            ? Branch::where('status', 'active')->orderBy('name')->get()
            : collect();

        return view('quotations.index', compact('quotations', 'branches'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $customerId = $request->query('customer_id');
        $customerQuery = Customer::where('status', 'Active')->orderBy('name');
        if ($user && ! $user->canSeeAllBranches()) {
            $customerQuery->where('branch_id', $user->branchId());
        }
        $customers = $customerQuery->get();
        $nextQuotationNumber = Quotation::generateNumber();

        return view('quotations.create', compact('customers', 'customerId', 'nextQuotationNumber'));
    }

    public function store(QuotationRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $quotation = DB::transaction(function () use ($validated, $request) {
            $customer = ! empty($validated['customer_id'])
                ? Customer::find($validated['customer_id'])
                : null;

            $clientName = $validated['client_name'] ?? $customer?->name;
            $clientAddress = $validated['client_address'] ?? $customer?->address;
            $contact = $validated['contact'] ?? $customer?->phone;

            $approxValue = isset($validated['approximate_value']) && $validated['approximate_value'] !== ''
                ? (float) $validated['approximate_value']
                : 0.0;

            $items = $validated['items'] ?? [];
            $subtotal = $approxValue;
            $grandTotal = $approxValue;
            $discountType = $validated['discount_type'] ?? 'fixed';
            $discountValue = (float) ($validated['discount_value'] ?? 0);
            $discountAmount = 0.0;
            $taxPercent = (float) ($validated['tax_percent'] ?? 0);
            $taxAmount = 0.0;
            $itemsData = [];

            if (! empty($items)) {
                $subtotal = 0.0;
                foreach ($items as $item) {
                    $qty = (float) $item['quantity'];
                    $price = (float) $item['unit_price'];
                    $discount = (float) ($item['discount'] ?? 0);
                    $itemTaxPct = (float) ($item['tax_percent'] ?? 18);

                    $lineTotal = ($qty * $price) - $discount;
                    $lineTax = ($lineTotal * $itemTaxPct) / 100;
                    $lineGrand = $lineTotal + $lineTax;
                    $subtotal += $lineTotal;

                    $itemsData[] = [
                        'item_type' => $item['item_type'],
                        'item_name' => $item['item_name'],
                        'description' => $item['description'] ?? null,
                        'quantity' => $qty,
                        'unit' => $item['unit'],
                        'unit_price' => $price,
                        'discount' => $discount,
                        'tax_percent' => $itemTaxPct,
                        'total_amount' => $lineGrand,
                    ];
                }

                $discountAmount = $discountType === 'percentage'
                    ? ($subtotal * $discountValue) / 100
                    : $discountValue;
                $taxableAmount = max(0, $subtotal - $discountAmount);
                $taxAmount = ($taxableAmount * $taxPercent) / 100;
                $grandTotal = $taxableAmount + $taxAmount;
            }

            $quotation = Quotation::create([
                'quotation_number' => ! empty($validated['quotation_number']) ? trim($validated['quotation_number']) : Quotation::generateNumber(),
                'customer_id' => $customer?->id,
                'client_name' => $clientName,
                'client_address' => $clientAddress,
                'contact' => $contact,
                'type_of_service' => $validated['type_of_service'] ?? null,
                'area' => $validated['area'] ?? null,
                'frequency' => $validated['frequency'] ?? null,
                'approximate_value' => $approxValue,
                'approved_value' => $validated['approved_value'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'branch_id' => $request->user()?->canSeeAllBranches()
                    ? ($request->input('branch_id') ?: ($customer?->branch_id ?? auth()->user()?->branchId()))
                    : auth()->user()?->branchId(),
                'date' => $validated['date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'sales_person_id' => $validated['sales_person_id'] ?? auth()->id(),
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'terms_conditions' => $validated['terms_conditions'] ?? null,
                'notes' => $validated['remarks'] ?? ($validated['notes'] ?? null),
                'status' => $validated['status'],
            ]);

            foreach ($itemsData as $item) {
                $quotation->items()->create($item);
            }

            return $quotation;
        });

        AuditLogger::log('create', 'quotations', $quotation->id, null, $quotation->toArray());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Quotation created successfully',
                'data' => $quotation->load('items'),
            ], 201);
        }

        return redirect()->route('quotations.show', $quotation)->with('success', 'Quotation created successfully!');
    }

    public function show(Request $request, Quotation $quotation): View
    {
        $this->authorizeBranchAccess($request, $quotation);
        $quotation->load(['customer', 'salesPerson', 'items', 'branch']);
        $returnUrl = $this->resolveReturnUrl($request);
        return view('quotations.show', compact('quotation', 'returnUrl'));
    }

    public function edit(Request $request, Quotation $quotation): View
    {
        $this->authorizeBranchAccess($request, $quotation);
        $user = $request->user();
        $customerQuery = Customer::where('status', 'Active')->orderBy('name');
        if ($user && ! $user->canSeeAllBranches()) {
            $customerQuery->where('branch_id', $user->branchId());
        }
        $customers = $customerQuery->get();
        $returnUrl = $this->resolveReturnUrl($request);
        return view('quotations.edit', compact('quotation', 'customers', 'returnUrl'));
    }

    public function update(QuotationRequest $request, Quotation $quotation): RedirectResponse|JsonResponse
    {
        $this->authorizeBranchAccess($request, $quotation);
        $validated = $request->validated();
        $old = $quotation->toArray();

        $customer = ! empty($validated['customer_id'])
            ? Customer::find($validated['customer_id'])
            : null;

        $approxValue = isset($validated['approximate_value']) && $validated['approximate_value'] !== ''
            ? (float) $validated['approximate_value']
            : 0.0;

        $quotation->update([
            'quotation_number' => ! empty($validated['quotation_number']) ? trim($validated['quotation_number']) : $quotation->quotation_number,
            'customer_id' => $customer?->id,
            'date' => $validated['date'],
            'client_name' => $validated['client_name'] ?? $customer?->name,
            'client_address' => $validated['client_address'] ?? $customer?->address,
            'contact' => $validated['contact'] ?? $customer?->phone,
            'type_of_service' => $validated['type_of_service'] ?? null,
            'area' => $validated['area'] ?? null,
            'frequency' => $validated['frequency'] ?? null,
            'approximate_value' => $approxValue,
            'approved_value' => $validated['approved_value'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'notes' => $validated['remarks'] ?? ($validated['notes'] ?? null),
            'subtotal' => $approxValue,
            'grand_total' => $approxValue,
            'status' => $validated['status'],
        ]);

        AuditLogger::log('update', 'quotations', $quotation->id, $old, $quotation->fresh()->toArray());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Quotation updated successfully',
                'data' => $quotation,
            ]);
        }

        return redirect($this->resolveReturnUrl($request))->with('success', 'Quotation updated successfully!');
    }

    public function print(Request $request, Quotation $quotation): View
    {
        $this->authorizeBranchAccess($request, $quotation);
        $quotation->load(['customer', 'salesPerson', 'items']);
        return view('quotations.print', compact('quotation'));
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse|JsonResponse
    {
        $this->authorizeBranchAccess($request, $quotation);
        $validated = $request->validate([
            'status' => ['required', 'in:Sent,Under Review,Approved,Rejected'],
        ]);

        $quotation->update(['status' => $validated['status']]);

        AuditLogger::log('status_change', 'quotations', $quotation->id, null, ['status' => $validated['status']]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Quotation status updated to ' . $validated['status'],
                'data' => $quotation,
            ]);
        }

        return back()->with('success', 'Quotation status updated successfully.');
    }

    /**
     * Move a quotation into Prospectors (Lead channel = Prospectors).
     */
    public function moveToProspector(Request $request, Quotation $quotation): RedirectResponse|JsonResponse
    {
        $this->authorizeBranchAccess($request, $quotation);

        $leadName = $quotation->client_name ?: ($quotation->customer?->name ?? 'Prospect');
        $remarksText = trim('From Quotation: ' . $quotation->quotation_number . ($quotation->remarks ? ' | ' . $quotation->remarks : ''));

        $lead = Lead::create([
            'lead_code' => Lead::generateCode($quotation->branch_id, Lead::CHANNELS['prospective_detail']),
            'name' => $leadName,
            'company_name' => $quotation->client_name,
            'phone' => $quotation->contact ?: ($quotation->customer?->phone ?? '—'),
            'address' => $quotation->client_address,
            'area' => $quotation->area,
            'interested_service' => $quotation->type_of_service,
            'expected_value' => $quotation->approximate_value,
            'remarks' => $remarksText,
            'source' => Lead::CHANNELS['prospective_detail'],
            'status' => 'Qualified',
            'priority' => 'Medium',
            'branch_id' => $quotation->branch_id,
            'assigned_to_id' => $quotation->sales_person_id ?? auth()->id(),
            'created_by_id' => auth()->id(),
        ]);

        AuditLogger::log('prospector', 'quotations', $quotation->id, null, ['lead_id' => $lead->id]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Quotation moved to Prospectors successfully',
                'data' => $lead,
            ]);
        }

        return redirect()->route('prospective_details.index')
            ->with('success', "Quotation {$quotation->quotation_number} moved to Prospectors!");
    }

    /**
     * Convert a quotation into a Client (Convertors).
     */
    public function convertToClient(Request $request, Quotation $quotation): RedirectResponse|JsonResponse
    {
        $this->authorizeBranchAccess($request, $quotation);

        $customer = $quotation->customer;
        if (! $customer) {
            $clientName = $quotation->client_name ?: 'Client';
            $notesText = trim('Converted from Quotation: ' . $quotation->quotation_number . ($quotation->remarks ? ' | ' . $quotation->remarks : ''));

            $customer = Customer::create([
                'customer_code' => Customer::generateCode(),
                'customer_type' => $request->input('customer_type', 'Company'),
                'name' => $clientName,
                'company_name' => $quotation->client_name,
                'phone' => $quotation->contact ?: '—',
                'address' => $quotation->client_address,
                'city' => $quotation->area,
                'status' => 'Active',
                'branch_id' => $quotation->branch_id,
                'assigned_to_id' => $quotation->sales_person_id ?? auth()->id(),
                'created_by_id' => auth()->id(),
                'notes' => $notesText,
            ]);
        }

        $quotation->update([
            'customer_id' => $customer->id,
            'status' => 'Approved',
        ]);

        AuditLogger::log('convert', 'quotations', $quotation->id, null, ['customer_id' => $customer->id]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Quotation converted to Client successfully',
                'data' => $customer,
            ]);
        }

        return redirect()->route('customers.show', $customer)
            ->with('success', "Quotation {$quotation->quotation_number} converted to Client successfully!");
    }

    public function destroy(Request $request, Quotation $quotation): RedirectResponse|JsonResponse
    {
        $this->authorizeBranchAccess($request, $quotation);
        $id = $quotation->id;
        $quotation->delete();

        AuditLogger::log('delete', 'quotations', $id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Quotation deleted successfully',
            ]);
        }

        return redirect($this->resolveReturnUrl($request))->with('success', 'Quotation removed successfully.');
    }

    /**
     * Download a sample CSV template for bulk importing quotations.
     */
    public function downloadSampleTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sample_quotations_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Quotation Number',
                'Date (YYYY-MM-DD)',
                'Client Name',
                'Client Address',
                'Contact',
                'Type of Service',
                'Area',
                'Frequency',
                'Approximate Value',
                'Approved Value',
                'Status',
                'Remarks',
                'Branch',
            ]);

            fputcsv($handle, [
                'QT-' . now('Asia/Kolkata')->format('Y') . '-0001',
                now('Asia/Kolkata')->format('Y-m-d'),
                'Infosys Tech Park',
                'Plot 44, Sholinganallur OMR, Chennai',
                '9840112233',
                'Indoor Plants & Landscaping AMC',
                '15000 Sq.ft',
                'Monthly',
                '45000',
                '42000 Agreed',
                'Approved',
                'Approved by Facility Manager',
                'Chennai',
            ]);

            fputcsv($handle, [
                'QT-' . now('Asia/Kolkata')->format('Y') . '-0002',
                now('Asia/Kolkata')->format('Y-m-d'),
                'Brigade Gateway Residences',
                'Dr Rajkumar Road, Malleshwaram, Bangalore',
                '9880556677',
                'Terrace Garden Maintenance',
                '8500 Sq.ft',
                'Weekly',
                '28000',
                'Pending Approval',
                'Sent',
                'Proposal shared over email',
                'Bangalore',
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Bulk import quotations from an uploaded CSV / Excel-saved CSV file.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $filePath = $request->file('import_file')->getRealPath();
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return back()->with('error', 'Unable to open uploaded CSV file.');
        }

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $rawHeader = fgetcsv($handle);
        if (! $rawHeader) {
            fclose($handle);
            return back()->with('error', 'Uploaded CSV file is empty.');
        }

        $headerMap = [];
        foreach ($rawHeader as $idx => $colName) {
            $normalized = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string) $colName)));
            $headerMap[$normalized] = $idx;
        }

        $getVal = function (array $row, array $keys, int $fallbackIdx) use ($headerMap): string {
            foreach ($keys as $k) {
                if (isset($headerMap[$k]) && isset($row[$headerMap[$k]])) {
                    return trim((string) $row[$headerMap[$k]]);
                }
            }
            return isset($row[$fallbackIdx]) ? trim((string) $row[$fallbackIdx]) : '';
        };

        $allowedStatuses = ['Sent', 'Under Review', 'Approved', 'Rejected'];
        $imported = 0;
        $skipped = 0;
        $duplicateSkipped = 0;
        $user = $request->user();
        $userId = auth()->id();
        $canSeeAllBranches = $user && $user->canSeeAllBranches();
        $defaultBranchId = $canSeeAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : $user?->branchId())
            : $user?->branchId();
        $allBranches = $canSeeAllBranches ? Branch::all() : collect();

        $hasQuotationNumberCol = isset($headerMap['quotationnumber'])
            || isset($headerMap['quotationno'])
            || isset($headerMap['quoteno'])
            || isset($headerMap['qtno']);
        $offset = $hasQuotationNumberCol ? 1 : 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            $clientName = $getVal($row, ['clientname', 'client', 'name'], 1 + $offset);
            if ($clientName === '') {
                $skipped++;
                continue;
            }

            $quotationNumber = '';
            if ($hasQuotationNumberCol) {
                $quotationNumber = $getVal($row, ['quotationnumber', 'quotationno', 'quoteno', 'qtno'], 0);
            }
            if ($quotationNumber !== '') {
                if (Quotation::withTrashed()->where('quotation_number', $quotationNumber)->exists()) {
                    $duplicateSkipped++;
                    continue;
                }
            } else {
                $quotationNumber = Quotation::generateNumber();
            }

            $rawDate = $getVal($row, ['date', 'dateyyyymmdd', 'quotationdate'], 0 + $offset);
            try {
                $parsedDate = $rawDate !== '' ? Carbon::parse(str_replace('/', '-', $rawDate))->toDateString() : now('Asia/Kolkata')->toDateString();
            } catch (\Throwable $e) {
                $parsedDate = now('Asia/Kolkata')->toDateString();
            }

            $rawApprox = preg_replace('/[^0-9.]/', '', $getVal($row, ['approximatevalue', 'approxvalue', 'amount'], 7 + $offset));
            $approxValue = $rawApprox !== '' ? (float) $rawApprox : 0.0;

            $rawStatus = $getVal($row, ['status'], 9 + $offset);
            $status = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'Sent';

            $remarks = $getVal($row, ['remarks', 'notes'], 10 + $offset) ?: null;

            $customerQuery = Customer::where('name', $clientName);
            if (! $canSeeAllBranches && $defaultBranchId) {
                $customerQuery->where('branch_id', $defaultBranchId);
            }
            $matchedCustomer = $customerQuery->first();

            $rowBranchId = $defaultBranchId;
            if ($canSeeAllBranches) {
                $rawBranch = $getVal($row, ['branch', 'branchname', 'branchcode'], 11 + $offset);
                if ($rawBranch !== '') {
                    $matchedBranch = $allBranches->first(function ($b) use ($rawBranch) {
                        return strcasecmp($b->name, $rawBranch) === 0
                            || strcasecmp((string) $b->code, $rawBranch) === 0
                            || strcasecmp($b->display_name, $rawBranch) === 0;
                    });
                    if ($matchedBranch) {
                        $rowBranchId = $matchedBranch->id;
                    }
                } elseif (! $rowBranchId && $matchedCustomer?->branch_id) {
                    $rowBranchId = $matchedCustomer->branch_id;
                }
            }

            Quotation::create([
                'quotation_number' => $quotationNumber,
                'customer_id' => $matchedCustomer?->id,
                'date' => $parsedDate,
                'client_name' => $clientName,
                'client_address' => $getVal($row, ['clientaddress', 'address'], 2 + $offset) ?: null,
                'contact' => $getVal($row, ['contact', 'phone', 'mobile'], 3 + $offset) ?: null,
                'type_of_service' => $getVal($row, ['typeofservice', 'service', 'servicetype'], 4 + $offset) ?: null,
                'area' => $getVal($row, ['area'], 5 + $offset) ?: null,
                'frequency' => $getVal($row, ['frequency'], 6 + $offset) ?: null,
                'approximate_value' => $approxValue,
                'approved_value' => $getVal($row, ['approvedvalue', 'approvevalue'], 8 + $offset) ?: null,
                'status' => $status,
                'remarks' => $remarks,
                'notes' => $remarks,
                'subtotal' => $approxValue,
                'grand_total' => $approxValue,
                'sales_person_id' => $userId,
                'branch_id' => $rowBranchId,
            ]);

            $imported++;
        }

        fclose($handle);

        AuditLogger::log('import', 'quotations', 0, null, [
            'imported' => $imported,
            'skipped' => $skipped,
            'duplicate_skipped' => $duplicateSkipped,
        ]);

        $msg = "{$imported} quotation(s) imported successfully!";
        if ($skipped > 0) {
            $msg .= " ({$skipped} row(s) skipped due to missing Client Name.)";
        }
        if ($duplicateSkipped > 0) {
            $msg .= " ({$duplicateSkipped} row(s) skipped due to duplicate Quotation Number.)";
        }

        return back()->with($imported > 0 ? 'success' : 'error', $msg);
    }

    private function authorizeBranchAccess(Request $request, Quotation $quotation): void
    {
        $user = $request->user();
        if ($user && ! $user->canSeeAllBranches() && (int) $quotation->branch_id !== (int) $user->branchId()) {
            abort(403, 'Unauthorized access to quotation in another branch.');
        }
    }

    /**
     * Resolve a safe return URL back to the quotations list (preserving pagination & filters).
     */
    private function resolveReturnUrl(Request $request): string
    {
        $candidate = $request->input('return_url') ?: session('quotations_return_url');
        if (is_string($candidate) && $candidate !== '') {
            $parsed = parse_url($candidate);
            $path = $parsed['path'] ?? '';
            $host = $parsed['host'] ?? null;
            if (str_starts_with($path, '/quotations') && ($host === null || strcasecmp($host, $request->getHost()) === 0)) {
                return $candidate;
            }
        }

        return route('quotations.index');
    }
}
