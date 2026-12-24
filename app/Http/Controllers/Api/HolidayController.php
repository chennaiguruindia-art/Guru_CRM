<?php

namespace App\Http\Controllers\Api;

use App\Models\Holiday;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HolidayController extends BaseApiController
{
    /**
     * Employee Portal: list holidays for the authenticated user's branch (plus global holidays).
     */
    public function portalIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchId = $user?->branchId();
        $year = (int) $request->input('year', now('Asia/Kolkata')->year);

        $holidays = Holiday::with('branch:id,name')
            ->whereYear('date', $year)
            ->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id');
                if ($branchId) {
                    $q->orWhere('branch_id', $branchId);
                }
            })
            ->orderBy('date')
            ->get()
            ->map(fn (Holiday $h) => $this->formatHoliday($h));

        return $this->successResponse($holidays, 'Holidays loaded');
    }

    /**
     * Super Admin: list all holidays with optional year and branch filters.
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $year = (int) $request->input('year', now('Asia/Kolkata')->year);
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $query = Holiday::with('branch:id,name')
            ->whereYear('date', $year)
            ->orderBy('date');

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $branchId);
            });
        }

        $holidays = $query->get()->map(fn (Holiday $h) => $this->formatHoliday($h));

        return $this->successResponse($holidays, 'Holidays loaded');
    }

    /**
     * Super Admin: create or update a holiday and auto-mark Paid Holiday attendance.
     */
    public function store(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'date' => ['required', 'date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'type' => ['nullable', 'in:public,company,optional'],
            'is_paid' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $branchId = ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        $date = Carbon::parse($validated['date'])->toDateString();
        $isPaid = $request->has('is_paid') ? $request->boolean('is_paid') : true;

        $holiday = Holiday::updateOrCreate(
            ['branch_id' => $branchId, 'date' => $date],
            [
                'title' => trim($validated['title']),
                'type' => $validated['type'] ?? 'public',
                'is_paid' => $isPaid,
                'description' => $validated['description'] ?? null,
                'created_by' => $request->user()->id,
            ]
        );

        $holiday->syncAttendance();
        $holiday->notifyEmployees('announced');

        AuditLogger::log('create', 'holidays', $holiday->id, null, [
            'title' => $holiday->title,
            'date' => $date,
            'branch_id' => $branchId,
            'is_paid' => $isPaid,
        ]);

        return $this->successResponse(
            $this->formatHoliday($holiday->load('branch:id,name')),
            "Holiday \"{$holiday->title}\" saved and attendance marked as Paid Holiday.",
            201
        );
    }

    /**
     * Super Admin: delete a holiday and clean up auto-marked Holiday attendance rows.
     */
    public function destroy(Request $request, Holiday $holiday): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $holiday->clearAutoAttendance();

        $holidayId = $holiday->id;
        $title = $holiday->title;
        $date = Carbon::parse($holiday->date)->toDateString();
        $holiday->delete();

        AuditLogger::log('delete', 'holidays', $holidayId, null, ['title' => $title, 'date' => $date]);

        return $this->successResponse(null, "Holiday \"{$title}\" deleted.");
    }

    protected function formatHoliday(Holiday $holiday): array
    {
        return [
            'id' => $holiday->id,
            'title' => $holiday->title,
            'date' => $holiday->date?->toDateString(),
            'day' => $holiday->date?->format('l'),
            'type' => $holiday->type,
            'is_paid' => (bool) $holiday->is_paid,
            'branch_id' => $holiday->branch_id,
            'branch_name' => $holiday->branch?->name ?? 'All Branches',
            'description' => $holiday->description,
        ];
    }

    protected function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->hasRole('super-admin'), 403, 'Only Super Admin can manage holidays.');
    }
}
