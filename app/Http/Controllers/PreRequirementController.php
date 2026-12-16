<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PreRequirement;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PreRequirementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isSuperAdmin = $user !== null && $user->hasRole('super-admin');

        $branches = $isSuperAdmin
            ? Branch::where('status', 'active')->orderBy('name')->get()
            : collect();

        $selectedBranchId = $isSuperAdmin && $request->filled('branch_id')
            ? (int) $request->input('branch_id')
            : null;

        $baseQuery = PreRequirement::query();
        if (! $isSuperAdmin) {
            if ($user?->branch_id) {
                $baseQuery->where('branch_id', $user->branch_id);
            }
        } elseif ($selectedBranchId) {
            $baseQuery->where('branch_id', $selectedBranchId);
        }

        $query = (clone $baseQuery)->with(['creator', 'approver', 'branch'])
            ->latest('requirement_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('details', 'like', "%{$search}%")
                  ->orWhere('payment_remarks', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['Pending', 'Approved', 'Cancelled'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date')) {
            $query->whereDate('requirement_date', $request->input('date'));
        }

        $preRequirements = $query->paginate(20)->withQueryString();

        $approvedExpectedTotal = (clone $baseQuery)->where('status', 'Approved')->sum('cost');
        $approvedPaidTotal = (clone $baseQuery)->where('status', 'Approved')->sum('paid_amount');
        $pendingTotal = (clone $baseQuery)->where('status', 'Pending')->sum('cost');

        $summary = [
            'pending_count' => (clone $baseQuery)->where('status', 'Pending')->count(),
            'pending_total' => $pendingTotal,
            'approved_count' => (clone $baseQuery)->where('status', 'Approved')->count(),
            'approved_expected_total' => $approvedExpectedTotal,
            'approved_total' => $approvedPaidTotal,
            'total_expected' => $pendingTotal + $approvedExpectedTotal,
            'difference_total' => $approvedExpectedTotal - $approvedPaidTotal,
            'cancelled_count' => (clone $baseQuery)->where('status', 'Cancelled')->count(),
        ];

        return view('pre-requirements.index', compact(
            'preRequirements',
            'summary',
            'isSuperAdmin',
            'branches',
            'selectedBranchId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'requirement_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
            'cost' => ['required', 'numeric', 'min:0.01'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $user = $request->user();
        $isSuperAdmin = $user !== null && $user->hasRole('super-admin');

        $item = PreRequirement::create([
            'branch_id' => $isSuperAdmin ? ($validated['branch_id'] ?? $user?->branch_id) : $user?->branch_id,
            'requirement_date' => $validated['requirement_date'],
            'title' => $validated['title'],
            'details' => $validated['details'] ?? null,
            'cost' => $validated['cost'],
            'status' => 'Pending',
            'created_by' => $user?->id,
        ]);

        AuditLogger::log('create', 'pre_requirements', $item->id);

        return redirect()->route('pre-requirements.index')->with('success', 'Daily pre-requirement added successfully.');
    }

    public function update(Request $request, PreRequirement $preRequirement): RedirectResponse
    {
        $user = $request->user();
        $isSuperAdmin = $user !== null && $user->hasRole('super-admin');

        if (! $isSuperAdmin && $preRequirement->status !== 'Pending') {
            return redirect()->route('pre-requirements.index')
                ->with('error', 'Only pending pre-requirements can be edited.');
        }

        if (! $isSuperAdmin && $user?->branch_id && $preRequirement->branch_id && $preRequirement->branch_id !== $user->branch_id) {
            abort(403);
        }

        $validated = $request->validate([
            'requirement_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
            'cost' => ['required', 'numeric', 'min:0.01'],
        ]);

        $preRequirement->update($validated);
        AuditLogger::log('update', 'pre_requirements', $preRequirement->id);

        return redirect()->route('pre-requirements.index')->with('success', 'Pre-requirement updated successfully.');
    }

    public function process(Request $request, PreRequirement $preRequirement): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $user->hasRole('super-admin')) {
            abort(403, 'Only Super Admin can pay, attach proof, and approve or cancel pre-requirements.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Approved,Cancelled'],
            'paid_amount' => ['nullable', 'required_if:status,Approved', 'numeric', 'min:0'],
            'payment_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'payment_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $imagePath = $preRequirement->payment_image;
        $imageUploadedAt = $preRequirement->payment_image_uploaded_at;
        if ($request->hasFile('payment_image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('payment_image')->store('pre-requirements/payments', 'public');
            $imageUploadedAt = now();
        }

        $isApproved = $validated['status'] === 'Approved';

        $preRequirement->update([
            'status' => $validated['status'],
            'paid_amount' => $isApproved ? ($validated['paid_amount'] ?? $preRequirement->cost) : null,
            'payment_image' => $imagePath,
            'payment_image_uploaded_at' => $imageUploadedAt,
            'payment_remarks' => $validated['payment_remarks'] ?? null,
            'approved_by' => $user->id,
            'paid_at' => $isApproved ? now() : null,
        ]);

        AuditLogger::log('process', 'pre_requirements', $preRequirement->id);

        $label = $isApproved ? 'approved and marked as paid' : 'cancelled';
        return redirect()->route('pre-requirements.index')->with('success', "Pre-requirement {$label}.");
    }

    public function destroy(Request $request, PreRequirement $preRequirement): RedirectResponse
    {
        $user = $request->user();
        $isSuperAdmin = $user !== null && $user->hasRole('super-admin');

        if (! $isSuperAdmin && $preRequirement->status !== 'Pending') {
            return redirect()->route('pre-requirements.index')
                ->with('error', 'Only pending pre-requirements can be deleted.');
        }

        if (! $isSuperAdmin && $user?->branch_id && $preRequirement->branch_id && $preRequirement->branch_id !== $user->branch_id) {
            abort(403);
        }

        if ($preRequirement->payment_image && Storage::disk('public')->exists($preRequirement->payment_image)) {
            Storage::disk('public')->delete($preRequirement->payment_image);
        }

        AuditLogger::log('delete', 'pre_requirements', $preRequirement->id);
        $preRequirement->delete();

        return redirect()->route('pre-requirements.index')->with('success', 'Pre-requirement deleted.');
    }
}
