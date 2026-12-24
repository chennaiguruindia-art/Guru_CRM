<?php

namespace Tests\Feature;

use App\Http\Controllers\HrmPayslipController;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeMonthlyAttendance;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HolidayAndLeaveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('leaves');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('employee_monthly_attendances');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('username')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('avatar')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('status')->default('active');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('branch_id')->nullable();
            $table->string('employee_code')->nullable();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('department')->nullable();
            $table->string('designation')->nullable();
            $table->date('joining_date')->nullable();
            $table->decimal('salary', 10, 2)->default(31000);
            $table->decimal('basic_salary', 10, 2)->default(31000);
            $table->decimal('da', 10, 2)->default(0);
            $table->decimal('bonus', 10, 2)->default(0);
            $table->decimal('leave_encashment', 10, 2)->default(0);
            $table->decimal('other_allowance', 10, 2)->default(0);
            $table->decimal('custom_pf_deduction', 10, 2)->nullable();
            $table->decimal('custom_esi_deduction', 10, 2)->nullable();
            $table->decimal('custom_pt_deduction', 10, 2)->nullable();
            $table->string('status')->default('active');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status')->default('Present');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->decimal('worked_hours', 5, 2)->nullable();
            $table->boolean('has_permission')->default(false);
            $table->boolean('is_auto_checkout')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_monthly_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->unsignedBigInteger('employee_id');
            $table->string('employee_code')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('branch')->nullable();
            $table->string('month', 7);
            $table->float('total_present')->default(0);
            $table->float('total_absent')->default(0);
            $table->integer('no_of_permission')->default(0);
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('salary_month', 7);
            $table->string('month_name')->nullable();
            $table->decimal('basic_salary', 10, 2)->default(0);
            $table->decimal('da', 10, 2)->default(0);
            $table->decimal('bonus', 10, 2)->default(0);
            $table->decimal('leave_encashment', 10, 2)->default(0);
            $table->decimal('other_allowance', 10, 2)->default(0);
            $table->decimal('gross_salary', 10, 2)->default(0);
            $table->decimal('pf_deduction', 10, 2)->default(0);
            $table->decimal('esi_deduction', 10, 2)->default(0);
            $table->decimal('professional_tax', 10, 2)->default(0);
            $table->decimal('lop_days', 5, 2)->default(0);
            $table->decimal('lop_deduction', 10, 2)->default(0);
            $table->decimal('other_deductions', 10, 2)->default(0);
            $table->decimal('total_deductions', 10, 2)->default(0);
            $table->decimal('net_salary', 10, 2)->default(0);
            $table->integer('total_working_days')->default(30);
            $table->decimal('paid_days', 5, 2)->default(0);
            $table->string('payment_status')->default('Draft');
            $table->date('payment_date')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_manual')->default(false);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->string('module')->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        (require database_path('migrations/2026_12_24_130000_create_holidays_table.php'))->up();
        (require database_path('migrations/2026_12_24_130500_create_leaves_table.php'))->up();
    }

    public function test_only_super_admin_can_access_holiday_and_leave_management(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $superAdminRole = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach($adminRole->id);

        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach($superAdminRole->id);

        $this->actingAs($admin)->get('/hrm/holidays')->assertForbidden();
        $this->actingAs($admin)->get('/hrm/leaves')->assertForbidden();

        $this->actingAs($superAdmin)->get('/hrm/holidays')->assertOk();
        $this->actingAs($superAdmin)->get('/hrm/leaves')->assertOk();
    }

    public function test_paid_holiday_auto_marks_attendance_and_has_no_salary_deduction(): void
    {
        $superAdminRole = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach($superAdminRole->id);

        $branch = Branch::create(['name' => 'Bangalore', 'code' => 'BLR', 'status' => 'active']);
        $employee = Employee::create([
            'branch_id' => $branch->id,
            'employee_code' => 'BLR-001',
            'name' => 'Ravi Kumar',
            'joining_date' => '2026-01-01',
            'salary' => 31000,
            'basic_salary' => 31000,
            'status' => 'active',
        ]);

        // Calculate baseline December 2026 payslip BEFORE holiday (4 Sundays in Dec 2026)
        $controller = new HrmPayslipController();
        $method = new \ReflectionMethod($controller, 'calculateProposedPayslip');
        $method->setAccessible(true);

        $payslipBefore = $method->invoke($controller, $employee, '2026-12');
        $this->assertEquals(4.0, $payslipBefore->paid_days);

        // Add Christmas 2026 (Friday) as Paid Holiday
        $response = $this->actingAs($superAdmin)->post('/hrm/holidays', [
            'title' => 'Christmas',
            'date' => '2026-12-25',
            'branch_id' => $branch->id,
            'type' => 'public',
            'is_paid' => '1',
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('holidays', [
            'title' => 'Christmas',
            'branch_id' => $branch->id,
            'is_paid' => 1,
        ]);

        $this->assertTrue(
            \App\Models\Attendance::where('employee_id', $employee->id)
                ->whereDate('date', '2026-12-25')
                ->where('status', 'Holiday')
                ->exists()
        );

        // Monthly Attendance & Payslip must both count Christmas as +1 paid day (no salary deduction)
        EmployeeMonthlyAttendance::syncForMonth('2026-12', $branch->id);
        $monthly = EmployeeMonthlyAttendance::where('employee_id', $employee->id)->where('month', '2026-12')->first();
        $this->assertEquals(5.0, $monthly->total_present);

        $payslipAfter = $method->invoke($controller, $employee, '2026-12');
        $this->assertEquals(5.0, $payslipAfter->paid_days);
        $this->assertEquals($payslipBefore->lop_days - 1.0, $payslipAfter->lop_days);
    }

    public function test_approved_paid_and_unpaid_leaves_mark_attendance_correctly(): void
    {
        $superAdminRole = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach($superAdminRole->id);

        $branch = Branch::create(['name' => 'Chennai', 'code' => 'CHN', 'status' => 'active']);
        $employee = Employee::create([
            'branch_id' => $branch->id,
            'employee_code' => 'CHN-001',
            'name' => 'Karthik',
            'joining_date' => '2026-01-01',
            'salary' => 31000,
            'basic_salary' => 31000,
            'status' => 'active',
        ]);

        // Paid leave on Monday 2026-12-21
        $this->actingAs($superAdmin)->post('/hrm/leaves', [
            'employee_id' => $employee->id,
            'leave_type' => 'paid',
            'from_date' => '2026-12-21',
            'to_date' => '2026-12-21',
            'reason' => 'Personal',
            'auto_approve' => '1',
        ])->assertRedirect();

        $this->assertTrue(
            \App\Models\Attendance::where('employee_id', $employee->id)
                ->whereDate('date', '2026-12-21')
                ->where('status', 'Leave')
                ->exists()
        );

        // Unpaid leave on Tuesday 2026-12-22
        $this->actingAs($superAdmin)->post('/hrm/leaves', [
            'employee_id' => $employee->id,
            'leave_type' => 'unpaid',
            'from_date' => '2026-12-22',
            'to_date' => '2026-12-22',
            'reason' => 'Extra leave',
            'auto_approve' => '1',
        ])->assertRedirect();

        $this->assertTrue(
            \App\Models\Attendance::where('employee_id', $employee->id)
                ->whereDate('date', '2026-12-22')
                ->where('status', 'Absent')
                ->exists()
        );
    }

    public function test_api_holiday_and_leave_endpoints_work_with_super_admin_and_portal_roles(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $superAdminRole = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $empRole = Role::create(['name' => 'Employee', 'slug' => 'employee']);

        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach($adminRole->id);

        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->roles()->attach($superAdminRole->id);

        $branch = Branch::create(['name' => 'Madurai', 'code' => 'MDU', 'status' => 'active']);
        $empUser = User::factory()->create(['status' => 'active', 'branch_id' => $branch->id]);
        $empUser->roles()->attach($empRole->id);

        $employee = Employee::create([
            'user_id' => $empUser->id,
            'branch_id' => $branch->id,
            'employee_code' => 'MDU-001',
            'name' => 'Surya',
            'status' => 'active',
        ]);

        // Regular admin blocked from Super Admin HRM APIs
        \Laravel\Sanctum\Sanctum::actingAs($admin);
        $this->getJson('/api/v1/hrm/holidays')->assertForbidden();
        $this->getJson('/api/v1/hrm/leaves')->assertForbidden();

        // Super Admin creates a Paid Holiday via API
        \Laravel\Sanctum\Sanctum::actingAs($superAdmin);
        $this->postJson('/api/v1/hrm/holidays', [
            'title' => 'Pongal',
            'date' => '2026-01-15',
            'branch_id' => $branch->id,
            'type' => 'public',
            'is_paid' => true,
        ])->assertCreated()->assertJsonPath('success', true);

        // Employee views holidays & applies for leave via Portal API
        \Laravel\Sanctum\Sanctum::actingAs($empUser);
        $this->getJson('/api/v1/portal/holidays?year=2026')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $leaveRes = $this->postJson('/api/v1/portal/leaves', [
            'leave_type' => 'casual',
            'from_date' => '2026-12-23',
            'to_date' => '2026-12-23',
            'reason' => 'Family function',
        ])->assertCreated()->assertJsonPath('data.status', 'pending');

        $leaveId = $leaveRes->json('data.id');

        // Super Admin approves leave via API -> attendance auto-marked as Leave
        \Laravel\Sanctum\Sanctum::actingAs($superAdmin);
        $this->postJson("/api/v1/hrm/leaves/{$leaveId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertTrue(
            \App\Models\Attendance::where('employee_id', $employee->id)
                ->whereDate('date', '2026-12-23')
                ->where('status', 'Leave')
                ->exists()
        );
    }
}
