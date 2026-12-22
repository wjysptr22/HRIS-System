<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Position;
use App\Models\Role;
use App\Models\SalaryRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name]);
    }

    private function employee(): Employee
    {
        $department = Department::firstOrCreate(['name' => 'IT']);
        $position = Position::firstOrCreate(['name' => 'Developer']);

        return Employee::create([
            'employee_number' => 'EMP900',
            'first_name' => 'Staff',
            'last_name' => 'Member',
            'email' => 'staff@example.com',
            'phone' => '081200000000',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'employment_type' => 'permanent',
            'hire_date' => now()->subYear()->toDateString(),
            'employment_status' => 'active',
        ]);
    }

    private function employeeUser(Employee $employee): User
    {
        return User::create([
            'role_id' => $this->role('employee')->id,
            'employee_id' => $employee->id,
            'username' => 'staff.member',
            'email' => 'staff@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    private function adminUser(): User
    {
        return User::create([
            'role_id' => $this->role('admin')->id,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/my-profile')->assertRedirect('/login');
        $this->get('/employees')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="email"', false);
    }

    public function test_employee_can_login_and_see_own_profile_and_salary(): void
    {
        $employee = $this->employee();
        $this->employeeUser($employee);

        SalaryRate::create([
            'employee_id' => $employee->id,
            'salary_type' => 'monthly',
            'base_salary' => 9000000,
            'overtime_rate' => 50000,
            'effective_from' => now()->subYear()->toDateString(),
        ]);

        $period = PayrollPeriod::create([
            'period_name' => 'Test Period',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
            'status' => 'finalized',
        ]);

        Payroll::create([
            'employee_id' => $employee->id,
            'period_id' => $period->id,
            'basic_salary' => 9000000,
            'allowance_amount' => 500000,
            'deduction_amount' => 250000,
            'gross_salary' => 9500000,
            'net_salary' => 9250000,
            'status' => 'paid',
        ]);

        $response = $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('profile.show'));
        $this->assertAuthenticated();

        $this->get('/my-profile')
            ->assertOk()
            ->assertSee('Staff Member')
            ->assertSee('9.000.000', false)
            ->assertSee('9.250.000', false)
            ->assertSee('My Profile')
            ->assertDontSee('href="'.url('employees').'"', false)
            ->assertDontSee('href="'.url('payroll').'"', false);
    }

    public function test_employee_cannot_access_hr_modules(): void
    {
        $employee = $this->employee();
        $this->employeeUser($employee);

        $this->actingAs(User::where('username', 'staff.member')->first())
            ->get('/employees')->assertForbidden();

        $this->get('/dashboard')->assertRedirect(route('profile.show'));
        $this->get('/attendance')->assertOk();
        $this->get('/attendance/reports')->assertForbidden();
        $this->get('/departments')->assertForbidden();
    }

    public function test_admin_can_access_hr_modules(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/employees')->assertOk();
        $this->actingAs($admin)->get('/payroll')->assertOk();
        $this->actingAs($admin)->get('/departments')->assertOk();
        $this->actingAs($admin)->get('/attendance')->assertOk();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $employee = $this->employee();
        $user = $this->employeeUser($employee);
        $user->update(['status' => 'suspended']);

        $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_menu_shows_hr_options_but_not_staff_profile(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('href="'.url('employees').'"', false)
            ->assertSee('href="'.url('payroll').'"', false)
            ->assertSee('href="'.url('departments').'"', false)
            ->assertSee('href="'.url('attendance').'"', false)
            ->assertDontSee('My Profile');
    }

    public function test_admin_profile_shows_account_without_employee_record(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get('/my-profile')
            ->assertOk()
            ->assertSee('admin@example.com')
            ->assertSee('No employee record is linked to this account.')
            ->assertDontSee('Salary History');
    }

    public function test_staff_profile_has_logout_option(): void
    {
        $employee = $this->employee();
        $this->employeeUser($employee);

        $response = $this->actingAs(User::where('username', 'staff.member')->first())
            ->get('/my-profile')
            ->assertOk();

        $response->assertSee('Log out');
        $response->assertSee('action="'.route('logout').'"', false);
        $response->assertSee('Staff Member');
        $response->assertSee('action="'.route('logout').'"', false);
    }

    public function test_logout(): void
    {
        $employee = $this->employee();
        $this->employeeUser($employee);

        $this->actingAs(User::where('username', 'staff.member')->first())
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
