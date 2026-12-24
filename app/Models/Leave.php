<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    protected $fillable = [
        'employee_id',
        'branch_id',
        'leave_type',
        'from_date',
        'to_date',
        'total_days',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'admin_remarks',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'total_days' => 'float',
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPaid(): bool
    {
        return $this->leave_type !== 'unpaid';
    }

    /**
     * Mark attendance rows for each day in this approved leave range (skipping Sundays).
     */
    public function markAttendance(): void
    {
        $from = Carbon::parse($this->from_date)->startOfDay();
        $to = Carbon::parse($this->to_date)->startOfDay();

        $isUnpaid = $this->leave_type === 'unpaid';
        $status = $isUnpaid ? 'Absent' : 'Leave';
        $notes = $isUnpaid
            ? 'Unpaid Leave (LOP)'
            : ucfirst($this->leave_type) . ' Leave (Paid)';

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($d->isSunday()) {
                continue;
            }

            Attendance::updateOrCreate(
                ['employee_id' => $this->employee_id, 'date' => $d->toDateString()],
                ['status' => $status, 'notes' => $notes]
            );
        }
    }
}
