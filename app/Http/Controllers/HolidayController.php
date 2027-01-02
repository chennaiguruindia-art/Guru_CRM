<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Holiday;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyRole(['super-admin', 'admin']), 403, 'Unauthorized.');

        $isSuperAdmin = $user->hasRole('super-admin');
        $selectedYear = (int) $request->input('year', now('Asia/Kolkata')->year);
        $selectedBranchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $branches = Branch::where('status', 'active')->orderBy('name')->get();

        $query = Holiday::with('branch')
            ->whereYear('date', $selectedYear)
            ->orderBy('date');

        if ($selectedBranchId) {
            $query->where(function ($q) use ($selectedBranchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $selectedBranchId);
            });
        }

        $holidays = $query->get();

        return view('hrm.holidays', compact(
            'holidays',
            'branches',
            'selectedYear',
            'selectedBranchId',
            'isSuperAdmin'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'date' => ['required', 'date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'type' => ['required', 'in:public,company,optional'],
            'is_paid' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $branchId = ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        $date = Carbon::parse($validated['date'])->toDateString();
        $isPaid = $request->boolean('is_paid', true);

        $holiday = Holiday::updateOrCreate(
            ['branch_id' => $branchId, 'date' => $date],
            [
                'title' => trim($validated['title']),
                'type' => $validated['type'],
                'is_paid' => $isPaid,
                'description' => $validated['description'] ?? null,
                'created_by' => $request->user()->id,
            ]
        );

        // Auto-mark attendance as Holiday (Paid Leave) for active employees on this date
        $holiday->syncAttendance();
        $holiday->notifyEmployees('announced');

        AuditLogger::log('create', 'holidays', $holiday->id, null, [
            'title' => $holiday->title,
            'date' => $date,
            'branch_id' => $branchId,
            'is_paid' => $isPaid,
        ]);

        return redirect()
            ->route('hrm.holidays.index', ['year' => Carbon::parse($date)->year])
            ->with('success', "Holiday \"{$holiday->title}\" saved and attendance automatically marked as Paid Holiday (no salary deduction).");
    }

    public function destroy(Request $request, Holiday $holiday): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $date = Carbon::parse($holiday->date)->toDateString();
        $year = Carbon::parse($holiday->date)->year;

        // Clean up auto-marked Holiday rows for this holiday
        $holiday->clearAutoAttendance();

        $title = $holiday->title;
        $holidayId = $holiday->id;
        $holiday->delete();

        AuditLogger::log('delete', 'holidays', $holidayId, null, ['title' => $title, 'date' => $date]);

        return redirect()
            ->route('hrm.holidays.index', ['year' => $year])
            ->with('success', "Holiday \"{$title}\" removed.");
    }

    protected function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->hasRole('super-admin'), 403, 'Only Super Admin can manage holidays.');
    }
}
