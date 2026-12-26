<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AttendanceRuleService
{
    /**
     * Specific User IDs permitted to submit a late check-in approval request after 10:45 AM:
     * 11: Evans, 13: Jai Shankar, 14: Hirdesh, 15: ArunKumar, 16: Punithkumar, 17: Sathish
     */
    public const LATE_CHECKIN_REQUEST_USER_IDS = [11, 13, 14, 15, 16, 17];

    public static function canRequestLateCheckIn(?int $userId): bool
    {
        return $userId !== null && in_array((int) $userId, self::LATE_CHECKIN_REQUEST_USER_IDS, true);
    }

    /**
     * Check if Check-In is permitted at the specified time.
     * - Outside 07:00 AM - 08:30 PM: Disabled for everyone (re-opens at 07:00 AM).
     * - Inside 07:00 AM - 08:30 PM:
     *   - Special 6 User IDs [11, 13, 14, 15, 16, 17]: direct up to 10:45 AM (or 01:30-02:15 PM),
     *     approval request required after 10:45 AM.
     *   - Remaining employees: always open from 07:00 AM to 08:30 PM.
     */
    public static function isCheckInAllowed(?string $timeString = null, ?int $userId = null): array
    {
        $now = now('Asia/Kolkata');
        if ($timeString) {
            try {
                $checkTime = Carbon::parse($timeString, 'Asia/Kolkata')->format('H:i');
            } catch (\Throwable $e) {
                $checkTime = $now->format('H:i');
            }
        } else {
            $checkTime = $now->format('H:i');
        }

        // Night lock: 08:30 PM (20:30) to 07:00 AM next day -> closed for everyone
        if ($checkTime < '07:00' || $checkTime > '20:30') {
            return [
                'allowed' => false,
                'can_request_approval' => false,
                'window' => 'closed',
                'current_time' => $checkTime,
                'message' => 'Punch-in is closed after 08:30 PM. It will re-open tomorrow at 07:00 AM.',
            ];
        }

        // Special 6 users keep late check-in approval after 10:45 AM (outside 01:30-02:15 PM)
        if (self::canRequestLateCheckIn($userId)) {
            if ($checkTime <= '10:45') {
                return [
                    'allowed' => true,
                    'can_request_approval' => false,
                    'window' => 'morning',
                    'current_time' => $checkTime,
                    'message' => 'Morning check-in window is open (closes at 10:45 AM).',
                ];
            }

            if ($checkTime >= '13:30' && $checkTime <= '14:15') {
                return [
                    'allowed' => true,
                    'can_request_approval' => false,
                    'window' => 'afternoon',
                    'current_time' => $checkTime,
                    'message' => 'Afternoon check-in window is open (closes at 02:15 PM).',
                ];
            }

            return [
                'allowed' => false,
                'can_request_approval' => true,
                'window' => 'approval_required',
                'current_time' => $checkTime,
                'message' => 'Morning window (10:45 AM) has ended. Submit a late check-in request for Super Admin / Branch Admin approval.',
            ];
        }

        // Remaining employees: always open between 07:00 AM and 08:30 PM
        return [
            'allowed' => true,
            'can_request_approval' => false,
            'window' => 'open',
            'current_time' => $checkTime,
            'message' => 'Check-in is open (07:00 AM to 08:30 PM).',
        ];
    }

    /**
     * Check if Check-Out is permitted at the specified time (07:00 AM to 08:30 PM IST).
     */
    public static function isCheckOutAllowed(?string $timeString = null): array
    {
        $now = now('Asia/Kolkata');
        if ($timeString) {
            try {
                $checkTime = Carbon::parse($timeString, 'Asia/Kolkata')->format('H:i');
            } catch (\Throwable $e) {
                $checkTime = $now->format('H:i');
            }
        } else {
            $checkTime = $now->format('H:i');
        }

        if ($checkTime >= '07:00' && $checkTime <= '20:30') {
            return [
                'allowed' => true,
                'current_time' => $checkTime,
                'message' => 'Check-out is open until 08:30 PM.',
            ];
        }

        return [
            'allowed' => false,
            'current_time' => $checkTime,
            'message' => 'Punch-out is closed after 08:30 PM. Attendance portal re-opens at 07:00 AM.',
        ];
    }

    /**
     * Compute worked hours and determine attendance status and permission usage upon check out.
     */
    public static function evaluateCheckOut(Attendance $attendance, string $checkOutTimeString): array
    {
        $attendanceDate = Carbon::parse($attendance->date)->toDateString();

        $parseDateTime = function ($val, $defaultDate) {
            if ($val instanceof Carbon) {
                return $val->copy()->setTimezone('Asia/Kolkata');
            }
            $str = trim((string) $val);
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $str)) {
                return Carbon::parse($str, 'Asia/Kolkata');
            }
            return Carbon::parse($defaultDate . ' ' . $str, 'Asia/Kolkata');
        };

        $checkInDateTime = $parseDateTime($attendance->check_in, $attendanceDate);
        $checkOutDateTime = $parseDateTime($checkOutTimeString, $attendanceDate);

        // If checkout crossed midnight or timestamp is earlier than checkin on same day
        if ($checkOutDateTime->lt($checkInDateTime)) {
            $checkOutDateTime->addDay();
        }

        $totalMinutes = max(0, $checkInDateTime->diffInMinutes($checkOutDateTime));
        $workedHours = round($totalMinutes / 60, 2);

        // Count permissions already used by this employee in the month of this attendance record
        $monthCarbon = Carbon::parse($attendance->date, 'Asia/Kolkata');
        $startOfMonth = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthCarbon->copy()->endOfMonth()->toDateString();
        $monthName = $monthCarbon->format('F Y');

        $usedPermissions = Attendance::where('employee_id', $attendance->employee_id)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('id', '!=', $attendance->id)
            ->where('has_permission', true)
            ->count();

        $status = 'Present';
        $hasPermission = false;
        $permissionReason = null;
        $statusNote = '';

        if ($workedHours >= 9.0) {
            // >= 9 hours = Full Day Present
            $status = 'Present';
            $hasPermission = false;
            $permissionReason = null;
            $statusNote = "Present: Completed {$workedHours} hrs (9+ hrs requirement met)";
        } elseif ($workedHours >= 8.0) {
            // 8.0 to < 9.0 hours: Permission rule (up to 2 per month)
            if ($usedPermissions < 2) {
                $status = 'Present';
                $hasPermission = true;
                $permissionNumber = $usedPermissions + 1;
                $permissionReason = "Permission #{$permissionNumber} of 2 for {$monthName}";
                $statusNote = "Present with Permission: Worked {$workedHours} hrs (Permission {$permissionNumber}/2 used)";
            } else {
                // More than 2 permissions not allowed -> Demoted to Half-Day
                $status = 'Half-Day';
                $hasPermission = false;
                $permissionReason = "Permission limit exceeded (2 of 2 already used for {$monthName})";
                $statusNote = "Half-Day: Worked {$workedHours} hrs (More than 2 permissions not allowed)";
            }
        } elseif ($workedHours >= 4.5) {
            // 4.5 to < 8.0 hours = Half-Day
            $status = 'Half-Day';
            $hasPermission = false;
            $permissionReason = null;
            $statusNote = "Half-Day: Worked {$workedHours} hrs (Between 4.5 hrs and 8.0 hrs)";
        } else {
            // < 4.5 hours = Absent
            $status = 'Absent';
            $hasPermission = false;
            $permissionReason = null;
            $statusNote = "Absent: Worked {$workedHours} hrs (Less than 4.5 hrs minimum requirement)";
        }

        return [
            'worked_hours' => $workedHours,
            'status' => $status,
            'has_permission' => $hasPermission,
            'permission_reason' => $permissionReason,
            'notes' => $statusNote,
            'used_permissions_before' => $usedPermissions,
        ];
    }

    /**
     * Auto check-out employees who haven't logged out by 8:30 PM (20:30 IST).
     * If current time is past 20:30:
     * - Automatically logs out / punches out the employee.
     * - Check-out time is recorded as 08:30 PM (20:30:00).
     * - Records is_auto_checkout = true.
     * - Sets note: "Employee did not logout — System automatically logged out at 08:30 PM."
     * - Calculates worked duration, status (Present/Half-Day/Absent) & permissions.
     * - Updates monthly attendance summary.
     */
    public static function autoCheckOutPendingAttendances(?int $employeeId = null, ?Carbon $referenceTime = null, bool $force = false): array
    {
        $now = $referenceTime ?: now('Asia/Kolkata');
        $todayDate = $now->toDateString();
        $currentTime = $now->format('H:i');

        $query = Attendance::whereNotNull('check_in')
            ->whereNull('check_out');

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        // Target attendances on or before today
        $query->where('date', '<=', $todayDate);

        $pending = $query->get();
        $processed = [];

        foreach ($pending as $attendance) {
            $attDate = Carbon::parse($attendance->date)->toDateString();

            // If it is today's attendance, only auto-logout if current time is 20:30 (8:30 PM) or later, unless forced
            if ($attDate === $todayDate && !$force && $currentTime < '20:30') {
                continue; // Still working hours; wait for employee to logout until 8:30 PM
            }

            // Auto check out at 20:30:00 (8:30 PM)
            $checkOutTime = '20:30:00';
            $eval = self::evaluateCheckOut($attendance, $checkOutTime);

            $autoNote = "Employee did not logout — System automatically logged out at 08:30 PM.";
            $combinedNotes = $attendance->notes 
                ? trim($attendance->notes . ' | ' . $autoNote) 
                : $autoNote;

            $attendance->update([
                'check_out' => $checkOutTime,
                'status' => $eval['status'],
                'worked_hours' => $eval['worked_hours'],
                'has_permission' => $eval['has_permission'],
                'permission_reason' => $eval['permission_reason'],
                'is_auto_checkout' => true,
                'auto_checkout_at' => $now,
                'check_out_address' => $attendance->check_out_address ?: 'Auto Logged Out (System at 08:30 PM)',
                'notes' => $combinedNotes,
            ]);

            // Sync monthly attendance record
            $salaryMonth = Carbon::parse($attendance->date)->format('Y-m');
            try {
                \App\Models\EmployeeMonthlyAttendance::syncForMonth($salaryMonth);
            } catch (\Throwable $e) {
                // Ignore sync errors during batch
            }

            $processed[] = [
                'attendance_id' => $attendance->id,
                'employee_id' => $attendance->employee_id,
                'date' => $attDate,
                'status' => $eval['status'],
                'worked_hours' => $eval['worked_hours'],
                'is_auto_checkout' => true,
            ];
        }

        return $processed;
    }

    /**
     * Store a live selfie image (UploadedFile or Base64 data URI) on the public disk.
     *
     * @param  int  $employeeId
     * @param  string  $type  'in' or 'out'
     * @param  string  $dateString  YYYY-MM-DD
     * @param  UploadedFile|string|null  $imageInput
     */
    public static function storeSelfieImage(int $employeeId, string $type, string $dateString, UploadedFile|string|null $imageInput): ?string
    {
        if (! $imageInput) {
            return null;
        }

        $folder = 'attendance-selfies/' . Carbon::parse($dateString)->format('Y-m');
        $safeType = $type === 'out' ? 'out' : 'in';
        $ext = 'jpg';
        $binary = null;

        if ($imageInput instanceof UploadedFile) {
            if (! $imageInput->isValid()) {
                return null;
            }
            $ext = strtolower($imageInput->getClientOriginalExtension() ?: 'jpg');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $binary = @file_get_contents($imageInput->getRealPath());
        } elseif (is_string($imageInput) && str_starts_with($imageInput, 'data:image/')) {
            if (! preg_match('/^data:image\/(\w+);base64,(.+)$/s', $imageInput, $matches)) {
                return null;
            }
            $ext = strtolower($matches[1]);
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            if (! in_array($ext, ['jpg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $binary = base64_decode($matches[2], true);
        }

        if ($binary === false || $binary === null || strlen($binary) === 0) {
            return null;
        }

        $filename = "{$employeeId}_{$dateString}_{$safeType}_" . uniqid() . ".{$ext}";
        $relativePath = "{$folder}/{$filename}";

        // 1. Primary: Laravel public disk (storage/app/public/attendance-selfies/...)
        try {
            if (Storage::disk('public')->put($relativePath, $binary)) {
                return $relativePath;
            }
        } catch (\Throwable $e) {
            // Fall through to public/uploads or storage/framework on restricted hosting
        }

        // 2. Fallback: public/uploads/attendance-selfies/...
        try {
            $publicDir = public_path("uploads/{$folder}");
            if (! is_dir($publicDir)) {
                @mkdir($publicDir, 0775, true);
            }
            if (is_dir($publicDir) && is_writable($publicDir)) {
                if (@file_put_contents($publicDir . DIRECTORY_SEPARATOR . $filename, $binary) !== false) {
                    return "uploads/{$relativePath}";
                }
            }
        } catch (\Throwable $e) {
            // Fall through
        }

        // 3. Fallback: storage/framework/attendance-selfies/...
        try {
            $fwDir = storage_path("framework/{$folder}");
            if (! is_dir($fwDir)) {
                @mkdir($fwDir, 0775, true);
            }
            if (is_dir($fwDir) && is_writable($fwDir)) {
                if (@file_put_contents($fwDir . DIRECTORY_SEPARATOR . $filename, $binary) !== false) {
                    return "fw-selfies/{$relativePath}";
                }
            }
        } catch (\Throwable $e) {
            // Fall through
        }

        // 4. Last-resort flat fallback: storage/framework/views/ or cache/ (pre-existing writable dir, zero mkdir needed)
        foreach (['views', 'cache'] as $subDir) {
            try {
                $targetDir = storage_path("framework/{$subDir}");
                if (is_dir($targetDir) && is_writable($targetDir)) {
                    $flatName = 'selfie_' . $filename;
                    if (@file_put_contents($targetDir . DIRECTORY_SEPARATOR . $flatName, $binary) !== false) {
                        return "fw-selfies/{$subDir}/{$flatName}";
                    }
                }
            } catch (\Throwable $e) {
                // Continue
            }
        }

        // 5. Ultimate fallback: store compressed data URI directly in DB if hosting blocks all disk writes
        if (is_string($imageInput) && str_starts_with($imageInput, 'data:image/')) {
            return $imageInput;
        }
        if ($binary) {
            return 'data:image/' . ($ext === 'jpg' ? 'jpeg' : $ext) . ';base64,' . base64_encode($binary);
        }

        return null;
    }

    /**
     * Delete attendance selfie images older than $retentionDays (default 45 days)
     * from both public storage and the attendances database columns, while keeping
     * the attendance records themselves intact for payroll and reporting.
     */
    public static function cleanupExpiredSelfies(int $retentionDays = 45, ?Carbon $referenceDate = null): array
    {
        $cutoffDate = ($referenceDate ? $referenceDate->copy() : now('Asia/Kolkata'))
            ->subDays($retentionDays)
            ->toDateString();

        $expired = Attendance::where('date', '<', $cutoffDate)
            ->where(function ($q) {
                $q->whereNotNull('check_in_image')
                  ->orWhereNotNull('check_out_image');
            })
            ->get();

        $recordsCleared = 0;
        $filesDeleted = 0;
        $disk = Storage::disk('public');

        foreach ($expired as $attendance) {
            foreach (['check_in_image', 'check_out_image'] as $col) {
                $path = $attendance->{$col};
                if ($path) {
                    if (str_starts_with($path, 'data:image/')) {
                        // Stored directly in DB; clearing column deletes it
                        $filesDeleted++;
                    } elseif (str_starts_with($path, 'uploads/')) {
                        $full = public_path($path);
                        if (file_exists($full) && @unlink($full)) {
                            $filesDeleted++;
                        }
                    } elseif (str_starts_with($path, 'fw-selfies/')) {
                        $rel = substr($path, strlen('fw-selfies/'));
                        $full = storage_path('framework/' . $rel);
                        if (file_exists($full) && @unlink($full)) {
                            $filesDeleted++;
                        }
                    } elseif ($disk->exists($path)) {
                        $disk->delete($path);
                        $filesDeleted++;
                    }
                    $attendance->{$col} = null;
                }
            }
            $attendance->save();
            $recordsCleared++;
        }

        return [
            'cutoff_date' => $cutoffDate,
            'records_cleared' => $recordsCleared,
            'files_deleted' => $filesDeleted,
        ];
    }
}
