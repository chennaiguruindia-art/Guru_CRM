<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class EmployeeMonthlyAttendance extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_BRANCH_APPROVED = 'branch_approved';
    public const STATUS_APPROVED = 'approved';

    protected $table = 'employee_monthly_attendances';

    protected $fillable = [
        'user_id',
        'user_name',
        'employee_id',
        'employee_code',
        'branch_id',
        'branch',
        'month',
        'total_present',
        'total_absent',
        'no_of_permission',
        'paid_leave_balance_snapshot',
        'approved_paid_leave_days',
        'lop_days',
        'paid_days',
        'approval_status',
        'branch_approved_by',
        'branch_approved_at',
        'super_admin_approved_by',
        'super_admin_approved_at',
        'approval_remarks',
        'balance_deducted',
    ];

    protected $casts = [
        'total_present' => 'float',
        'total_absent' => 'float',
        'no_of_permission' => 'integer',
        'paid_leave_balance_snapshot' => 'float',
        'approved_paid_leave_days' => 'float',
        'lop_days' => 'float',
        'paid_days' => 'float',
        'branch_approved_at' => 'datetime',
        'super_admin_approved_at' => 'datetime',
        'balance_deducted' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branchModel(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function branchApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'branch_approved_by');
    }

    public function superAdminApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'super_admin_approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === self::STATUS_APPROVED;
    }

    public function isBranchApproved(): bool
    {
        return $this->approval_status === self::STATUS_BRANCH_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->approval_status === self::STATUS_PENDING || empty($this->approval_status);
    }

    public static function isMonthApprovedForEmployee(int $employeeId, string $salaryMonth): bool
    {
        return static::where('employee_id', $employeeId)
            ->where('month', $salaryMonth)
            ->where('approval_status', self::STATUS_APPROVED)
            ->exists();
    }

    /**
     * Approval is only unlocked after the month's last calendar day has passed (e.g. Jan 1 for December).
     */
    public static function canApproveMonth(string $salaryMonth): bool
    {
        try {
            $monthEnd = Carbon::createFromFormat('Y-m', $salaryMonth, 'Asia/Kolkata')->endOfMonth()->endOfDay();
            return now('Asia/Kolkata')->gt($monthEnd);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function approvalOpensDateLabel(string $salaryMonth): string
    {
        try {
            return Carbon::createFromFormat('Y-m', $salaryMonth, 'Asia/Kolkata')
                ->addMonthNoOverflow()
                ->startOfMonth()
                ->format('d M Y');
        } catch (\Throwable) {
            return 'Next Month';
        }
    }

    public function daysInMonth(): int
    {
        try {
            return Carbon::createFromFormat('Y-m', $this->month, 'Asia/Kolkata')->daysInMonth;
        } catch (\Throwable) {
            return 30;
        }
    }

    /**
     * Step 1: Branch Admin reviews and proposes approved paid leave days.
     * Does NOT deduct employee's paid leave balance until Super Admin final approves.
     */
    public function applyBranchApproval(User $approver, float $approvedPaidLeaveDays, ?string $remarks = null): void
    {
        $employee = $this->employee()->firstOrFail();
        $maxBalance = (float) ($employee->paid_leave_balance ?? 0);
        $maxAllowed = min((float) $this->total_absent, $maxBalance);
        $clamped = max(0.0, min($approvedPaidLeaveDays, $maxAllowed));

        $this->update([
            'paid_leave_balance_snapshot' => $maxBalance,
            'approved_paid_leave_days' => round($clamped, 1),
            'lop_days' => round(max(0.0, (float) $this->total_absent - $clamped), 1),
            'paid_days' => round(max(0.0, (float) $this->daysInMonth() - max(0.0, (float) $this->total_absent - $clamped)), 1),
            'approval_status' => self::STATUS_BRANCH_APPROVED,
            'branch_approved_by' => $approver->id,
            'branch_approved_at' => now(),
            'approval_remarks' => $remarks !== null ? trim($remarks) : $this->approval_remarks,
        ]);
    }

    /**
     * Step 2: Super Admin finalizes approval, locks record, computes LOP, and deducts Paid Leave balance once.
     */
    public function applyFinalApproval(User $approver, float $approvedPaidLeaveDays, ?string $remarks = null): void
    {
        DB::transaction(function () use ($approver, $approvedPaidLeaveDays, $remarks) {
            /** @var Employee $employee */
            $employee = Employee::lockForUpdate()->findOrFail($this->employee_id);
            $availableBalance = (float) ($employee->paid_leave_balance ?? 0);

            // If this row already deducted before, avoid double deduction
            if ($this->balance_deducted) {
                $effectiveBalance = $availableBalance + (float) $this->approved_paid_leave_days;
            } else {
                $effectiveBalance = $availableBalance;
            }

            $maxAllowed = min((float) $this->total_absent, $effectiveBalance);
            $clamped = round(max(0.0, min($approvedPaidLeaveDays, $maxAllowed)), 1);
            $lopDays = round(max(0.0, (float) $this->total_absent - $clamped), 1);
            $paidDays = round(max(0.0, (float) $this->daysInMonth() - $lopDays), 1);

            $employee->update([
                'paid_leave_balance' => round(max(0.0, $effectiveBalance - $clamped), 1),
            ]);

            $this->update([
                'paid_leave_balance_snapshot' => round($effectiveBalance, 1),
                'approved_paid_leave_days' => $clamped,
                'lop_days' => $lopDays,
                'paid_days' => $paidDays,
                'approval_status' => self::STATUS_APPROVED,
                'super_admin_approved_by' => $approver->id,
                'super_admin_approved_at' => now(),
                'branch_approved_by' => $this->branch_approved_by ?: $approver->id,
                'branch_approved_at' => $this->branch_approved_at ?: now(),
                'approval_remarks' => $remarks !== null ? trim($remarks) : $this->approval_remarks,
                'balance_deducted' => true,
            ]);
        });
    }

    /**
     * Reopen an approved/branch-approved record (Super Admin only).
     * Refunds deducted paid leave days back to employee's balance.
     */
    public function reopen(): void
    {
        DB::transaction(function () {
            if ($this->balance_deducted && (float) $this->approved_paid_leave_days > 0) {
                /** @var Employee|null $employee */
                $employee = Employee::lockForUpdate()->find($this->employee_id);
                if ($employee) {
                    $refunded = round((float) ($employee->paid_leave_balance ?? 0) + (float) $this->approved_paid_leave_days, 1);
                    $employee->update(['paid_leave_balance' => $refunded]);
                }
            }

            $this->update([
                'approved_paid_leave_days' => 0,
                'lop_days' => 0,
                'paid_days' => 0,
                'approval_status' => self::STATUS_PENDING,
                'branch_approved_by' => null,
                'branch_approved_at' => null,
                'super_admin_approved_by' => null,
                'super_admin_approved_at' => null,
                'balance_deducted' => false,
            ]);
        });
    }

    /**
     * Compute and sync active employees' monthly attendance data for a given month.
     * Already-approved (locked) rows are NEVER overwritten by sync.
     */
    public static function syncForMonth(string $salaryMonth, ?int $branchId = null): void
    {
        try {
            $monthDate = Carbon::createFromFormat('Y-m', $salaryMonth, 'Asia/Kolkata');
        } catch (\Throwable $e) {
            $monthDate = now('Asia/Kolkata');
            $salaryMonth = $monthDate->format('Y-m');
        }

        $startOfMonth = $monthDate->copy()->startOfMonth();
        $endOfMonth = $monthDate->copy()->endOfMonth();
        $totalDaysInMonth = $monthDate->daysInMonth;

        $employeeQuery = Employee::with(['user', 'branch'])->where('status', 'active');
        if ($branchId) {
            $employeeQuery->where('branch_id', $branchId);
        }
        $employees = $employeeQuery->get();

        foreach ($employees as $employee) {
            $existing = static::where('employee_id', $employee->id)
                ->where('month', $salaryMonth)
                ->first();

            // Never overwrite finalized / approved records
            if ($existing && $existing->isApproved()) {
                continue;
            }

            $attendances = Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->get()
                ->keyBy(fn ($a) => Carbon::parse($a->date)->toDateString());

            $paidHolidayDates = Holiday::forMonth($salaryMonth, $employee->branch_id, true);

            $workedDays = 0.0;
            $paidSundays = 0;
            $permissions = 0;

            for ($day = 1; $day <= $totalDaysInMonth; $day++) {
                $currentDayDate = $monthDate->copy()->day($day)->startOfDay();
                $dateKey = $currentDayDate->toDateString();

                if ($currentDayDate->isSunday() || $paidHolidayDates->has($dateKey)) {
                    $paidSundays++;
                    continue;
                }

                $att = $attendances->get($dateKey);
                if ($att) {
                    if ($att->has_permission) {
                        $permissions++;
                    }
                    if ($att->status === 'Present') {
                        $workedDays += 1.0;
                    } elseif ($att->status === 'Half-Day') {
                        $workedDays += 0.5;
                    } elseif ($att->status === 'Holiday') {
                        $workedDays += 1.0;
                    }
                    // 'Leave' and 'Absent' stay out of workedDays so total_absent
                    // reflects ALL absent/leave days pending Paid Leave approval.
                }
            }

            // Total Present = actual worked punches + Sundays + paid holidays
            $totalPresent = (float) ($workedDays + $paidSundays);
            // Total Absent = Calendar days - Total Present (includes all Leave & Absent days)
            $totalAbsent = max(0.0, (float) ($totalDaysInMonth - $totalPresent));

            $userName = $employee->user?->name ?: $employee->name;
            $branchName = $employee->branch?->name ?: '—';

            $payload = [
                'user_id' => $employee->user_id,
                'user_name' => $userName,
                'employee_code' => $employee->employee_code,
                'branch_id' => $employee->branch_id,
                'branch' => $branchName,
                'total_present' => $totalPresent,
                'total_absent' => $totalAbsent,
                'no_of_permission' => $permissions,
            ];

            if (! $existing) {
                $payload['paid_leave_balance_snapshot'] = (float) ($employee->paid_leave_balance ?? 0);
                $payload['approval_status'] = self::STATUS_PENDING;
            }

            static::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'month' => $salaryMonth,
                ],
                $payload
            );
        }
    }
}
