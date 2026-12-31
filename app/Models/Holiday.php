<?php

namespace App\Models;

use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class Holiday extends Model
{
    protected $fillable = [
        'branch_id',
        'title',
        'date',
        'type',
        'is_paid',
        'description',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'is_paid' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Find a holiday matching the given date and branch (branch-specific takes precedence over global).
     */
    public static function forDateAndBranch(string $date, ?int $branchId = null, bool $paidOnly = false): ?self
    {
        $query = static::whereDate('date', $date)
            ->where(function ($q) use ($branchId) {
                $q->whereNull('branch_id');
                if ($branchId) {
                    $q->orWhere('branch_id', $branchId);
                }
            });

        if ($paidOnly) {
            $query->where('is_paid', true);
        }

        // Prefer branch-specific holiday over global (branch_id IS NULL)
        return $query->orderByRaw('CASE WHEN branch_id IS NULL THEN 1 ELSE 0 END')->first();
    }

    /**
     * Return holidays for a YYYY-MM month keyed by 'Y-m-d' for the given branch (or all if null).
     *
     * @return \Illuminate\Support\Collection<string, self>
     */
    public static function forMonth(string $yearMonth, ?int $branchId = null, bool $paidOnly = false): \Illuminate\Support\Collection
    {
        try {
            $monthDate = Carbon::createFromFormat('!Y-m', $yearMonth, 'Asia/Kolkata');
        } catch (\Throwable $e) {
            $monthDate = now('Asia/Kolkata');
        }

        $query = static::whereBetween('date', [
            $monthDate->copy()->startOfMonth()->toDateString(),
            $monthDate->copy()->endOfMonth()->toDateString(),
        ])->where(function ($q) use ($branchId) {
            $q->whereNull('branch_id');
            if ($branchId) {
                $q->orWhere('branch_id', $branchId);
            }
        });

        if ($paidOnly) {
            $query->where('is_paid', true);
        }

        /** @var Collection<int, self> $rows */
        $rows = $query->orderByRaw('CASE WHEN branch_id IS NULL THEN 0 ELSE 1 END')->get();

        // Key by date; later branch-specific row overwrites global row if both exist
        return $rows->keyBy(fn (self $h) => Carbon::parse($h->date)->toDateString());
    }

    /**
     * Auto-mark active employees' attendance as Holiday (Paid Leave) for this holiday date.
     */
    public function syncAttendance(): void
    {
        if (! $this->is_paid) {
            return;
        }

        $date = Carbon::parse($this->date)->toDateString();

        $empQuery = Employee::where('status', 'active');
        if ($this->branch_id) {
            $empQuery->where('branch_id', $this->branch_id);
        }

        $employeeIds = $empQuery->pluck('id');
        if ($employeeIds->isEmpty()) {
            return;
        }

        $existing = Attendance::whereIn('employee_id', $employeeIds)
            ->whereDate('date', $date)
            ->get()
            ->keyBy('employee_id');

        foreach ($employeeIds as $empId) {
            $att = $existing->get($empId);
            if ($att && in_array($att->status, ['Present', 'Half-Day'], true)) {
                continue;
            }

            Attendance::updateOrCreate(
                ['employee_id' => $empId, 'date' => $date],
                [
                    'status' => 'Holiday',
                    'notes' => 'Holiday: ' . $this->title,
                ]
            );
        }
    }

    /**
     * Remove auto-marked Holiday attendance rows for this holiday.
     */
    public function clearAutoAttendance(): void
    {
        $date = Carbon::parse($this->date)->toDateString();

        $attQuery = Attendance::whereDate('date', $date)
            ->where('status', 'Holiday')
            ->where('notes', 'Holiday: ' . $this->title);

        if ($this->branch_id) {
            $empIds = Employee::where('branch_id', $this->branch_id)->pluck('id');
            $attQuery->whereIn('employee_id', $empIds);
        }

        $attQuery->delete();
    }

    /**
     * Send FCM push notification to active employees affected by this holiday.
     *
     * @param  string  $mode  'announced' or 'today'
     * @return array{sent: int, failed: int}
     */
    public function notifyEmployees(string $mode = 'announced'): array
    {
        try {
            $fcm = app(FcmService::class);
            if (! $fcm->isConfigured()) {
                return ['sent' => 0, 'failed' => 0];
            }

            $empQuery = Employee::where('status', 'active')
                ->whereNotNull('user_id');

            if ($this->branch_id) {
                $empQuery->where('branch_id', $this->branch_id);
            }

            $userIds = $empQuery->pluck('user_id')->unique()->values()->all();
            if (empty($userIds)) {
                return ['sent' => 0, 'failed' => 0];
            }

            $dateCarbon = Carbon::parse($this->date, 'Asia/Kolkata');
            $formattedDate = $dateCarbon->format('d M Y');
            $dateStr = $dateCarbon->toDateString();

            if ($mode === 'today' || ($mode === 'announced' && $dateCarbon->isToday())) {
                $title = 'Today is a Holiday! 🎉';
                $body = $this->is_paid
                    ? "Today ({$formattedDate}) is {$this->title}. Enjoy your Paid Holiday!"
                    : "Today ({$formattedDate}) is {$this->title}. Enjoy your holiday!";
                $type = $mode === 'today' ? 'holiday_today' : 'holiday_announced';
            } else {
                $title = "Holiday Announced: {$this->title}";
                $body = "Holiday declared on {$formattedDate} ({$this->title}).";
                $type = 'holiday_announced';
            }

            $result = $fcm->sendToUsers($userIds, $title, $body, [
                'type' => $type,
                'holiday_id' => (string) $this->id,
                'date' => $dateStr,
                'title' => $this->title,
            ]);

            return [
                'sent' => (int) ($result['sent'] ?? 0),
                'failed' => (int) ($result['failed'] ?? 0),
            ];
        } catch (\Throwable $e) {
            Log::warning('Holiday FCM notification failed: ' . $e->getMessage(), [
                'holiday_id' => $this->id,
                'mode' => $mode,
            ]);

            return ['sent' => 0, 'failed' => 0];
        }
    }
}
