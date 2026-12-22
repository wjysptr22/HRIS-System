<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private function employeeUser(): User
    {
        $employee = Employee::create([
            'employee_number' => 'EMP800',
            'first_name' => 'Clock',
            'last_name' => 'Worker',
            'email' => 'clock.worker@example.com',
            'employment_type' => 'permanent',
            'employment_status' => 'active',
        ]);

        return User::create([
            'role_id' => Role::firstOrCreate(['name' => 'employee'])->id,
            'employee_id' => $employee->id,
            'username' => 'clock.worker',
            'email' => 'clock.worker@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    private function admin(): User
    {
        return User::create([
            'role_id' => Role::firstOrCreate(['name' => 'admin'])->id,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
    }

    private function shift(): WorkShift
    {
        return WorkShift::create([
            'name' => 'Morning',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'break_minutes' => 60,
            'late_tolerance_minutes' => 15,
            'is_active' => true,
        ]);
    }

    public function test_employee_can_clock_in_and_out(): void
    {
        $shift = $this->shift();
        $user = $this->employeeUser();

        $this->actingAs($user)
            ->post('/attendance/clock-in', [
                'shift_id' => $shift->id,
                'latitude' => '-6.2',
                'longitude' => '106.8',
                'notes' => 'On site',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'employee_id' => $user->employee_id,
            'shift_id' => $shift->id,
            'approval_status' => 'pending',
        ]);

        $this->assertDatabaseHas('attendance_logs', [
            'employee_id' => $user->employee_id,
            'action' => 'clock_in',
        ]);

        $this->post('/attendance/clock-out', [
            'shift_id' => $shift->id,
            'notes' => 'Done',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'employee_id' => $user->employee_id,
            'shift_id' => $shift->id,
        ]);

        $attendance = Attendance::where('employee_id', $user->employee_id)->first();
        $this->assertNotNull($attendance->clock_out);
        $this->assertSame('clock_out', AttendanceLog::where('action', 'clock_out')->first()->action);
    }

    public function test_leave_requires_notes(): void
    {
        $shift = $this->shift();

        $this->actingAs($this->employeeUser())
            ->from('/attendance')
            ->post('/attendance/leave', ['shift_id' => $shift->id])
            ->assertSessionHasErrors('notes');
    }

    public function test_clock_panel_shows_on_attendance_page(): void
    {
        $this->shift();
        $user = $this->employeeUser();

        $this->actingAs($user)
            ->get('/attendance')
            ->assertOk()
            ->assertSee('Aksi Clock-In / Clock-Out Hari Ini')
            ->assertSee('Morning');
    }

    public function test_admin_can_view_reports_but_employee_cannot(): void
    {
        $this->actingAs($this->admin())
            ->get('/attendance/reports')
            ->assertOk()
            ->assertSee('Attendance Recap');

        $this->actingAs($this->employeeUser())
            ->get('/attendance/reports')
            ->assertForbidden();
    }
}
