<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'admin', 'description' => 'Full system access'],
            ['name' => 'payroll', 'description' => 'HR and payroll access'],
            ['name' => 'employee', 'description' => 'Personal employee access'],
        ])->mapWithKeys(fn ($r) => [$r['name'] => Role::create($r)]);

        collect([
            ['name' => 'Finance', 'description' => 'Financial operations'],
            ['name' => 'Human Resources', 'description' => 'People operations'],
            ['name' => 'Information Technology', 'description' => 'Software and infrastructure'],
            ['name' => 'Marketing', 'description' => 'Brand and marketing'],
            ['name' => 'Operations', 'description' => 'Daily operations'],
        ])->each(fn ($d) => Department::create($d));

        collect([
            ['name' => 'HR Manager', 'description' => 'Leads HR function'],
            ['name' => 'Payroll Officer', 'description' => 'Runs payroll'],
            ['name' => 'Software Developer', 'description' => 'Builds software'],
            ['name' => 'Finance Staff', 'description' => 'Finance operations'],
            ['name' => 'Marketing Staff', 'description' => 'Marketing activities'],
        ])->each(fn ($p) => Position::create($p));

        collect([
            ['name' => 'Morning', 'start_time' => '08:00:00', 'end_time' => '17:00:00', 'break_minutes' => 60, 'late_tolerance_minutes' => 15],
            ['name' => 'Afternoon', 'start_time' => '13:00:00', 'end_time' => '21:00:00', 'break_minutes' => 60, 'late_tolerance_minutes' => 15],
            ['name' => 'Night', 'start_time' => '21:00:00', 'end_time' => '05:00:00', 'break_minutes' => 60, 'late_tolerance_minutes' => 15],
        ])->each(fn ($s) => WorkShift::create($s));

        User::create([
            'role_id' => $roles['admin']->id,
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        User::create([
            'role_id' => $roles['payroll']->id,
            'username' => 'payroll',
            'email' => 'payroll@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->call(EmployeeSeeder::class);
        $this->call(EmployeeUserSeeder::class);
        $this->call(HrTransactionSeeder::class);
    }
}
