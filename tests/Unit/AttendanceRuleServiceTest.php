<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Services\AttendanceRuleService;
use Tests\TestCase;

class AttendanceRuleServiceTest extends TestCase
{
    public function test_eight_hours_morning_to_evening_is_present_without_permission(): void
    {
        $attendance = new Attendance([
            'employee_id' => 1,
            'date' => '2026-12-26',
            'check_in' => '09:26:00',
        ]);

        $eval = AttendanceRuleService::evaluateCheckOut($attendance, '17:33:00');

        $this->assertSame('Present', $eval['status']);
        $this->assertFalse($eval['has_permission']);
        $this->assertNull($eval['permission_reason']);
        $this->assertEquals(8.12, $eval['worked_hours']);
    }

    public function test_full_day_with_auto_checkout_is_present(): void
    {
        $attendance = new Attendance([
            'employee_id' => 1,
            'date' => '2026-12-26',
            'check_in' => '09:58:00',
        ]);

        $eval = AttendanceRuleService::evaluateCheckOut($attendance, '20:30:00');

        $this->assertSame('Present', $eval['status']);
        $this->assertFalse($eval['has_permission']);
        $this->assertNull($eval['permission_reason']);
    }

    public function test_morning_session_945_to_1400_is_half_day(): void
    {
        $attendance = new Attendance([
            'employee_id' => 1,
            'date' => '2026-12-26',
            'check_in' => '09:45:00',
        ]);

        $eval = AttendanceRuleService::evaluateCheckOut($attendance, '14:00:00');

        $this->assertSame('Half-Day', $eval['status']);
        $this->assertFalse($eval['has_permission']);
        $this->assertNull($eval['permission_reason']);
    }

    public function test_morning_logout_before_2pm_is_half_day(): void
    {
        $attendance = new Attendance([
            'employee_id' => 1,
            'date' => '2026-12-26',
            'check_in' => '09:30:00',
        ]);

        $eval = AttendanceRuleService::evaluateCheckOut($attendance, '13:55:00');

        $this->assertSame('Half-Day', $eval['status']);
        $this->assertFalse($eval['has_permission']);
    }

    public function test_afternoon_login_1330_to_1415_is_half_day(): void
    {
        foreach (['13:30:00', '13:45:00', '14:15:00'] as $login) {
            $attendance = new Attendance([
                'employee_id' => 1,
                'date' => '2026-12-26',
                'check_in' => $login,
            ]);

            $eval = AttendanceRuleService::evaluateCheckOut($attendance, '18:30:00');

            $this->assertSame('Half-Day', $eval['status'], "Failed for login {$login}");
            $this->assertFalse($eval['has_permission']);
            $this->assertNull($eval['permission_reason']);
        }
    }

    public function test_remaining_sessions_are_present(): void
    {
        $attendance = new Attendance([
            'employee_id' => 1,
            'date' => '2026-12-26',
            'check_in' => '10:30:00',
        ]);

        $eval = AttendanceRuleService::evaluateCheckOut($attendance, '18:30:00');

        $this->assertSame('Present', $eval['status']);
        $this->assertFalse($eval['has_permission']);
    }
}
