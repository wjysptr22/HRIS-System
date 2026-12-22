<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountModuleTest extends TestCase
{
    use RefreshDatabase;

    private function employeeUser(): User
    {
        $employee = Employee::create([
            'employee_number' => 'EMP700',
            'first_name' => 'Acc',
            'last_name' => 'Owner',
            'email' => 'acc.owner@example.com',
            'employment_type' => 'permanent',
            'employment_status' => 'active',
        ]);

        return User::create([
            'role_id' => Role::firstOrCreate(['name' => 'employee'])->id,
            'employee_id' => $employee->id,
            'username' => 'acc.owner',
            'email' => 'acc.owner@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    public function test_login_and_logout_are_logged(): void
    {
        $this->employeeUser();

        $this->post('/login', ['email' => 'acc.owner@example.com', 'password' => 'secret123'])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['activity' => 'Login']);

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_logs', ['activity' => 'Logout']);
    }

    public function test_account_edit_updates_username_and_email(): void
    {
        $user = $this->employeeUser();

        $this->actingAs($user)
            ->put('/account/edit', [
                'username' => 'renamed.owner',
                'email' => 'renamed@example.com',
            ])
            ->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame('renamed.owner', $user->username);
        $this->assertSame('renamed@example.com', $user->email);
        $this->assertDatabaseHas('activity_logs', ['activity' => 'Update Profil']);
    }

    public function test_change_password_requires_correct_current_password(): void
    {
        $user = $this->employeeUser();

        $this->actingAs($user)
            ->from('/account/edit')
            ->post('/account/change-password', [
                'current_password' => 'wrong-password',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->post('/account/change-password', [
            'current_password' => 'secret123',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['activity' => 'Ubah Password']);
    }

    public function test_account_pages_render(): void
    {
        $user = $this->employeeUser();

        $this->actingAs($user)->get('/account/edit')->assertOk()->assertSee('Account Details')->assertSee('Change Password');
        $this->get('/account/sessions')->assertOk()->assertSee('Login Sessions');
    }

    public function test_cannot_end_current_session(): void
    {
        $user = $this->employeeUser();

        $this->actingAs($user)
            ->delete('/account/sessions/'.session()->getId())
            ->assertSessionHasErrors('session');
    }

    public function test_admin_can_view_all_activity_logs(): void
    {
        $employee = $this->employeeUser();

        ActivityLog::create([
            'user_id' => $employee->id,
            'activity' => 'Login',
            'description' => 'Pengguna berhasil login ke sistem.',
            'ip_address' => '10.0.0.1',
        ]);

        $admin = User::create([
            'role_id' => Role::firstOrCreate(['name' => 'admin'])->id,
            'username' => 'logadmin',
            'email' => 'logadmin@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get('/admin/activity-logs')
            ->assertOk()
            ->assertSee('All Activity Logs')
            ->assertSee('acc.owner');

        $this->actingAs($employee)
            ->get('/admin/activity-logs')
            ->assertForbidden();
    }
}
