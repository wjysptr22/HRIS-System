<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmployeeUserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('name', 'employee')->first();

        if (! $role) {
            $this->command->warn('Role "employee" not found — run DatabaseSeeder first.');

            return;
        }

        Employee::whereNull('id')
            ->orWhereDoesntHave('user')
            ->get()
            ->each(function (Employee $employee) use ($role) {
                $username = Str::slug($employee->first_name.'.'.$employee->last_name, '.');

                User::create([
                    'role_id' => $role->id,
                    'employee_id' => $employee->id,
                    'username' => $username,
                    'email' => $employee->email,
                    'password' => Hash::make('password'),
                    'status' => 'active',
                ]);
            });
    }
}