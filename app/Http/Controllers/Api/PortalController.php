<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendance;
use App\Models\AttendanceCheckinRequest;
use App\Models\Employee;
use App\Models\Payslip;
use App\Services\AttendanceRuleService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PortalController extends BaseApiController
{
    /**
     * Get employee HRM portal dashboard summary.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        $today = now('Asia/Kolkata')->toDateString();
        $todayAttendance = null;
        $monthAttendances = collect();
        $presentDays = 0;
        $halfDays = 0;
        $absentDays = 0;
        $leaveDays = 0;

        if ($employee) {
            AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

            $todayAttendance = Attendance::where('employee_id', $employee->id)
                ->where('date', $today)
                ->first();

            $startOfMonth = now('Asia/Kolkata')->startOfMonth()->toDateString();
            $endOfMonth = now('Asia/Kolkata')->endOfMonth()->toDateString();

            $monthAttendances = Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$startOfMonth, $endOfMonth])
                ->orderBy('date', 'desc')
                ->get();

            $presentDays = $monthAttendances->where('status', 'Present')->count();
            $halfDays = $monthAttendances->where('status', 'Half-Day')->count();
            $absentDays = $monthAttendances->where('status', 'Absent')->count();
            $leaveDays = $monthAttendances->where('status', 'Leave')->count();
        }

        $todayCheckinRequest = $employee
            ? AttendanceCheckinRequest::where('employee_id', $employee->id)->where('date', $today)->first()
            : null;

        return $this->successResponse([
            'employee' => $employee ? $employee->load('branch') : null,
            'today_attendance' => $todayAttendance,
            'today_checkin_request' => $todayCheckinRequest,
            'has_checked_in' => $todayAttendance && !empty($todayAttendance->check_in),
            'has_checked_out' => $todayAttendance && !empty($todayAttendance->check_out),
            'is_auto_checkout' => (bool) ($todayAttendance?->is_auto_checkout),
            'check_in_image_url' => $todayAttendance?->checkInImageUrl(),
            'check_out_image_url' => $todayAttendance?->checkOutImageUrl(),
            'check_in_window' => AttendanceRuleService::isCheckInAllowed(null, $user?->id),
            'check_out_window' => AttendanceRuleService::isCheckOutAllowed(),
            'stats' => [
                'month' => now('Asia/Kolkata')->format('F Y'),
                'present_days' => $presentDays,
                'half_days' => $halfDays,
                'absent_days' => $absentDays,
                'leave_days' => $leaveDays,
                'total_working_days' => $monthAttendances->count(),
            ],
            'recent_attendances' => $monthAttendances->take(10)->values(),
        ], 'Employee portal dashboard loaded successfully');
    }

    /**
     * Punch In (Start Shift)
     */
    public function punchIn(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile is linked to your user account. Please contact your Branch Admin.', 422);
        }

        $today = $request->input('date') ?? now('Asia/Kolkata')->toDateString();
        $nowTime = $request->input('punch_time') ?? $request->input('time') ?? now('Asia/Kolkata')->format('H:i:s');

        $attendance = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'date' => $today,
        ]);

        if ($attendance->check_in) {
            return $this->errorResponse('You have already punched in today at ' . Carbon::parse($attendance->check_in, 'Asia/Kolkata')->format('h:i A'), 422, [
                'attendance' => $attendance,
            ]);
        }

        // Validate Check-In time windows (Up to 10:45 AM OR 01:30 PM - 02:15 PM)
        $windowCheck = AttendanceRuleService::isCheckInAllowed($nowTime, $user->id);
        if (! $windowCheck['allowed']) {
            if (! empty($windowCheck['can_request_approval'])) {
                $existingRequest = AttendanceCheckinRequest::where('employee_id', $employee->id)
                    ->where('date', $today)
                    ->first();

                if ($existingRequest && $existingRequest->isPending()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Your late check-in request is already pending Branch Admin / Super Admin approval.',
                        'data' => [
                            'requires_approval' => true,
                            'checkin_request' => $existingRequest,
                        ],
                    ], 202);
                }

                if (! $this->hasValidCoordinates($request)) {
                    return $this->errorResponse('Live GPS location is required to send Late Check-In Request. Please enable Location permission and try again.', 422);
                }

                $selfieInput = $request->file('selfie') ?? $request->file('image') ?? $request->input('selfie_data');
                $selfiePath = AttendanceRuleService::storeSelfieImage($employee->id, 'in', $today, $selfieInput);
                if (! $selfiePath) {
                    return $this->errorResponse('Live selfie is required to send Late Check-In Request.', 422);
                }

                $checkinReq = AttendanceCheckinRequest::updateOrCreate(
                    ['employee_id' => $employee->id, 'date' => $today],
                    [
                        'user_id' => $user->id,
                        'branch_id' => $employee->branch_id,
                        'requested_time' => $nowTime,
                        'latitude' => $request->input('latitude'),
                        'longitude' => $request->input('longitude'),
                        'address' => $request->input('address'),
                        'check_in_image' => $selfiePath,
                        'notes' => $request->input('notes'),
                        'status' => AttendanceCheckinRequest::STATUS_PENDING,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                        'review_remarks' => null,
                    ]
                );

                AuditLogger::log('late_checkin_request', 'attendance_checkin_requests', $checkinReq->id, null, [
                    'employee' => $employee->name,
                    'requested_time' => $nowTime,
                    'branch_id' => $employee->branch_id,
                    'channel' => 'api',
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Late check-in request sent to Branch Admin & Super Admin. Attendance will be marked once accepted.',
                    'data' => [
                        'requires_approval' => true,
                        'checkin_request' => $checkinReq->fresh(),
                    ],
                ], 202);
            }

            return $this->errorResponse($windowCheck['message'], 422, [
                'window' => $windowCheck['window'],
                'current_time' => $windowCheck['current_time'],
            ]);
        }

        // Require live GPS coordinates
        if (! $this->hasValidCoordinates($request)) {
            return $this->errorResponse('Live GPS location is required to Punch In. Please enable Location permission and try again.', 422);
        }

        // Capture & store mandatory live selfie
        $selfieInput = $request->file('selfie') ?? $request->file('image') ?? $request->input('selfie_data');
        $selfiePath = AttendanceRuleService::storeSelfieImage($employee->id, 'in', $today, $selfieInput);
        if (! $selfiePath) {
            return $this->errorResponse('Live selfie is required to Punch In. Please capture and send a selfie image.', 422);
        }

        $attendance->status = 'Present';
        $attendance->check_in = $nowTime;
        $attendance->check_in_image = $selfiePath;

        if ($request->filled('latitude')) {
            $attendance->check_in_latitude = $request->input('latitude');
        }
        if ($request->filled('longitude')) {
            $attendance->check_in_longitude = $request->input('longitude');
        }
        if ($request->filled('address')) {
            $attendance->check_in_address = $request->input('address');
        }
        if ($request->filled('notes')) {
            $attendance->notes = $request->input('notes');
        }

        $attendance->save();

        AuditLogger::log('punch_in', 'attendances', $attendance->id, null, [
            'employee' => $employee->name,
            'time' => $nowTime,
            'latitude' => $attendance->check_in_latitude,
            'longitude' => $attendance->check_in_longitude,
        ]);

        return $this->successResponse([
            'attendance' => $attendance->fresh(),
            'check_in_image_url' => $attendance->checkInImageUrl(),
            'message' => 'Punched in successfully at ' . now('Asia/Kolkata')->format('h:i A') . '! Location & selfie captured.',
        ], 'Punched in successfully');
    }

    /**
     * Punch Out (End Shift)
     */
    public function punchOut(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile is linked to your user account.', 422);
        }

        $today = $request->input('date') ?? now('Asia/Kolkata')->toDateString();
        $nowTime = $request->input('punch_time') ?? $request->input('time') ?? now('Asia/Kolkata')->format('H:i:s');

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('date', $today)
            ->first();

        if (! $attendance || ! $attendance->check_in) {
            return $this->errorResponse('You must punch in first before punching out.', 422);
        }

        if ($attendance->check_out) {
            return $this->errorResponse('You have already punched out today at ' . Carbon::parse($attendance->check_out, 'Asia/Kolkata')->format('h:i A'), 422, [
                'attendance' => $attendance,
            ]);
        }

        $outWindow = AttendanceRuleService::isCheckOutAllowed($nowTime);
        if (! $outWindow['allowed']) {
            return $this->errorResponse($outWindow['message'], 422, [
                'window' => 'closed',
                'current_time' => $outWindow['current_time'],
            ]);
        }

        // Require live GPS coordinates
        if (! $this->hasValidCoordinates($request)) {
            return $this->errorResponse('Live GPS location is required to Punch Out. Please enable Location permission and try again.', 422);
        }

        // Capture & store mandatory live selfie
        $selfieInput = $request->file('selfie') ?? $request->file('image') ?? $request->input('selfie_data');
        $selfiePath = AttendanceRuleService::storeSelfieImage($employee->id, 'out', $today, $selfieInput);
        if (! $selfiePath) {
            return $this->errorResponse('Live selfie is required to Punch Out. Please capture and send a selfie image.', 422);
        }

        // Calculate worked duration and evaluate status & permission consumption
        $eval = AttendanceRuleService::evaluateCheckOut($attendance, $nowTime);

        $attendance->check_out = $nowTime;
        $attendance->check_out_image = $selfiePath;
        $attendance->worked_hours = $eval['worked_hours'];
        $attendance->status = $eval['status'];
        $attendance->has_permission = $eval['has_permission'];
        $attendance->permission_reason = $eval['permission_reason'];

        if ($request->filled('latitude')) {
            $attendance->check_out_latitude = $request->input('latitude');
        }
        if ($request->filled('longitude')) {
            $attendance->check_out_longitude = $request->input('longitude');
        }
        if ($request->filled('address')) {
            $attendance->check_out_address = $request->input('address');
        }
        $combinedNotes = $eval['notes'];
        if ($request->filled('notes')) {
            $combinedNotes .= ' | ' . $request->input('notes');
        }
        $attendance->notes = ($attendance->notes ? $attendance->notes . ' | ' : '') . $combinedNotes;

        $attendance->save();

        AuditLogger::log('punch_out', 'attendances', $attendance->id, null, [
            'employee' => $employee->name,
            'time' => $nowTime,
            'worked_hours' => $eval['worked_hours'],
            'status' => $eval['status'],
            'has_permission' => $eval['has_permission'],
            'latitude' => $attendance->check_out_latitude,
            'longitude' => $attendance->check_out_longitude,
        ]);

        $feedbackMsg = 'Punched out successfully at ' . now('Asia/Kolkata')->format('h:i A') . '!';
        $feedbackMsg .= " Worked: {$eval['worked_hours']} hrs &middot; Marked as: {$eval['status']}";
        if ($eval['has_permission']) {
            $feedbackMsg .= ' (Permission applied: ' . ($eval['used_permissions_before'] + 1) . '/2 used this month).';
        } elseif ($eval['permission_reason']) {
            $feedbackMsg .= " ({$eval['permission_reason']}).";
        }

        return $this->successResponse([
            'attendance' => $attendance->fresh(),
            'check_in_image_url' => $attendance->checkInImageUrl(),
            'check_out_image_url' => $attendance->checkOutImageUrl(),
            'evaluation' => $eval,
            'message' => $feedbackMsg,
        ], 'Punched out successfully');
    }

    private function hasValidCoordinates(Request $request): bool
    {
        $lat = $request->input('latitude');
        $lng = $request->input('longitude');

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return false;
        }

        return ((float) $lat !== 0.0 || (float) $lng !== 0.0);
    }

    /**
     * Full attendance history for this employee with pagination.
     */
    public function attendance(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile linked to this account.', 422);
        }

        AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));
        try {
            $dateObj = Carbon::createFromFormat('!Y-m', $selectedMonth, 'Asia/Kolkata');
        } catch (\Throwable) {
            $dateObj = now('Asia/Kolkata');
            $selectedMonth = $dateObj->format('Y-m');
        }

        $startOfMonth = $dateObj->copy()->startOfMonth();
        $endOfMonth = $dateObj->copy()->endOfMonth();
        $today = now('Asia/Kolkata')->startOfDay();
        $lastVisibleDay = $dateObj->isSameMonth($today) ? min($today->day, $dateObj->daysInMonth) : ($dateObj->gt($today) ? 0 : $dateObj->daysInMonth);

        $recordsByDate = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get()
            ->keyBy(fn ($a) => Carbon::parse($a->date)->toDateString());

        $paidHolidays = \App\Models\Holiday::forMonth($selectedMonth, $employee->branch_id, true);

        $calendarDays = [];
        $presentCount = 0;
        $halfDayCount = 0;
        $absentCount = 0;
        $leaveCount = 0;
        $holidayCount = 0;

        for ($day = $lastVisibleDay; $day >= 1; $day--) {
            $d = $dateObj->copy()->day($day)->startOfDay();
            $dateKey = $d->toDateString();
            $att = $recordsByDate->get($dateKey);

            if ($att) {
                if ($att->status === 'Present') $presentCount++;
                elseif ($att->status === 'Half-Day') $halfDayCount++;
                elseif ($att->status === 'Leave') $leaveCount++;
                elseif ($att->status === 'Absent') $absentCount++;

                $calendarDays[] = $att;
            } elseif ($d->isSunday()) {
                $holidayCount++;
                $calendarDays[] = [
                    'date' => $dateKey,
                    'check_in' => null,
                    'check_out' => null,
                    'is_auto_checkout' => false,
                    'status' => 'Sunday',
                    'notes' => 'Weekly Off (Paid)',
                ];
            } elseif ($holiday = $paidHolidays->get($dateKey)) {
                $holidayCount++;
                $calendarDays[] = [
                    'date' => $dateKey,
                    'check_in' => null,
                    'check_out' => null,
                    'is_auto_checkout' => false,
                    'status' => 'Holiday',
                    'notes' => $holiday->title . ' (Paid Holiday)',
                ];
            } else {
                $absentCount++;
                $calendarDays[] = [
                    'date' => $dateKey,
                    'check_in' => null,
                    'check_out' => null,
                    'is_auto_checkout' => false,
                    'status' => 'Absent',
                    'notes' => 'No punch recorded',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Personal attendance history retrieved',
            'data' => $calendarDays,
            'pagination' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => count($calendarDays),
                'total' => count($calendarDays),
            ],
            'summary' => [
                'month' => $selectedMonth,
                'present' => $presentCount,
                'half_day' => $halfDayCount,
                'absent' => $absentCount,
                'leave' => $leaveCount,
                'holidays_sundays' => $holidayCount,
            ],
        ]);
    }

    /**
     * Get employee profile (official company-controlled + personal info).
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile linked to this account.', 422);
        }

        AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

        return $this->successResponse([
            'user' => $user,
            'employee' => $employee->load('branch'),
            'documents' => $this->documentStatusMap($employee),
        ], 'Employee profile retrieved successfully');
    }

    /**
     * Update employee editable personal details and optional KYC/profile PDFs.
     * Experience letter is optional regardless of has_previous_experience.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile linked to this account.', 422);
        }

        AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'dob' => ['nullable', 'date'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:50'],
            'marital_status' => ['nullable', 'string', 'in:Single,Married,Other'],
            'spouse_name' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_ifsc' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'uan_number' => ['nullable', 'string', 'max:30'],
            'has_previous_experience' => ['sometimes', 'boolean'],
        ]);

        $documentFields = [
            'aadhaar_document' => 'aadhaar_document_path',
            'bank_account_document' => 'bank_account_document_path',
            'experience_letter' => 'experience_letter_path', // Optional
            'degree_certificate' => 'degree_certificate_path',
            'marksheet' => 'marksheet_path',
            'relieving_letter' => 'relieving_letter_path',
            'previous_payslip_1' => 'previous_payslip_1_path',
            'previous_payslip_2' => 'previous_payslip_2_path',
            'previous_payslip_3' => 'previous_payslip_3_path',
        ];

        $documentRules = [];
        foreach (array_keys($documentFields) as $input) {
            $documentRules[$input] = ['nullable', 'file', 'mimes:pdf', 'max:5120'];
        }
        $request->validate($documentRules);

        $previousPaths = [];
        foreach ($documentFields as $input => $column) {
            if (! $request->hasFile($input)) {
                continue;
            }

            $file = $request->file($input);
            $path = null;

            try {
                $path = $file->store('employee-documents/' . $employee->id, 'local');
            } catch (\Throwable $e) {
                $path = null;
            }

            if (! is_string($path) || $path === '') {
                $viewsDir = storage_path('framework/views');
                if (is_dir($viewsDir) && is_writable($viewsDir)) {
                    $flatName = 'empdoc_' . $employee->id . '_' . $input . '_' . uniqid() . '.pdf';
                    if (@file_put_contents($viewsDir . DIRECTORY_SEPARATOR . $flatName, file_get_contents($file->getRealPath())) !== false) {
                        $path = 'fw-doc/' . $flatName;
                    }
                }
            }

            if (! is_string($path) || $path === '') {
                throw new RuntimeException('Unable to store an employee profile document.');
            }

            $previousPaths[] = $employee->{$column};
            $validated[$column] = $path;
        }

        $employee->update($validated);

        foreach (array_filter($previousPaths) as $previousPath) {
            if (str_starts_with($previousPath, 'fw-doc/')) {
                $full = storage_path('framework/views/' . substr($previousPath, strlen('fw-doc/')));
                if (file_exists($full)) {
                    @unlink($full);
                }
            } elseif (! Storage::disk('local')->delete($previousPath)) {
                Log::warning('Unable to remove a replaced employee profile document.', [
                    'employee_id' => $employee->id,
                    'path' => $previousPath,
                ]);
            }
        }

        if (! empty($validated['phone']) && $user->phone !== $validated['phone']) {
            $user->phone = $validated['phone'];
        }
        if (! empty($validated['email']) && $user->email !== $validated['email']) {
            $user->email = $validated['email'];
        }
        $user->save();

        AuditLogger::log('api_update_profile', 'employees', $employee->id, null, [
            'employee' => $employee->name,
            'updated_by' => $user->name,
        ]);

        $freshEmployee = $employee->fresh()->load('branch');

        return $this->successResponse([
            'user' => $user->fresh(),
            'employee' => $freshEmployee,
            'documents' => $this->documentStatusMap($freshEmployee),
        ], 'Personal profile updated successfully');
    }

    /**
     * Download a private document belonging to the authenticated employee.
     */
    public function downloadProfileDocument(Request $request, string $type): Response
    {
        $documentColumns = $this->profileDocumentColumns();
        abort_unless(isset($documentColumns[$type]), 404);

        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();
        abort_unless($employee, 404);

        $path = $employee->{$documentColumns[$type]};
        abort_unless(filled($path), 404);

        if (str_starts_with($path, 'fw-doc/')) {
            $full = storage_path('framework/views/' . substr($path, strlen('fw-doc/')));
            abort_unless(file_exists($full), 404);
            $contents = file_get_contents($full);
        } else {
            abort_unless(Storage::disk('local')->exists($path), 404);
            $contents = Storage::disk('local')->get($path);
        }
        abort_unless(\is_string($contents), 404);

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $type . '.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function profileDocumentColumns(): array
    {
        return [
            'aadhaar' => 'aadhaar_document_path',
            'bank-account' => 'bank_account_document_path',
            'experience-letter' => 'experience_letter_path',
            'degree-certificate' => 'degree_certificate_path',
            'marksheet' => 'marksheet_path',
            'relieving-letter' => 'relieving_letter_path',
            'payslip-1' => 'previous_payslip_1_path',
            'payslip-2' => 'previous_payslip_2_path',
            'payslip-3' => 'previous_payslip_3_path',
        ];
    }

    /**
     * @return array<string, array{uploaded: bool, required: bool, download_url: string|null}>
     */
    private function documentStatusMap(Employee $employee): array
    {
        $requiredTypes = ['aadhaar', 'bank-account', 'degree-certificate', 'marksheet'];
        $map = [];

        foreach ($this->profileDocumentColumns() as $type => $column) {
            $uploaded = filled($employee->{$column});
            $map[$type] = [
                'uploaded' => $uploaded,
                'required' => in_array($type, $requiredTypes, true),
                'download_url' => $uploaded ? route('api.portal.profile.documents.download', $type) : null,
            ];
        }

        return $map;
    }

    /**
     * Get employee payslips list and monthly statement calculation.
     */
    public function payslips(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile linked to this account.', 422);
        }

        AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));
        $isApproved = \App\Models\EmployeeMonthlyAttendance::isMonthApprovedForEmployee($employee->id, $selectedMonth);

        if (! $isApproved) {
            return $this->errorResponse(
                "Currently don't have access. Payslip will open only after Monthly Attendance is approved.",
                403,
                ['payslip_locked' => true, 'month' => $selectedMonth]
            );
        }

        $currentPayslip = \App\Http\Controllers\PortalController::getPayslipForMonth($employee, $selectedMonth);

        // Build list of recent 12 months for selector
        $availableMonths = [];
        $currentDate = now('Asia/Kolkata')->startOfMonth();
        for ($i = 0; $i < 12; $i++) {
            $mKey = $currentDate->format('Y-m');
            $mLabel = $currentDate->format('F Y');
            $availableMonths[] = [
                'key' => $mKey,
                'label' => $mLabel,
                'is_current' => ($mKey === now('Asia/Kolkata')->format('Y-m')),
            ];
            $currentDate->subMonth();
        }

        $allPayslips = Payslip::where('employee_id', $employee->id)
            ->orderBy('salary_month', 'desc')
            ->get();

        return $this->successResponse([
            'employee' => $employee->load('branch'),
            'selected_month' => $selectedMonth,
            'available_months' => $availableMonths,
            'current_payslip' => $currentPayslip ? array_merge($currentPayslip->toArray(), [
                'net_salary_in_words' => $currentPayslip->net_salary_in_words,
            ]) : null,
            'all_payslips' => $allPayslips,
        ], 'Employee payslips loaded successfully');
    }

    /**
     * Get standalone printable HTML payslip for mobile app / browser view.
     */
    public function downloadPayslip(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        if (! $employee) {
            return $this->errorResponse('No active employee profile linked to this account.', 422);
        }

        AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

        $month = $request->input('month', now('Asia/Kolkata')->format('Y-m'));
        if (! \App\Models\EmployeeMonthlyAttendance::isMonthApprovedForEmployee($employee->id, $month)) {
            return $this->errorResponse(
                "Currently don't have access. Payslip will open only after Monthly Attendance is approved.",
                403,
                ['payslip_locked' => true, 'month' => $month]
            );
        }

        $payslip = \App\Http\Controllers\PortalController::getPayslipForMonth($employee, $month);

        if (! $payslip) {
            return $this->errorResponse('Payslip not available for ' . $month, 404);
        }

        $html = view('portal.payslip-print', compact('employee', 'payslip'))->render();

        return $this->successResponse([
            'filename' => 'Payslip_' . ($employee->employee_code ?: 'EMP') . '_' . $month . '.html',
            'html' => $html,
            'month' => $month,
            'month_name' => $payslip->month_name,
        ], 'Printable payslip HTML generated');
    }
}
