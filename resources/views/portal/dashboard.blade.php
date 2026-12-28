@extends('layouts.portal')
@section('title', 'Employee Dashboard')

@section('content')
<!-- Header Welcome Banner (Compact & Crisp) -->
<div class="card border-0 shadow-sm mb-3 bg-white">
    <div class="card-body p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                <span>Welcome back, {{ $employee ? $employee->name : auth()->user()->name }}!</span>
                <span style="font-size: 1.3rem;">👋</span>
            </h4>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($employee)
                    <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace px-2 py-1">
                        <i class="bi bi-person-badge me-1"></i>{{ $employee->employee_code }}
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                        <i class="bi bi-geo-alt me-1"></i>{{ $employee->branch?->name ?? 'Headquarters' }}
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">
                        <i class="bi bi-briefcase me-1"></i>{{ $employee->designation }}
                    </span>
                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                        <i class="bi bi-building me-1"></i>{{ $employee->department ?? 'General' }}
                    </span>
                @else
                    <span class="badge bg-warning-subtle text-warning border px-2 py-1">
                        Profile Pending Link
                    </span>
                @endif
            </div>
        </div>

        <div class="text-end">
            <div class="text-muted small">{{ now()->format('l, d F Y') }}</div>
            <div id="liveClock" class="fs-4 fw-bold text-success font-monospace lh-1 mt-1">--:--:--</div>
        </div>
    </div>
</div>

