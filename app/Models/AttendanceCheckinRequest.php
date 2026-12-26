<?php

namespace App\Models;

use App\Services\FcmService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AttendanceCheckinRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'employee_id',
        'branch_id',
        'date',
        'requested_time',
        'latitude',
        'longitude',
        'address',
        'check_in_image',
        'notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
    ];

    protected $casts = [
        'date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Accept the late check-in request and mark attendance using the employee's requested time.
     */
    public function approveBy(User $reviewer, ?string $remarks = null): Attendance
    {
        $attendance = DB::transaction(function () use ($reviewer, $remarks) {
            $dateString = \Carbon\Carbon::parse($this->date)->toDateString();

            $attendance = Attendance::updateOrCreate(
                [
                    'employee_id' => $this->employee_id,
                    'date' => $dateString,
                ],
                [
                    'status' => 'Present',
                    'check_in' => $this->requested_time,
                    'check_in_image' => $this->check_in_image,
                    'check_in_latitude' => $this->latitude,
                    'check_in_longitude' => $this->longitude,
                    'check_in_address' => $this->address,
                    'notes' => trim(($this->notes ? $this->notes . ' | ' : '') . "Late Check-In Approved by {$reviewer->name}"),
                ]
            );

            $this->update([
                'status' => self::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_remarks' => $remarks,
            ]);

            try {
                EmployeeMonthlyAttendance::syncForMonth(
                    \Carbon\Carbon::parse($dateString)->format('Y-m'),
                    $this->branch_id
                );
            } catch (\Throwable) {
                // Keep approval non-blocking if monthly sync throws
            }

            return $attendance;
        });

        $this->notifyEmployeeDecision('approved', $reviewer, $remarks);

        return $attendance;
    }

    public function rejectBy(User $reviewer, ?string $remarks = null): void
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_remarks' => $remarks,
        ]);

        $this->notifyEmployeeDecision('rejected', $reviewer, $remarks);
    }

    /**
     * Send FCM push notification to the employee when their late check-in request is accepted or rejected.
     */
    protected function notifyEmployeeDecision(string $decision, User $reviewer, ?string $remarks = null): void
    {
        try {
            $targetUserId = $this->user_id ?: $this->employee?->user_id;
            if (! $targetUserId) {
                return;
            }

            $fcm = app(FcmService::class);
            if (! $fcm->isConfigured()) {
                return;
            }

            $dateCarbon = \Carbon\Carbon::parse($this->date, 'Asia/Kolkata');
            $formattedDate = $dateCarbon->format('d M Y');
            $dateString = $dateCarbon->toDateString();

            if ($decision === 'approved') {
                $title = 'Late Check-In Approved ✅';
                $body = "Your late check-in request for {$formattedDate} ({$this->requested_time}) was approved by {$reviewer->name}.";
                $type = 'late_checkin_approved';
            } else {
                $title = 'Late Check-In Rejected ❌';
                $body = "Your late check-in request for {$formattedDate} was rejected by {$reviewer->name}.";
                $type = 'late_checkin_rejected';
            }

            if ($remarks && trim($remarks) !== '') {
                $body .= ' Remarks: ' . trim($remarks);
            }

            $fcm->sendToUser((int) $targetUserId, $title, $body, [
                'type' => $type,
                'request_id' => (string) $this->id,
                'date' => $dateString,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Late check-in decision FCM notification failed: ' . $e->getMessage(), [
                'request_id' => $this->id,
                'decision' => $decision,
            ]);
        }
    }
}
