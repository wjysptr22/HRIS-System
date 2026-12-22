<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'employee']);
        Role::firstOrCreate(['name' => 'payroll']);
    }

    private function actor(): User
    {
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        return User::create([
            'role_id' => $adminRole->id,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        Department::firstOrCreate(['name' => 'IT']);
        Position::firstOrCreate(['name' => 'Developer']);

        return array_merge([
            'first_name' => 'New',
            'last_name' => 'Staff',
            'email' => 'new.staff@example.com',
            'employment_type' => 'permanent',
            'employment_status' => 'active',
            'hire_date' => now()->toDateString(),
            'account_type' => 'employee',
            'password' => 'secret123',
        ], $overrides);
    }

    public function test_register_creates_employee_login_account(): void
    {
        $this->actingAs($this->actor())
            ->post('/employees', $this->payload())
            ->assertRedirect(route('employees.index'));

        $employee = Employee::where('email', 'new.staff@example.com')->first();
        $this->assertNotNull($employee);

        $user = User::where('email', 'new.staff@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('employee', $user->role->name);
        $this->assertSame($employee->id, $user->employee_id);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_register_creates_admin_login_account(): void
    {
        $this->actingAs($this->actor())
            ->post('/employees', $this->payload(['account_type' => 'admin']))
            ->assertRedirect(route('employees.index'));

        $user = User::where('email', 'new.staff@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('admin', $user->role->name);
    }

    public function test_new_admin_account_can_open_admin_panel_but_not_hr_for_employee_role(): void
    {
        $admin = $this->actor();

        $this->actingAs($admin)
            ->post('/employees', $this->payload(['account_type' => 'admin']));

        $newAdmin = User::where('email', 'new.staff@example.com')->first();
        $this->actingAs($newAdmin)->get('/dashboard')->assertOk();
        $this->actingAs($newAdmin)->get('/employees')->assertOk();

        $this->actingAs($admin)
            ->post('/employees', $this->payload([
                'email' => 'staff.two@example.com',
                'account_type' => 'employee',
            ]));

        $staff = User::where('email', 'staff.two@example.com')->first();
        $this->actingAs($staff)->get('/employees')->assertForbidden();
        $this->actingAs($staff)->get('/my-profile')->assertOk();
    }

    public function test_password_is_required_and_min_length(): void
    {
        $this->actingAs($this->actor())
            ->post('/employees', $this->payload(['password' => 'short']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_account_type_must_be_employee_or_admin(): void
    {
        $this->actingAs($this->actor())
            ->post('/employees', $this->payload(['account_type' => 'payroll']))
            ->assertSessionHasErrors('account_type');
    }

    public function test_duplicate_email_across_users_is_rejected(): void
    {
        $this->actingAs($this->actor())
            ->post('/employees', $this->payload(['email' => 'admin@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('employees', ['email' => 'admin@example.com']);
    }
}