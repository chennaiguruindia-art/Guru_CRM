<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Customer::with(['assignedTo'])->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('customer_code', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->input('customer_type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $customers = $query->paginate(15)->withQueryString();
        $users = User::where('status', 'active')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $customers,
            ]);
        }

        return view('customers.index', compact('customers', 'users'));
    }

    public function create(): View
    {
        $users = User::where('status', 'active')->get();
        return view('customers.create', compact('users'));
    }

    public function store(CustomerRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['customer_code'] = Customer::generateCode();

        // Stamped rather than chosen, the same way a Visit is: a client belongs
        // to the person who brought it in and to the branch they work out of,
        // so App\Models\Scopes\RecordVisibilityScope can hold the whole CRM to
        // one rule and a crafted form post cannot move one onto someone else's
        // patch.
        $data['created_by_id'] = auth()->id();
        $data['branch_id'] = auth()->user()->branchId();

        $customer = Customer::create($data);

        AuditLogger::log('create', 'customers', $customer->id, null, $customer->toArray());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Client created successfully',
                'data' => $customer,
            ], 201);
        }

        return redirect()->route('customers.show', $customer)->with('success', 'Client profile created successfully!');
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'assignedTo',
            'contacts',
            'quotations.items',
            'projects',
            'invoices',
            'payments',
            'maintenanceContracts',
            'complaints',
        ]);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        $users = User::where('status', 'active')->get();
        return view('customers.edit', compact('customer', 'users'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $old = $customer->toArray();
        $customer->update($request->validated());

        AuditLogger::log('update', 'customers', $customer->id, $old, $customer->fresh()->toArray());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Client updated successfully',
                'data' => $customer,
            ]);
        }

        return redirect()->route('customers.show', $customer)->with('success', 'Client details updated successfully!');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $id = $customer->id;
        $customer->delete();

        AuditLogger::log('delete', 'customers', $id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Client archived successfully',
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Client archived successfully.');
    }

    /**
     * Download a sample CSV template for bulk importing clients.
     */
    public function downloadSampleTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sample_clients_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Client Name',
                'Client Type',
                'Company Name',
                'Contact Person',
                'Phone',
                'WhatsApp',
                'Email',
                'GST Number',
                'PAN Number',
                'Address',
                'City',
                'State',
                'Pincode',
                'Status',
                'Notes',
            ]);

            fputcsv($handle, [
                'Infosys Tech Park',
                'IT Company',
                'Infosys Limited',
                'Rajesh Kumar',
                '9840112233',
                '9840112233',
                'facilities@infosys.example.com',
                '33AAACI1234A1Z5',
                'AAACI1234A',
                'Plot 44, Sholinganallur OMR',
                'Chennai',
                'Tamil Nadu',
                '600119',
                'Active',
                'Annual landscaping & indoor plant maintenance',
            ]);

            fputcsv($handle, [
                'Brigade Gateway Residences',
                'Apartment',
                'Brigade Group',
                'Anitha Nair',
                '9880556677',
                '9880556677',
                'hoa@brigadegateway.example.com',
                '',
                '',
                'Dr Rajkumar Road, Malleshwaram',
                'Bangalore',
                'Karnataka',
                '560055',
                'Active',
                'Garden & terrace AMC client',
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Bulk import clients from an uploaded CSV / Excel-saved CSV file.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $filePath = $request->file('import_file')->getRealPath();
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return back()->with('error', 'Unable to open uploaded CSV file.');
        }

        // Strip UTF-8 BOM if present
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

        $allowedTypes = ['Individual', 'IT Company', 'Apartment', 'Villa', 'School', 'Hospital', 'Hotel', 'Factory', 'Corporate', 'Government', 'Other'];
        $allowedStatuses = ['Active', 'Inactive', 'Prospect', 'Blacklisted'];

        $imported = 0;
        $skipped = 0;
        $userId = auth()->id();
        $branchId = auth()->user()?->branchId();

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            $name = $getVal($row, ['clientname', 'name'], 0);
            $phone = $getVal($row, ['phone', 'phonenumber', 'mobile'], 4);

            if ($name === '' || $phone === '') {
                $skipped++;
                continue;
            }

            $rawType = $getVal($row, ['clienttype', 'type', 'customertype'], 1);
            $customerType = in_array($rawType, $allowedTypes, true) ? $rawType : 'Individual';

            $rawStatus = $getVal($row, ['status'], 13);
            $status = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'Active';

            $email = $getVal($row, ['email'], 6);
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = null;
            }

            Customer::create([
                'customer_code' => Customer::generateCode(),
                'name' => $name,
                'customer_type' => $customerType,
                'company_name' => $getVal($row, ['companyname', 'company'], 2) ?: null,
                'contact_person' => $getVal($row, ['contactperson', 'contact'], 3) ?: null,
                'phone' => $phone,
                'whatsapp' => $getVal($row, ['whatsapp', 'whatsappnumber'], 5) ?: null,
                'email' => $email ?: null,
                'gst_number' => $getVal($row, ['gstnumber', 'gst'], 7) ?: null,
                'pan' => $getVal($row, ['pannumber', 'pan'], 8) ?: null,
                'address' => $getVal($row, ['address'], 9) ?: null,
                'city' => $getVal($row, ['city'], 10) ?: null,
                'state' => $getVal($row, ['state'], 11) ?: 'Tamil Nadu',
                'pincode' => $getVal($row, ['pincode', 'pin', 'zip'], 12) ?: null,
                'status' => $status,
                'notes' => $getVal($row, ['notes', 'remarks'], 14) ?: null,
                'created_by_id' => $userId,
                'branch_id' => $branchId,
            ]);

            $imported++;
        }

        fclose($handle);

        AuditLogger::log('import', 'customers', 0, null, [
            'imported' => $imported,
            'skipped' => $skipped,
        ]);

        $msg = "{$imported} client(s) imported successfully!";
        if ($skipped > 0) {
            $msg .= " ({$skipped} row(s) skipped due to missing Name or Phone.)";
        }

        return back()->with($imported > 0 ? 'success' : 'error', $msg);
    }
}