<!-- 4 Key Stat Metric Cards -->
<div class="row g-3 mb-3">
    <!-- 1. Today's Status -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">TODAY'S STATUS</span>
                        <span class="badge {{ $todayAttendance ? ($todayAttendance->check_out ? 'bg-secondary' : 'bg-success') : 'bg-warning text-dark' }}">
                            {{ $todayAttendance ? ($todayAttendance->check_out ? 'Day Done' : 'Punched In') : 'Not Punched' }}
                        </span>
                    </div>
                    <div class="fs-4 fw-bold text-dark mb-1">
                        @if($todayAttendance && $todayAttendance->check_in)
                            {{ \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') }}
                        @else
                            <span class="text-secondary fs-5">Pending Check-in</span>
                        @endif
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2 small">
                    <span class="text-muted text-truncate" style="max-width: 140px;">
                        @if($todayAttendance && $todayAttendance->check_out)
                            Out: {{ \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') }}
                        @else
                            {{ $todayAttendance ? 'Working Now' : 'Start your shift' }}
                        @endif
                    </span>
                    <a href="{{ route('portal.punch') }}" class="text-success fw-semibold text-decoration-none text-nowrap">
                        Punch Desk &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Monthly Attendance -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">THIS MONTH ({{ now()->format('M') }})</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                            {{ $attendancePercentage }}% Rate
                        </span>
                    </div>
                    <div class="fs-4 fw-bold text-dark mb-1">
                        <span class="text-success">{{ $presentDays }}</span> <span class="text-muted fs-6 fw-normal">Present</span>
                        @if($halfDays > 0)
                            <span class="text-muted fs-6">&middot;</span> <span class="text-warning fs-6">{{ $halfDays }} Half</span>
                        @endif
                        @if($absentDays > 0)
                            <span class="text-muted fs-6">&middot;</span> <span class="text-danger fs-6">{{ $absentDays }} Absent</span>
                        @endif
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2 small">
                    <span class="text-muted">Leaves: {{ $leaveDays }}</span>
                    <a href="{{ route('portal.attendance') }}" class="text-primary fw-semibold text-decoration-none">
                        View Log &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Current Monthly Salary & Payslip -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">NET SALARY ({{ now()->format('M') }})</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-shield-check me-1"></i>Payable
                        </span>
                    </div>
                    <div class="fs-4 fw-bold text-success mb-1">
                        ₹{{ number_format($currentPayslip?->net_salary ?? ($employee?->salary ?? 0), 2) }}
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2 small">
                    <span class="text-muted">Gross: ₹{{ number_format($employee?->salary ?? 0, 0) }}</span>
                    @if($currentPayslip)
                        <a href="{{ route('portal.payslips') }}" class="text-success fw-semibold text-decoration-none">
                            Get Payslip &rarr;
                        </a>
                    @else
                        <button type="button" class="btn btn-link btn-sm p-0 text-warning-emphasis fw-semibold text-decoration-none" data-bs-toggle="modal" data-bs-target="#dashboardPayslipLockedModal">
                            <i class="bi bi-lock-fill me-1"></i>Get Payslip
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Profile & Emergency Completeness -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">PROFILE & EMERGENCY</span>
                        <span class="badge {{ $profileCompletion >= 80 ? 'bg-success' : 'bg-warning text-dark' }}">
                            {{ $profileCompletion }}% Done
                        </span>
                    </div>
                    <div class="progress mb-2" style="height: 6px;">
                        <div class="progress-bar {{ $profileCompletion >= 80 ? 'bg-success' : 'bg-warning' }}" role="progressbar" style="width: {{ $profileCompletion }}%;"></div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2 small">
                    <span class="text-muted text-truncate" style="max-width: 140px;">
                        {{ $employee?->emergency_contact ? 'Emergency contact set' : 'Add emergency contact' }}
                    </span>
                    <a href="{{ route('portal.profile') }}" class="text-info fw-semibold text-decoration-none">
                        Edit Profile &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- Daily Attendance Punch Widget -->
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold text-dark">
                    <i class="bi bi-clock-history text-success me-2"></i>Daily Punch Desk
                </h6>
                <span class="badge {{ $todayAttendance ? 'bg-success' : 'bg-secondary' }}">
                    {{ $todayAttendance ? $todayAttendance->status : 'Not Punched Today' }}
                </span>
            </div>

            <div class="card-body p-3 p-md-4 text-center d-flex flex-column justify-content-center">
                @if(!$employee)
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        No employee profile is linked to your user account. Please contact your Branch Admin.
                    </div>
                @elseif(!$todayAttendance || !$todayAttendance->check_in)
                    {{-- Not punched in yet --}}
                    @php
                        $windowCheck = $checkInWindow ?? app(\App\Services\AttendanceRuleService::class)->isCheckInAllowed();
                    @endphp
                    <div class="py-2">
                        @if($windowCheck['allowed'])
                            <div class="mb-2">
                                <i class="bi bi-box-arrow-in-right text-success" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-1">Ready to start work?</h5>
                            <p class="text-muted small mb-3">Record your daily punch-in timestamp and live location.</p>

                            <form method="POST" action="{{ route('portal.punch_in') }}" id="quickPunchInForm">
                                @csrf
                                <input type="hidden" name="latitude" id="quickInLat">
                                <input type="hidden" name="longitude" id="quickInLng">
                                <input type="hidden" name="address" id="quickInAddr">
                                <input type="hidden" name="selfie_data" id="quickInSelfie">
                                <button type="button" onclick="openQuickSelfieModal('quickPunchInForm', 'quickInSelfie', 'Punch In Now')" class="btn punch-btn-in btn-lg px-4 py-2 rounded-pill fw-semibold shadow-sm">
                                    <i class="bi bi-camera-fill me-2"></i>Punch In Now
                                </button>
                            </form>
                        @elseif(!empty($windowCheck['can_request_approval']))
                            @if(isset($todayCheckinRequest) && $todayCheckinRequest && $todayCheckinRequest->isPending())
                                <div class="mb-2">
                                    <i class="bi bi-hourglass-split text-warning" style="font-size: 3rem;"></i>
                                </div>
                                <h5 class="fw-bold text-dark mb-1">Approval Pending</h5>
                                <p class="text-muted small mb-0">
                                    Late check-in requested at <strong>{{ \Carbon\Carbon::parse($todayCheckinRequest->requested_time, 'Asia/Kolkata')->format('h:i A') }}</strong>. Waiting for Branch Admin / Super Admin approval.
                                </p>
                            @else
                                <div class="mb-2">
                                    <i class="bi bi-send-check-fill text-warning" style="font-size: 3rem;"></i>
                                </div>
                                <h5 class="fw-bold text-dark mb-1">Late Check-In Approval</h5>
                                <p class="text-muted small mb-3">{{ $windowCheck['message'] }}</p>

                                <form method="POST" action="{{ route('portal.punch_in') }}" id="quickPunchInForm">
                                    @csrf
                                    <input type="hidden" name="latitude" id="quickInLat">
                                    <input type="hidden" name="longitude" id="quickInLng">
                                    <input type="hidden" name="address" id="quickInAddr">
                                    <input type="hidden" name="selfie_data" id="quickInSelfie">
                                    <button type="button" onclick="openQuickSelfieModal('quickPunchInForm', 'quickInSelfie', 'Request Late Check-In')" class="btn btn-warning text-dark btn-lg px-4 py-2 rounded-pill fw-semibold shadow-sm">
                                        <i class="bi bi-camera-fill me-2"></i>Request Late Check-In
                                    </button>
                                </form>
                            @endif
                        @else
                            <div class="mb-2">
                                <i class="bi bi-lock-fill text-secondary" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="fw-bold text-secondary mb-1">Check-in Window Closed</h5>
                            <p class="text-muted small mb-3">{{ $windowCheck['message'] }}</p>
                            <button type="button" class="btn btn-secondary btn-lg px-4 py-2 rounded-pill fw-semibold shadow-sm" disabled style="opacity: 0.7; cursor: not-allowed;">
                                <i class="bi bi-lock-fill me-2"></i>Punch In Locked
                            </button>
                        @endif
                    </div>
                @elseif($todayAttendance->check_in && !$todayAttendance->check_out)
                    {{-- Punched in, waiting for punch out --}}
                    @php
                        $inTime = \Carbon\Carbon::parse($todayAttendance->check_in);
                        $elapsedMinutes = max(0, $inTime->diffInMinutes(now()));
                        $elapsedHours = floor($elapsedMinutes / 60);
                        $elapsedRemainingMinutes = $elapsedMinutes % 60;
                    @endphp
                    <div class="py-2">
                        <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 60px; height: 60px;">
                            <i class="bi bi-check-lg fs-1"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">You are currently working</h5>
                        <div class="text-muted small mb-2">
                            Checked in at: <strong class="text-success font-monospace fs-6">{{ $inTime->format('h:i A') }}</strong>
                        </div>
                        <div class="mb-3">
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill font-monospace">
                                <i class="bi bi-stopwatch me-1 text-primary"></i>Working: <strong>{{ $elapsedHours }}h {{ $elapsedRemainingMinutes }}m</strong>
                            </span>
                        </div>

                        @if($checkOutWindow['allowed'] ?? true)
                            <form method="POST" action="{{ route('portal.punch_out') }}" id="quickPunchOutForm">
                                @csrf
                                <input type="hidden" name="latitude" id="quickOutLat">
                                <input type="hidden" name="longitude" id="quickOutLng">
                                <input type="hidden" name="address" id="quickOutAddr">
                                <input type="hidden" name="selfie_data" id="quickOutSelfie">
                                <button type="button" onclick="openQuickSelfieModal('quickPunchOutForm', 'quickOutSelfie', 'Punch Out (End Day)')" class="btn punch-btn-out btn-lg px-4 py-2 rounded-pill fw-semibold shadow-sm">
                                    <i class="bi bi-camera-fill me-2"></i>Punch Out (End Day)
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-secondary btn-lg px-4 py-2 rounded-pill fw-semibold shadow-sm" disabled style="opacity: 0.7; cursor: not-allowed;">
                                <i class="bi bi-lock-fill me-2"></i>Punch Out Closed (Opens 07:00 AM)
                            </button>
                        @endif
                    </div>
                @else
                    {{-- Punched out for the day --}}
                    @if($todayAttendance && $todayAttendance->is_auto_checkout)
                        <div class="py-2">
                            <div class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis rounded-circle mb-3" style="width: 60px; height: 60px;">
                                <i class="bi bi-clock-history fs-2"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-1">Auto Logged Out</h5>
                            <div class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 text-wrap mb-2">
                                <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                                Employee did not logout — System auto logged out at 08:30 PM
                            </div>
                            <div class="d-flex justify-content-center gap-3 my-2 small">
                                <div class="p-2 px-3 bg-light rounded border">
                                    <span class="text-muted d-block" style="font-size: 0.72rem;">CHECK IN</span>
                                    <strong class="text-success font-monospace">{{ \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') }}</strong>
                                </div>
                                <div class="p-2 px-3 bg-light rounded border">
                                    <span class="text-muted d-block" style="font-size: 0.72rem;">CHECK OUT (AUTO)</span>
                                    <strong class="text-warning-emphasis font-monospace">{{ \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') }}</strong>
                                </div>
                            </div>
                            <div class="badge bg-light text-dark border px-3 py-1 mt-1 font-monospace">
                                Status: <strong>{{ $todayAttendance->status }}</strong> ({{ $todayAttendance->worked_hours }} hrs)
                            </div>
                        </div>
                    @else
                        <div class="py-2">
                            <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle mb-3" style="width: 60px; height: 60px;">
                                <i class="bi bi-moon-stars-fill fs-2"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-1">Work Day Completed!</h5>
                            <div class="d-flex justify-content-center gap-3 my-2 small">
                                <div class="p-2 px-3 bg-light rounded border">
                                    <span class="text-muted d-block" style="font-size: 0.72rem;">CHECK IN</span>
                                    <strong class="text-success font-monospace">{{ \Carbon\Carbon::parse($todayAttendance->check_in)->format('h:i A') }}</strong>
                                </div>
                                <div class="p-2 px-3 bg-light rounded border">
                                    <span class="text-muted d-block" style="font-size: 0.72rem;">CHECK OUT</span>
                                    <strong class="text-danger font-monospace">{{ \Carbon\Carbon::parse($todayAttendance->check_out)->format('h:i A') }}</strong>
                                </div>
                            </div>
                            <div class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 mt-2">
                                <i class="bi bi-check-all me-1"></i>Attendance Recorded for Today
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Attendance Log -->
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold text-dark">
                    <i class="bi bi-calendar2-range text-primary me-2"></i>Recent Attendance (Last 7 Days)
                </h6>
                <a href="{{ route('portal.attendance') }}" class="btn btn-sm btn-outline-secondary">
                    View Full Month
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted" style="font-size: 0.75rem;">
                            <th>DATE</th>
                            <th>STATUS</th>
                            <th>IN TIME</th>
                            <th>OUT TIME</th>
                            <th>LOCATION / NOTES</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAttendances as $att)
                            <tr>
                                <td class="fw-semibold small">
                                    {{ \Carbon\Carbon::parse($att->date)->format('d M Y') }}
                                    <div class="text-muted" style="font-size: 0.7rem;">{{ \Carbon\Carbon::parse($att->date)->format('l') }}</div>
                                </td>
                                <td>
                                    @if($att->status === 'Present')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Present</span>
                                    @elseif($att->status === 'Half-Day')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Half-Day</span>
                                    @elseif($att->status === 'Leave')
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">Leave</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Absent</span>
                                    @endif
                                </td>
                                <td class="small font-monospace">{{ $att->check_in ? \Carbon\Carbon::parse($att->check_in)->format('h:i A') : '—' }}</td>
                                <td class="small font-monospace">
                                    @if($att->check_out)
                                        <span>{{ \Carbon\Carbon::parse($att->check_out)->format('h:i A') }}</span>
                                        @if($att->is_auto_checkout)
                                            <span class="badge bg-warning text-dark border ms-1" style="font-size: 0.65rem;" title="Employee did not logout — Auto logged out at 08:30 PM">
                                                Auto
                                            </span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    @if($att->check_in_address)
                                        <span title="{{ $att->check_in_address }}"><i class="bi bi-geo-alt text-success me-1"></i>{{ Str::limit($att->check_in_address, 22) }}</span>
                                    @elseif($att->notes)
                                        {{ $att->notes }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted small">
                                    No recent attendance records found. Use the Punch Desk to start logging!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Section: Emergency & Personal Info + Latest Payslip -->
<div class="row g-3">
    <!-- Emergency & Personal Info Card -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold text-dark">
                    <i class="bi bi-shield-exclamation text-danger me-2"></i>Emergency Contact & Personal Info
                </h6>
                <a href="{{ route('portal.profile') }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-pencil me-1"></i>Edit Profile
                </a>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <label class="text-muted d-block" style="font-size: 0.72rem;">EMERGENCY PHONE</label>
                        <span class="fw-bold text-danger fs-6">{{ $employee?->emergency_contact ?: '— Not Provided' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <label class="text-muted d-block" style="font-size: 0.72rem;">RELATIONSHIP / CONTACT</label>
                        <span class="fw-semibold text-dark">{{ $employee?->emergency_contact_relation ?: '— Not Set' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <label class="text-muted d-block" style="font-size: 0.72rem;">PRIMARY MOBILE</label>
                        <span class="text-dark fw-semibold">{{ $employee?->phone ?: '—' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <label class="text-muted d-block" style="font-size: 0.72rem;">EMAIL ADDRESS</label>
                        <span class="text-dark">{{ $employee?->email ?: '—' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <label class="text-muted d-block" style="font-size: 0.72rem;">BLOOD GROUP</label>
                        @if($employee?->blood_group)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                <i class="bi bi-droplet-fill me-1"></i>{{ $employee->blood_group }}
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <label class="text-muted d-block" style="font-size: 0.72rem;">DATE OF BIRTH</label>
                        <span class="text-dark">{{ $employee?->dob?->format('d M Y') ?? '—' }}</span>
                    </div>
                    @if($employee?->address)
                        <div class="col-12">
                            <label class="text-muted d-block" style="font-size: 0.72rem;">RESIDENTIAL ADDRESS</label>
                            <p class="small bg-light p-2 rounded mb-0 text-dark">{{ $employee->address }}</p>
                        </div>
                    @endif
                </div>

                @if(!$employee?->emergency_contact)
                    <div class="alert alert-warning mt-3 mb-0 small d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div>
                            Emergency contact is not set. <a href="{{ route('portal.profile') }}" class="alert-link">Click here to add emergency contact</a>.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Latest Payslip Card -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold text-dark">
                    <i class="bi bi-receipt-cutoff text-success me-2"></i>Latest Payslip ({{ now()->format('F Y') }})
                </h6>
                <a href="{{ route('portal.payslips') }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-arrow-right me-1"></i>All Payslips
                </a>
            </div>
            <div class="card-body p-3 p-md-4">
                @if($currentPayslip)
                    <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3 mb-3 border">
                        <div>
                            <span class="text-muted small d-block">Estimated Net Take-Home</span>
                            <h3 class="fw-bold text-success mb-0 font-monospace">₹{{ number_format($currentPayslip->net_salary, 2) }}</h3>
                        </div>
                        <span class="badge bg-success px-3 py-2">
                            <i class="bi bi-check-circle me-1"></i>{{ $currentPayslip->payment_status }}
                        </span>
                    </div>

                    <div class="row g-2 mb-3 small">
                        <div class="col-6 d-flex justify-content-between border-bottom pb-1">
                            <span class="text-muted">Basic Salary:</span>
                            <span class="fw-semibold">₹{{ number_format($currentPayslip->basic_salary, 2) }}</span>
                        </div>
                        <div class="col-6 d-flex justify-content-between border-bottom pb-1">
                            <span class="text-muted">HRA:</span>
                            <span class="fw-semibold">₹{{ number_format($currentPayslip->hra, 2) }}</span>
                        </div>
                        <div class="col-6 d-flex justify-content-between border-bottom pb-1">
                            <span class="text-muted">Conveyance:</span>
                            <span class="fw-semibold">₹{{ number_format($currentPayslip->conveyance_allowance, 2) }}</span>
                        </div>
                        <div class="col-6 d-flex justify-content-between border-bottom pb-1">
                            <span class="text-muted">Special Allowance:</span>
                            <span class="fw-semibold">₹{{ number_format($currentPayslip->special_allowance, 2) }}</span>
                        </div>
                        <div class="col-6 d-flex justify-content-between border-bottom pb-1 text-danger">
                            <span>PF & ESI Deductions:</span>
                            <span class="fw-semibold">-₹{{ number_format($currentPayslip->pf_deduction + $currentPayslip->esi_deduction, 2) }}</span>
                        </div>
                        <div class="col-6 d-flex justify-content-between border-bottom pb-1 text-danger">
                            <span>Professional Tax:</span>
                            <span class="fw-semibold">-₹{{ number_format($currentPayslip->professional_tax, 2) }}</span>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="{{ route('portal.payslip.show', $currentPayslip->salary_month) }}" class="btn btn-success btn-sm flex-grow-1 shadow-sm" target="_blank">
                            <i class="bi bi-printer me-1"></i>View & Print Official Payslip
                        </a>
                        <a href="{{ route('portal.payslips') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-eye me-1"></i>Details
                        </a>
                    </div>
                @else
                    <div class="text-center py-4 text-muted small">
                        <i class="bi bi-lock-fill fs-1 d-block mb-2 text-warning"></i>
                        <div class="fw-semibold text-dark mb-1">Currently don't have access</div>
                        Payslip will open after Monthly Attendance is approved by Branch Admin &amp; Super Admin.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if(! $currentPayslip)
<div class="modal fade" id="dashboardPayslipLockedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-warning-subtle py-3">
                <h6 class="modal-title fw-bold text-warning-emphasis mb-0">
                    <i class="bi bi-shield-lock-fill me-2"></i>Access Restricted
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis mb-3" style="width:56px;height:56px;">
                    <i class="bi bi-lock-fill fs-3"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Currently don't have access</h5>
                <p class="text-muted small mb-0">
                    Your payslip for <strong>{{ now('Asia/Kolkata')->format('F Y') }}</strong> will open only after Monthly Attendance is approved by Branch Admin &amp; Super Admin.
                </p>
            </div>
            <div class="modal-footer border-0 bg-light justify-content-center py-3">
                <button type="button" class="btn btn-success btn-sm rounded-pill px-4" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Quick Selfie Capture Modal for Dashboard Punch -->
<div class="modal fade" id="quickSelfieModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark">
                    <i class="bi bi-camera-fill text-success me-2"></i><span id="quickSelfieModalTitle">Capture Live Selfie</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4">
                <p class="small text-muted mb-3">Live selfie verification is required to complete your punch.</p>
                <div class="position-relative mx-auto rounded-3 overflow-hidden bg-dark mb-3" style="max-width: 320px; aspect-ratio: 4/3;">
                    <video id="quickSelfieVideo" autoplay playsinline muted class="w-100 h-100 object-fit-cover" style="transform: scaleX(-1);"></video>
                    <img id="quickSelfiePreview" src="" alt="Selfie" class="w-100 h-100 object-fit-cover d-none">
                    <div id="quickCameraFallbackMsg" class="position-absolute top-50 start-50 translate-middle text-white small px-2 d-none w-100">
                        <i class="bi bi-camera-video-off fs-4 d-block mb-1"></i>
                        <span>Camera unavailable. Use Upload/Take Photo below.</span>
                    </div>
                </div>
                <canvas id="quickSelfieCanvas" class="d-none"></canvas>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" id="quickCaptureBtn" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="bi bi-camera me-1"></i>Take Selfie
                    </button>
                    <button type="button" id="quickRetakeBtn" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold d-none">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Retake
                    </button>
                    <button type="button" id="quickConfirmSubmitBtn" class="btn btn-success rounded-pill px-4 fw-semibold d-none">
                        <i class="bi bi-check-circle-fill me-1"></i>Confirm & Punch
                    </button>
                    <label for="quickSelfieFileFallback" id="quickFallbackLabel" class="btn btn-outline-primary rounded-pill px-3 fw-semibold mb-0 d-none cursor-pointer">
                        <i class="bi bi-upload me-1"></i>Take / Upload Photo
                    </label>
                    <input type="file" id="quickSelfieFileFallback" accept="image/*" capture="user" class="d-none">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function updateLiveClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const clockEl = document.getElementById('liveClock');
        if (clockEl) {
            clockEl.textContent = timeStr;
        }
    }
    setInterval(updateLiveClock, 1000);
    updateLiveClock();

    if (typeof window.fetchAccurateGeoLocation === 'function') {
        window.fetchAccurateGeoLocation({
            onLocation: function ({ lat, lng, address }) {
                const inLat = document.getElementById('quickInLat');
                const inLng = document.getElementById('quickInLng');
                const inAddr = document.getElementById('quickInAddr');
                const outLat = document.getElementById('quickOutLat');
                const outLng = document.getElementById('quickOutLng');
                const outAddr = document.getElementById('quickOutAddr');
                if (inLat && inLng) { inLat.value = lat; inLng.value = lng; }
                if (inAddr) inAddr.value = address;
                if (outLat && outLng) { outLat.value = lat; outLng.value = lng; }
                if (outAddr) outAddr.value = address;
            },
            onError: function (err) {
                console.log('Location:', err.message);
            },
        });
    }

    let quickTargetFormId = null;
    let quickTargetInputId = null;
    let quickStream = null;
    let quickSelfieData = '';

    function stopQuickCamera() {
        if (quickStream) {
            quickStream.getTracks().forEach(t => t.stop());
            quickStream = null;
        }
    }

    function openQuickSelfieModal(formId, inputId, title) {
        quickTargetFormId = formId;
        quickTargetInputId = inputId;
        quickSelfieData = '';

        const modalEl = document.getElementById('quickSelfieModal');
        const video = document.getElementById('quickSelfieVideo');
        const preview = document.getElementById('quickSelfiePreview');
        const captureBtn = document.getElementById('quickCaptureBtn');
        const retakeBtn = document.getElementById('quickRetakeBtn');
        const confirmBtn = document.getElementById('quickConfirmSubmitBtn');
        const fallbackMsg = document.getElementById('quickCameraFallbackMsg');
        const fallbackLabel = document.getElementById('quickFallbackLabel');

        document.getElementById('quickSelfieModalTitle').textContent = title;
        preview.classList.add('d-none');
        video.classList.remove('d-none');
        captureBtn.classList.remove('d-none');
        retakeBtn.classList.add('d-none');
        confirmBtn.classList.add('d-none');
        fallbackMsg.classList.add('d-none');
        fallbackLabel.classList.add('d-none');

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false })
                .then(s => {
                    quickStream = s;
                    video.srcObject = s;
                })
                .catch(() => {
                    video.classList.add('d-none');
                    captureBtn.classList.add('d-none');
                    fallbackMsg.classList.remove('d-none');
                    fallbackLabel.classList.remove('d-none');
                });
        } else {
            video.classList.add('d-none');
            captureBtn.classList.add('d-none');
            fallbackMsg.classList.remove('d-none');
            fallbackLabel.classList.remove('d-none');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('quickSelfieModal');
        if (!modalEl) return;

        modalEl.addEventListener('hidden.bs.modal', stopQuickCamera);

        const video = document.getElementById('quickSelfieVideo');
        const canvas = document.getElementById('quickSelfieCanvas');
        const preview = document.getElementById('quickSelfiePreview');
        const captureBtn = document.getElementById('quickCaptureBtn');
        const retakeBtn = document.getElementById('quickRetakeBtn');
        const confirmBtn = document.getElementById('quickConfirmSubmitBtn');
        const fallbackInput = document.getElementById('quickSelfieFileFallback');

        function showCaptured(dataUrl) {
            quickSelfieData = dataUrl;
            preview.src = dataUrl;
            preview.classList.remove('d-none');
            video.classList.add('d-none');
            captureBtn.classList.add('d-none');
            retakeBtn.classList.remove('d-none');
            confirmBtn.classList.remove('d-none');
        }

        captureBtn.addEventListener('click', function () {
            if (!video.videoWidth) return;
            const maxW = 640;
            const scale = Math.min(1, maxW / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            const ctx = canvas.getContext('2d');
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            showCaptured(canvas.toDataURL('image/jpeg', 0.78));
        });

        retakeBtn.addEventListener('click', function () {
            quickSelfieData = '';
            preview.classList.add('d-none');
            video.classList.remove('d-none');
            captureBtn.classList.remove('d-none');
            retakeBtn.classList.add('d-none');
            confirmBtn.classList.add('d-none');
        });

        fallbackInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    const maxW = 640;
                    const scale = Math.min(1, maxW / img.width);
                    canvas.width = Math.round(img.width * scale);
                    canvas.height = Math.round(img.height * scale);
                    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                    showCaptured(canvas.toDataURL('image/jpeg', 0.78));
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });

        confirmBtn.addEventListener('click', function () {
            if (!quickSelfieData || !quickTargetFormId || !quickTargetInputId) return;
            const form = document.getElementById(quickTargetFormId);
            const latInput = form?.querySelector('input[name="latitude"]');
            const lngInput = form?.querySelector('input[name="longitude"]');
            if (!latInput?.value || !lngInput?.value) {
                alert('Live GPS location is required to Punch In / Out. Please allow Location access in your browser and try again.');
                return;
            }
            document.getElementById(quickTargetInputId).value = quickSelfieData;
            stopQuickCamera();
            document.getElementById(quickTargetFormId).submit();
        });
    });
</script>
@endpush
