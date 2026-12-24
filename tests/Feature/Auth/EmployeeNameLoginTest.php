<?php

namespace Tests\Feature\Auth;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeNameLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);
        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        Role::firstOrCreate(['slug' => 'employee'], ['name' => 'Employee']);
    }

    private function makeBranch(string $name, string $code): Branch
    {
        return Branch::create([
            'code' => $code,
            'name' => $name,
            'location' => $name,
            'status' => 'active',
        ]);
    }

    private function makeEmployee(Branch $branch, string $name, string $code, string $phone): Employee
    {
        return Employee::create([
            'employee_code' => $code,
            'branch_id' => $branch->id,
            'name' => $name,
            'phone' => $phone,
            'designation' => 'Field Staff',
            'department' => 'Operations',
            'employee_type' => 'Full-Time',
            'status' => 'active',
        ]);
    }

    private function makeBranchAdmin(Branch $branch, string $phone): User
    {
        $admin = User::factory()->create([
            'phone' => $phone,
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
        $admin->assignRole('admin');
        $perm = \App\Models\Permission::firstOrCreate(['slug' => 'employees.view'], ['name' => 'View Employees', 'module' => 'employees']);
        $role = Role::where('slug', 'admin')->first();
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        return $admin;
    }

    public function test_employee_cannot_login_with_employee_code(): void
    {
        $branch = $this->makeBranch('Chennai', 'BR-0001');
        $this->makeEmployee($branch, 'Karthik Raja', 'EMP-0001', '9876543211');

        $response = $this->post('/employee-login', [
            'employee_code' => 'EMP-0001',
        ]);

        $response->assertSessionHasErrors('employee_name');
        $this->assertGuest();
    }

    public function test_first_time_employee_sets_password_and_logs_in(): void
    {
        $branch = $this->makeBranch('Chennai', 'BR-0001');
        $employee = $this->makeEmployee($branch, 'Karthik Raja', 'EMP-0001', '9876543211');

        // Step 1: Enter employee name (case-insensitive)
        $res1 = $this->post('/employee-login', [
            'employee_name' => 'karthik raja',
        ]);
        $res1->assertRedirect(route('login'));
        $this->assertSame('setup', session('employee_login_step'));
        $this->assertSame($employee->id, session('pending_employee_id'));

        // Step 2: Create first-time password
        $res2 = $this->post('/employee-login/set-password', [
            'password' => 'MyPass@123',
            'password_confirmation' => 'MyPass@123',
        ]);

        $res2->assertRedirect(route('portal.punch'));
        $this->assertAuthenticated();

        $employee->refresh();
        $this->assertTrue($employee->hasPortalPassword());
        $this->assertSame('MyPass@123', $employee->portal_password_plain);
        $this->assertNotSame('MyPass@123', $employee->portal_password_encrypted);
    }

    public function test_returning_employee_must_enter_valid_password(): void
    {
        $branch = $this->makeBranch('Chennai', 'BR-0001');
        $employee = $this->makeEmployee($branch, 'Priya Devi', 'EMP-0002', '9876543212');
        $employee->setPortalPassword('Secret99');

        // Step 1: Name resolves to password step
        $this->post('/employee-login', ['employee_name' => 'Priya Devi'])
            ->assertRedirect(route('login'));
        $this->assertSame('password', session('employee_login_step'));

        // Wrong password rejected
        $this->post('/employee-login', ['step' => 'password', 'password' => 'wrong'])
            ->assertSessionHasErrors('employee_password');
        $this->assertGuest();

        // Correct password logs in
        $this->post('/employee-login', ['step' => 'password', 'password' => 'Secret99'])
            ->assertRedirect(route('portal.punch'));
        $this->assertAuthenticatedAs($employee->fresh()->user);
    }

    public function test_duplicate_name_prompts_branch_dropdown(): void
    {
        $chennai = $this->makeBranch('Chennai', 'BR-0001');
        $madurai = $this->makeBranch('Madurai', 'BR-0002');
        $this->makeEmployee($chennai, 'Arun Kumar', 'EMP-0003', '9876543213');
        $empMadurai = $this->makeEmployee($madurai, 'Arun Kumar', 'EMP-0004', '9876543214');

        // Duplicate name without branch -> branch step
        $this->post('/employee-login', ['employee_name' => 'Arun Kumar'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('branch_id');
        $this->assertSame('branch', session('employee_login_step'));

        // Supplying branch selects the right employee
        $this->post('/employee-login', [
            'employee_name' => 'Arun Kumar',
            'branch_id' => $madurai->id,
        ])->assertRedirect(route('login'));

        $this->assertSame($empMadurai->id, session('pending_employee_id'));
        $this->assertSame('setup', session('employee_login_step'));
    }

    public function test_respective_branch_admin_sees_password_and_can_reset(): void
    {
        $chennai = $this->makeBranch('Chennai', 'BR-0001');
        $madurai = $this->makeBranch('Madurai', 'BR-0002');

        $empChennai = $this->makeEmployee($chennai, 'Siva', 'EMP-0005', '9876543215');
        $empChennai->setPortalPassword('BranchPass1');

        $chennaiAdmin = $this->makeBranchAdmin($chennai, '9876500001');
        $maduraiAdmin = $this->makeBranchAdmin($madurai, '9876500002');

        // Own branch admin sees password in index & show
        $this->actingAs($chennaiAdmin)
            ->get(route('employees.index'))
            ->assertStatus(200)
            ->assertSee('BranchPass1');

        $this->actingAs($chennaiAdmin)
            ->get(route('employees.show', $empChennai))
            ->assertStatus(200)
            ->assertSee('BranchPass1');

        // Other branch admin cannot see employee or password
        $this->actingAs($maduraiAdmin)
            ->get(route('employees.index'))
            ->assertStatus(200)
            ->assertDontSee('BranchPass1');

        $this->actingAs($maduraiAdmin)
            ->get(route('employees.show', $empChennai))
            ->assertStatus(403);

        // Other branch admin cannot reset password
        $this->actingAs($maduraiAdmin)
            ->post(route('employees.reset-password', $empChennai))
            ->assertStatus(403);

        // Own branch admin can reset password
        $this->actingAs($chennaiAdmin)
            ->post(route('employees.reset-password', $empChennai))
            ->assertRedirect();

        $this->assertFalse($empChennai->fresh()->hasPortalPassword());
    }

    public function test_mobile_api_supports_name_branch_and_first_time_password(): void
    {
        $chennai = $this->makeBranch('Chennai', 'BR-0001');
        $madurai = $this->makeBranch('Madurai', 'BR-0002');
        $emp1 = $this->makeEmployee($chennai, 'Deepak', 'EMP-0006', '9876543216');
        $this->makeEmployee($madurai, 'Deepak', 'EMP-0007', '9876543217');

        // Duplicate name returns 409 with branches list
        $this->postJson('/api/v1/auth/employee-login', ['name' => 'Deepak'])
            ->assertStatus(409)
            ->assertJsonPath('data.requires_branch_selection', true);

        // With branch_id and no password yet -> asks for setup
        $this->postJson('/api/v1/auth/employee-login', [
            'name' => 'Deepak',
            'branch_id' => $chennai->id,
        ])->assertStatus(200)
            ->assertJsonPath('data.requires_password_setup', true);

        // First-time password setup issues token
        $this->postJson('/api/v1/auth/employee-login', [
            'name' => 'Deepak',
            'branch_id' => $chennai->id,
            'password' => 'ApiPass1',
            'password_confirmation' => 'ApiPass1',
        ])->assertStatus(200)
            ->assertJsonStructure(['data' => ['token', 'user', 'employee']]);

        $this->assertSame('ApiPass1', $emp1->fresh()->portal_password_plain);

        // Returning login with wrong password returns 401
        $this->postJson('/api/v1/auth/employee-login', [
            'name' => 'Deepak',
            'branch_id' => $chennai->id,
            'password' => 'wrong',
        ])->assertStatus(401);
    }
}
