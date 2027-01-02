<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCheckinRequest;
use App\Models\Employee;
use App\Models\EmployeeMonthlyAttendance;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\Payslip;
use App\Services\AttendanceRuleService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class PortalController extends Controller
{
    /**
     * Dedicated Punch Screen: Check In / Check Out
     */
    public function punch(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        $today = now('Asia/Kolkata')->toDateString();
        $todayAttendance = null;
        $hasCheckedIn = false;
        $hasCheckedOut = false;

        if ($employee) {
            $this->ensureProperRole($user, $employee);

            // Auto check-out if past 07:00 PM and employee did not logout
            AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

            $todayAttendance = Attendance::where('employee_id', $employee->id)
                ->where('date', $today)
                ->first();

            $hasCheckedIn = $todayAttendance && !empty($todayAttendance->check_in);
            $hasCheckedOut = $todayAttendance && !empty($todayAttendance->check_out);
            $todayCheckinRequest = AttendanceCheckinRequest::where('employee_id', $employee->id)
                ->where('date', $today)
                ->first();
        } else {
            $todayCheckinRequest = null;
        }

        $checkInWindow = AttendanceRuleService::isCheckInAllowed(null, $user?->id);
        $checkOutWindow = AttendanceRuleService::isCheckOutAllowed();

        return view('portal.punch', compact(
            'employee',
            'todayAttendance',
            'hasCheckedIn',
            'hasCheckedOut',
            'checkInWindow',
            'checkOutWindow',
            'todayCheckinRequest'
        ));
    }

    /**
     * Employee HRM Portal Dashboard
     */
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        $today = now('Asia/Kolkata')->toDateString();
        $todayAttendance = null;
        $monthAttendances = collect();
        $recentAttendances = collect();
        $presentDays = 0;
        $halfDays = 0;
        $absentDays = 0;
        $leaveDays = 0;
        $attendancePercentage = 100;
        $currentPayslip = null;
        $profileCompletion = 0;

        if ($employee) {
            $this->ensureProperRole($user, $employee);

            // Auto check-out if past 07:00 PM and employee did not logout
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

            $recentAttendances = Attendance::where('employee_id', $employee->id)
                ->orderBy('date', 'desc')
                ->take(7)
                ->get();

            $presentDays = $monthAttendances->where('status', 'Present')->count();
            $halfDays = $monthAttendances->where('status', 'Half-Day')->count();
            $absentDays = $monthAttendances->where('status', 'Absent')->count();
            $leaveDays = $monthAttendances->where('status', 'Leave')->count();

            $totalMarked = $presentDays + $halfDays + $absentDays + $leaveDays;
            if ($totalMarked > 0) {
                $attendancePercentage = round((($presentDays + ($halfDays * 0.5)) / $totalMarked) * 100);
            }

            // Calculate profile completeness score
            $checkFields = [
                $employee->phone,
                $employee->email,
                $employee->address,
                $employee->dob,
                $employee->blood_group,
                $employee->emergency_contact,
                $employee->emergency_contact_relation,
                $employee->bank_name,
                $employee->bank_account_number,
            ];
            $filled = count(array_filter($checkFields, fn($v) => !empty($v)));
            $profileCompletion = round(($filled / count($checkFields)) * 100);

            // Latest Month Payslip preview
            $currentMonth = now('Asia/Kolkata')->format('Y-m');
            $currentPayslip = $this->getPayslipForMonth($employee, $currentMonth);
            $todayCheckinRequest = AttendanceCheckinRequest::where('employee_id', $employee->id)
                ->where('date', $today)
                ->first();
        } else {
            $todayCheckinRequest = null;
        }

        $checkInWindow = AttendanceRuleService::isCheckInAllowed(null, $user?->id);
        $checkOutWindow = AttendanceRuleService::isCheckOutAllowed();

        return view('portal.dashboard', compact(
            'employee',
            'todayAttendance',
            'monthAttendances',
            'recentAttendances',
            'presentDays',
            'halfDays',
            'absentDays',
            'leaveDays',
            'attendancePercentage',
            'currentPayslip',
            'profileCompletion',
            'checkInWindow',
            'checkOutWindow',
            'todayCheckinRequest'
        ));
    }

    /**
     * Self Punch In
     */
    public function punchIn(Request $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();

        if (! $employee) {
            return back()->with('error', 'No active employee profile linked to your account.');
        }

        $today = now('Asia/Kolkata')->toDateString();
        $nowTime = now('Asia/Kolkata')->format('H:i:s');

        $attendance = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'date' => $today,
        ]);

        if ($attendance->check_in) {
            return back()->with('info', 'You have already punched in today at ' . Carbon::parse($attendance->check_in, 'Asia/Kolkata')->format('h:i A'));
        }

        // Check if Check-In time window is currently allowed (Up to 10:45 AM OR 1:30 PM - 2:15 PM)
        $windowCheck = AttendanceRuleService::isCheckInAllowed($nowTime, $user->id);
        if (! $windowCheck['allowed']) {
            if (! empty($windowCheck['can_request_approval'])) {
                $existingRequest = AttendanceCheckinRequest::where('employee_id', $employee->id)
                    ->where('date', $today)
                    ->first();

                if ($existingRequest && $existingRequest->isPending()) {
                    return back()->with('info', 'Your late check-in request (submitted at ' . Carbon::parse($existingRequest->requested_time, 'Asia/Kolkata')->format('h:i A') . ') is already waiting for Branch Admin / Super Admin approval.');
                }

                if (! $this->hasValidCoordinates($request)) {
                    return back()->with('error', 'Live GPS location is required to send Late Check-In Request. Please allow Location access and try again.');
                }

                $selfieInput = $request->file('selfie') ?? $request->input('selfie_data');
                if (! $selfieInput) {
                    return back()->with('error', 'Live selfie is required to send Late Check-In Request.');
                }
                $selfiePath = AttendanceRuleService::storeSelfieImage($employee->id, 'in', $today, $selfieInput);
                if (! $selfiePath) {
                    return back()->with('error', 'Unable to store selfie image on server. Please contact administrator.');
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
                ]);

                return back()->with('success', 'Late check-in request submitted at ' . now('Asia/Kolkata')->format('h:i A') . '. Waiting for Branch Admin or Super Admin approval.');
            }

            return back()->with('error', $windowCheck['message']);
        }

        // Require live GPS coordinates
        if (! $this->hasValidCoordinates($request)) {
            return back()->with('error', 'Live GPS location is required to Punch In. Please enable Location permission and try again.');
        }

        // Capture & store mandatory live selfie
        $selfieInput = $request->file('selfie') ?? $request->input('selfie_data');
        if (! $selfieInput) {
            return back()->with('error', 'Live selfie is required to Punch In. Please capture your selfie and try again.');
        }
        $selfiePath = AttendanceRuleService::storeSelfieImage($employee->id, 'in', $today, $selfieInput);
        if (! $selfiePath) {
            return back()->with('error', 'Unable to store selfie image on server. Please contact administrator.');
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

        $attendance->save();

        AuditLogger::log('punch_in', 'attendances', $attendance->id, null, [
            'employee' => $employee->name,
            'time' => $nowTime,
            'latitude' => $attendance->check_in_latitude,
            'longitude' => $attendance->check_in_longitude,
            'has_selfie' => true,
        ]);

        return back()->with('success', 'Punched in successfully at ' . now('Asia/Kolkata')->format('h:i A') . '! Live location & selfie captured.');
    }

    /**
     * Self Punch Out
     */
    public function punchOut(Request $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();

        if (! $employee) {
            return back()->with('error', 'No active employee profile linked to your account.');
        }

        $today = now('Asia/Kolkata')->toDateString();
        $nowTime = now('Asia/Kolkata')->format('H:i:s');

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('date', $today)
            ->first();

        if (! $attendance || ! $attendance->check_in) {
            return back()->with('error', 'You must punch in first before punching out.');
        }

        $outWindow = AttendanceRuleService::isCheckOutAllowed($nowTime);
        if (! $outWindow['allowed']) {
            return back()->with('error', $outWindow['message']);
        }

        // Require live GPS coordinates
        if (! $this->hasValidCoordinates($request)) {
            return back()->with('error', 'Live GPS location is required to Punch Out. Please enable Location permission and try again.');
        }

        // Capture & store mandatory live selfie
        $selfieInput = $request->file('selfie') ?? $request->input('selfie_data');
        if (! $selfieInput) {
            return back()->with('error', 'Live selfie is required to Punch Out. Please capture your selfie and try again.');
        }
        $selfiePath = AttendanceRuleService::storeSelfieImage($employee->id, 'out', $today, $selfieInput);
        if (! $selfiePath) {
            return back()->with('error', 'Unable to store selfie image on server. Please contact administrator.');
        }

        // Calculate worked hours and determine attendance status
        $eval = AttendanceRuleService::evaluateCheckOut($attendance, $nowTime);

        $attendance->check_out = $nowTime;
        $attendance->check_out_image = $selfiePath;
        $attendance->worked_hours = $eval['worked_hours'];
        $attendance->status = $eval['status'];
        $attendance->has_permission = false;
        $attendance->permission_reason = null;
        if ($eval['notes']) {
            $attendance->notes = ($attendance->notes ? $attendance->notes . ' | ' : '') . $eval['notes'];
        }

        if ($request->filled('latitude')) {
            $attendance->check_out_latitude = $request->input('latitude');
        }
        if ($request->filled('longitude')) {
            $attendance->check_out_longitude = $request->input('longitude');
        }
        if ($request->filled('address')) {
            $attendance->check_out_address = $request->input('address');
        }

        $attendance->save();

        AuditLogger::log('punch_out', 'attendances', $attendance->id, null, [
            'employee' => $employee->name,
            'time' => $nowTime,
            'worked_hours' => $eval['worked_hours'],
            'status' => $eval['status'],
            'latitude' => $attendance->check_out_latitude,
            'longitude' => $attendance->check_out_longitude,
        ]);

        $feedbackMsg = 'Punched out successfully at ' . now('Asia/Kolkata')->format('h:i A') . '!';
        $feedbackMsg .= " Worked: {$eval['worked_hours']} hrs &middot; Marked as: {$eval['status']}.";

        return back()->with('success', $feedbackMsg);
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
     * Full attendance history for this employee (all calendar days up to today / month end).
     */
    public function attendance(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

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

        $calendarDays = collect();
        if ($employee && $lastVisibleDay > 0) {
            AttendanceRuleService::autoCheckOutPendingAttendances($employee->id);

            $recordsByDate = Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->get()
                ->keyBy(fn ($a) => Carbon::parse($a->date)->toDateString());

            $paidHolidays = \App\Models\Holiday::forMonth($selectedMonth, $employee->branch_id, true);

            for ($day = $lastVisibleDay; $day >= 1; $day--) {
                $d = $dateObj->copy()->day($day)->startOfDay();
                $dateKey = $d->toDateString();
                $att = $recordsByDate->get($dateKey);

                if ($att) {
                    $calendarDays->push((object) [
                        'date' => $dateKey,
                        'check_in' => $att->check_in,
                        'check_out' => $att->check_out,
                        'is_auto_checkout' => (bool) $att->is_auto_checkout,
                        'status' => $att->status,
                        'notes' => $att->notes,
                        'is_sunday' => $d->isSunday(),
                    ]);
                } elseif ($d->isSunday()) {
                    $calendarDays->push((object) [
                        'date' => $dateKey,
                        'check_in' => null,
                        'check_out' => null,
                        'is_auto_checkout' => false,
                        'status' => 'Sunday',
                        'notes' => 'Weekly Off (Paid)',
                        'is_sunday' => true,
                    ]);
                } elseif ($holiday = $paidHolidays->get($dateKey)) {
                    $calendarDays->push((object) [
                        'date' => $dateKey,
                        'check_in' => null,
                        'check_out' => null,
                        'is_auto_checkout' => false,
                        'status' => 'Holiday',
                        'notes' => $holiday->title . ' (Paid Holiday)',
                        'is_sunday' => false,
                    ]);
                } else {
                    $calendarDays->push((object) [
                        'date' => $dateKey,
                        'check_in' => null,
                        'check_out' => null,
                        'is_auto_checkout' => false,
                        'status' => 'Absent',
                        'notes' => 'No punch recorded',
                        'is_sunday' => false,
                    ]);
                }
            }
        }

        $attendances = $calendarDays;

        return view('portal.attendance', compact('employee', 'attendances', 'selectedMonth'));
    }

    /**
     * View Employee Profile (Company Locked vs Editable Personal Info)
     */
    public function profile(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        return view('portal.profile', compact('user', 'employee'));
    }

    /**
     * Update Employee's Editable Personal Details Only
     * Locked fields (Employee Code, Branch, Designation, Department, Salary, Status, Joining Date) CANNOT be altered.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::where('user_id', $user->id)->first();

        if (! $employee) {
            return back()->with('error', 'No active employee profile linked to your account.');
        }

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
            'has_previous_experience' => ['required', 'boolean'],
        ]);

        $documentFields = [
            'aadhaar_document' => ['column' => 'aadhaar_document_path', 'required' => true],
            'bank_account_document' => ['column' => 'bank_account_document_path', 'required' => true],
            'experience_letter' => ['column' => 'experience_letter_path', 'required' => false],
            'degree_certificate' => ['column' => 'degree_certificate_path', 'required' => true],
            'marksheet' => ['column' => 'marksheet_path', 'required' => true],
            'relieving_letter' => ['column' => 'relieving_letter_path', 'required' => false],
            'previous_payslip_1' => ['column' => 'previous_payslip_1_path', 'required' => false],
            'previous_payslip_2' => ['column' => 'previous_payslip_2_path', 'required' => false],
            'previous_payslip_3' => ['column' => 'previous_payslip_3_path', 'required' => false],
        ];

        $documentRules = [];
        foreach ($documentFields as $input => $document) {
            $rules = ['nullable', 'file', 'mimes:pdf', 'max:5120'];
            $hasStoredDocument = filled($employee->{$document['column']});

            if (! $hasStoredDocument && $document['required']) {
                $rules[] = 'required';
            }

            $documentRules[$input] = $rules;
        }
        $request->validate($documentRules);

        $previousPaths = [];
        foreach ($documentFields as $input => $document) {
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

            $previousPaths[] = $employee->{$document['column']};
            $validated[$document['column']] = $path;
        }

        // Update employee personal fields only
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

        // Keep linked user's phone/email in sync if provided
        if (! empty($validated['phone']) && $user->phone !== $validated['phone']) {
            $user->phone = $validated['phone'];
        }
        if (! empty($validated['email']) && $user->email !== $validated['email']) {
            $user->email = $validated['email'];
        }
        $user->save();

        AuditLogger::log('update_profile', 'employees', $employee->id, null, [
            'employee' => $employee->name,
            'updated_by' => $user->name,
        ]);

        return back()->with('success', 'Your personal details have been updated successfully!');
    }

    /**
     * Download a private document belonging to the authenticated employee.
     */
    public function downloadProfileDocument(Request $request, string $type): Response
    {
        $documentColumns = [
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
     * Employee Payslips List & Month Selector
     */
    public function payslips(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        $selectedMonth = $request->input('month', now('Asia/Kolkata')->format('Y-m'));
        $currentPayslip = null;
        $allPayslips = collect();

        // Build list of recent 12 months for selector
        $availableMonths = [];
        $currentDate = now('Asia/Kolkata')->startOfMonth();
        for ($i = 0; $i < 12; $i++) {
            $mKey = $currentDate->format('Y-m');
            $mLabel = $currentDate->format('F Y');
            $availableMonths[$mKey] = $mLabel;
            $currentDate->subMonth();
        }

        $isAttendanceApproved = false;
        if ($employee) {
            $isAttendanceApproved = EmployeeMonthlyAttendance::isMonthApprovedForEmployee($employee->id, $selectedMonth);
            $currentPayslip = $this->getPayslipForMonth($employee, $selectedMonth);
            $allPayslips = Payslip::where('employee_id', $employee->id)
                ->orderBy('salary_month', 'desc')
                ->get();
        }

        return view('portal.payslips', compact(
            'employee',
            'currentPayslip',
            'allPayslips',
            'selectedMonth',
            'availableMonths',
            'isAttendanceApproved'
        ));
    }

    /**
     * Standalone / Print view of a specific month's payslip
     */
    public function showPayslip(Request $request, string $month): View|RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        if (! $employee) {
            abort(404, 'Employee record not found.');
        }

        if (! EmployeeMonthlyAttendance::isMonthApprovedForEmployee($employee->id, $month)) {
            return redirect()->route('portal.payslips', ['month' => $month])
                ->with('payslip_locked', "Currently don't have access. Payslip will open only after Monthly Attendance is approved.");
        }

        $payslip = $this->getPayslipForMonth($employee, $month);
        if (! $payslip) {
            abort(404, 'Payslip could not be generated for ' . $month);
        }

        return view('portal.payslip-print', compact('employee', 'payslip'));
    }

    /**
     * Download a specific month's payslip as a PDF file.
     */
    public function downloadPayslip(Request $request, string $month)
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();

        if (! $employee) {
            abort(404, 'Employee record not found.');
        }

        if (! EmployeeMonthlyAttendance::isMonthApprovedForEmployee($employee->id, $month)) {
            return redirect()->route('portal.payslips', ['month' => $month])
                ->with('payslip_locked', "Currently don't have access. Payslip will open only after Monthly Attendance is approved.");
        }

        $payslip = $this->getPayslipForMonth($employee, $month);
        if (! $payslip) {
            abort(404, 'Payslip could not be generated for ' . $month);
        }

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $employee->employee_code ?: $employee->name);
        $filename = "Payslip_{$safeCode}_{$payslip->salary_month}.pdf";

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('portal.payslip-pdf', compact('employee', 'payslip'))
            ->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Helper to retrieve or automatically generate a complete payslip for a given month.
     * Implements:
     * 1. Prorated days for mid-month joinees (effective from joining date to end of month)
     * 2. Full calendar cycle (Day 1 to Last Day) for subsequent months
     * 3. All Sundays automatically treated as Paid Holidays (0 LOP, count as Present)
     * 4. Automated Loss of Pay (LOP) calculated from Monday-Saturday attendance punches
     * 5. Custom Admin salary split applied (Basic, HRA, Allowances) or statutory auto-split
     */
    public static function getPayslipForMonth(?Employee $employee, string $salaryMonth): ?Payslip
    {
        if (! $employee) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m', $salaryMonth, 'Asia/Kolkata');
        } catch (\Throwable $e) {
            $date = now('Asia/Kolkata');
            $salaryMonth = $date->format('Y-m');
        }

        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();
        $totalDaysInMonth = $date->daysInMonth;
        $isCurrentMonth = ($salaryMonth === now('Asia/Kolkata')->format('Y-m'));

        // Payslip is strictly locked until Monthly Attendance is Final Approved
        $approvedMonthly = EmployeeMonthlyAttendance::where('employee_id', $employee->id)
            ->where('month', $salaryMonth)
            ->where('approval_status', EmployeeMonthlyAttendance::STATUS_APPROVED)
            ->first();

        if (! $approvedMonthly) {
            return null;
        }

        // If payslip is already manually customized/saved by Admin, or past month, return it directly
        $existingPayslip = Payslip::where('employee_id', $employee->id)
            ->where('salary_month', $salaryMonth)
            ->first();

        if ($existingPayslip && ($existingPayslip->is_manual || ! $isCurrentMonth) && ! request()->boolean('refresh')) {
            return $existingPayslip;
        }

        // Determine Effective Start Day based on Joining Date
        // If employee joined this month (e.g. joined Nov 21): eligible days start from Nov 21 to Nov 30 (10 days)
        // If employee joined earlier: eligible days start from Day 1 to Last Day of month (full cycle)
        $joiningDate = $employee->joining_date ? Carbon::parse($employee->joining_date, 'Asia/Kolkata') : null;
        $effectiveStartDay = 1;
        $preJoiningDays = 0;

        if ($joiningDate && $joiningDate->format('Y-m') === $salaryMonth) {
            $effectiveStartDay = min($joiningDate->day, $totalDaysInMonth);
            $preJoiningDays = $effectiveStartDay - 1;
        } elseif ($joiningDate && $joiningDate->gt($endOfMonth)) {
            // Employee joins in a future month — not yet on payroll for this month
            return null;
        }

        $eligibleDays = max(0, $totalDaysInMonth - $preJoiningDays);

        // Fetch attendance logs for this employee in this month
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get()
            ->keyBy(fn ($a) => Carbon::parse($a->date)->toDateString());

        // Evaluate day-by-day:
        // - All Sundays = Automatic Paid Holiday (0 LOP, treated as Present)
        // - Monday-Saturday = Evaluated from attendance punches / HR records
        $lopDays = 0.0;
        $paidSundays = 0;
        $workedDays = 0;
        $absentDays = 0.0;
        $todayDate = now('Asia/Kolkata')->startOfDay();

        for ($day = $effectiveStartDay; $day <= $totalDaysInMonth; $day++) {
            $currentDayDate = $date->copy()->day($day)->startOfDay();
            $dateKey = $currentDayDate->toDateString();
            $isSunday = $currentDayDate->isSunday();

            if ($isSunday) {
                // All Sundays are automatic paid holidays (treated as Present)!
                $paidSundays++;
                continue;
            }

            // Weekday (Monday - Saturday)
            $att = $attendances->get($dateKey);
            if ($att) {
                if ($att->status === 'Present') {
                    $workedDays += 1;
                } elseif ($att->status === 'Half-Day') {
                    $workedDays += 0.5;
                    $absentDays += 0.5;
                } elseif ($att->status === 'Leave') {
                    // Approved paid leave
                    $workedDays += 1;
                } elseif ($att->status === 'Absent') {
                    $absentDays += 1.0;
                }
            }
        }

        $monthEnded = now('Asia/Kolkata')->greaterThanOrEqualTo($endOfMonth->copy()->endOfDay());
        $paymentStatus = $monthEnded ? 'Paid' : 'In Progress';

        // Use exact approved Paid Days & LOP Days from approved Monthly Attendance
        $totalDaysPresent = (float) $approvedMonthly->paid_days;
        $totalLopDays = (float) $approvedMonthly->lop_days;

        // Monthly Salary & Component Breakdown (Form XXVIII: Basic, DA, Bonus, Leave Encashment, Other Allowance)
        $monthlyGrossSalary = (float) ($employee->salary > 0 ? $employee->salary : 20000.00);

        // Fixed monthly bases prorated by paid/present days:
        // Basic = 6000, DA = 5735, HRA = 4473, Other Allowance = remaining (max 0)
        $basicBase = 6000.00;
        $daBase = 5735.00;
        $hraBase = 4473.00;
        $otherBase = max(0.00, $monthlyGrossSalary - ($basicBase + $daBase + $hraBase));

        $ratio = $totalDaysInMonth > 0 ? ($totalDaysPresent / $totalDaysInMonth) : 0;
        $basic = round($basicBase * $ratio, 2);
        $da = round($daBase * $ratio, 2);
        $hra = round($hraBase * $ratio, 2);
        $other = round($otherBase * $ratio, 2);
        $bonus = 0.00;
        $leaveEncashment = round(((float) ($employee->leave_encashment ?? 0)), 2);

        // Earnings are already prorated by paid days — no separate LOP deduction to avoid double counting
        $lopDeduction = 0.00;

        // Deductions (PF, ESI, Prof. Tax)
        // 1. Employee PF: 12% of calculated/earned Basic Salary
        $pf = round($basic * 0.12, 2);

        // 2. Employee ESI: Set to 0 for now
        $esi = 0.00;

        // 3. Professional Tax (PT): Fixed ₹208 for everyone
        $pt = 208.00;

        // Final Gross includes PF + PT
        $gross = round($basic + $da + $hra + $leaveEncashment + $other + $pf + $pt, 2);

        $totalDeductions = round($pf + $esi + $pt + $lopDeduction, 2);
        $netSalary = max(0, round($gross - $totalDeductions, 2));

        $remarks = $preJoiningDays > 0
            ? 'Joining Month: Started from ' . $joiningDate->format('d M Y') . ' (' . $totalDaysPresent . ' days present in tenure)'
            : 'Full Month Statement (' . $totalDaysInMonth . ' calendar days, ' . $totalDaysPresent . ' days present)';

        if ($isCurrentMonth && ! $monthEnded) {
            $remarks .= ' • Month in Progress: Final attendance & LOP amount will be calculated on month end (' . $endOfMonth->format('d M Y') . ')';
        }

        return Payslip::updateOrCreate([
            'employee_id' => $employee->id,
            'salary_month' => $salaryMonth,
        ], [
            'month_name' => $date->format('F Y'),
            'basic_salary' => $basic,
            'da' => $da,
            'bonus' => $bonus,
            'leave_encashment' => $leaveEncashment,
            'hra' => $hra,
            'conveyance_allowance' => 0.00,
            'special_allowance' => 0.00,
            'other_allowance' => $other,
            'gross_salary' => $gross,
            'pf_deduction' => $pf,
            'esi_deduction' => $esi,
            'professional_tax' => $pt,
            'lop_days' => $totalLopDays,
            'lop_deduction' => $lopDeduction,
            'other_deductions' => 0,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'total_working_days' => $totalDaysInMonth,
            'paid_days' => $totalDaysPresent,
            'payment_status' => $paymentStatus,
            'payment_date' => $endOfMonth->toDateString(),
            'remarks' => $remarks,
        ]);
    }

    /**
     * Branch-wise Holidays & Employee's own Leave History
     */
    public function holidays(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee ?? Employee::with('branch')->where('user_id', $user->id)->first();
        $selectedYear = (int) $request->input('year', now('Asia/Kolkata')->year);

        $holidays = Holiday::with('branch')
            ->whereYear('date', $selectedYear)
            ->when($employee?->branch_id, function ($q) use ($employee) {
                $q->where(function ($sub) use ($employee) {
                    $sub->whereNull('branch_id')->orWhere('branch_id', $employee->branch_id);
                });
            }, fn ($q) => $q->whereNull('branch_id'))
            ->orderBy('date')
            ->get();

        $leaves = $employee
            ? Leave::where('employee_id', $employee->id)
                ->whereYear('from_date', $selectedYear)
                ->orderByDesc('from_date')
                ->get()
            : collect();

        return view('portal.holidays', compact('employee', 'holidays', 'leaves', 'selectedYear'));
    }

    /**
     * Ensure office/digital employees do not inadvertently hold CRM fieldmarketer role
     */
    private function ensureProperRole($user, $employee): void
    {
        if ($user && $employee && $user->hasRole('fieldmarketer')) {
            $desig = strtolower($employee->designation ?? '');
            if (str_contains($desig, 'digital') || str_contains($desig, 'web') || str_contains($desig, 'seo') || str_contains($desig, 'content')) {
                $employeeRole = \App\Models\Role::where('slug', 'employee')->first();
                if ($employeeRole) {
                    $user->roles()->sync([$employeeRole->id]);
                    $user->load('roles');
                }
            }
        }
    }
}
