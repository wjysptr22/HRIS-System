<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\SalaryRate;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $departments = Department::pluck('id', 'name');
        $positions = Position::pluck('id', 'name');

        $data = [
            ['Budi', 'Santoso', 'male', 'Information Technology', 'Software Developer', 'permanent', '2023-02-01', 8500000],
            ['Siti', 'Rahayu', 'female', 'Human Resources', 'HR Manager', 'permanent', '2021-06-15', 12000000],
            ['Agus', 'Wijaya', 'male', 'Finance', 'Finance Staff', 'permanent', '2022-03-10', 7000000],
            ['Dewi', 'Lestari', 'female', 'Marketing', 'Marketing Staff', 'contract', '2024-09-01', 6000000],
            ['Rudi', 'Hartono', 'male', 'Information Technology', 'Software Developer', 'permanent', '2023-11-20', 9000000],
            ['Maya', 'Kusuma', 'female', 'Operations', 'Finance Staff', 'contract', '2025-01-06', 5500000],
            ['Fajar', 'Nugroho', 'male', 'Information Technology', 'Software Developer', 'permanent', '2020-08-17', 10500000],
            ['Indah', 'Permata', 'female', 'Finance', 'Payroll Officer', 'permanent', '2022-12-05', 7800000],
            ['Andi', 'Setiawan', 'male', 'Operations', 'Finance Staff', 'permanent', '2021-04-12', 6500000],
            ['Rina', 'Melati', 'female', 'Human Resources', 'HR Manager', 'permanent', '2019-10-01', 13500000],
            ['Joko', 'Prabowo', 'male', 'Marketing', 'Marketing Staff', 'intern', '2025-07-01', 3000000],
            ['Lina', 'Marlina', 'female', 'Finance', 'Finance Staff', 'permanent', '2023-05-22', 7200000],
            ['Hendra', 'Gunawan', 'male', 'Information Technology', 'Software Developer', 'contract', '2024-02-14', 9500000],
            ['Putri', 'Ayu', 'female', 'Operations', 'Payroll Officer', 'permanent', '2022-08-30', 7400000],
            ['Bayu', 'Saputra', 'male', 'Marketing', 'Marketing Staff', 'permanent', '2021-11-11', 6800000],
            ['Citra', 'Dewi', 'female', 'Human Resources', 'HR Manager', 'contract', '2024-06-03', 11000000],
            ['Eko', 'Prasetyo', 'male', 'Finance', 'Payroll Officer', 'permanent', '2020-01-20', 8200000],
            ['Nadia', 'Safira', 'female', 'Information Technology', 'Software Developer', 'intern', '2025-08-15', 3200000],
            ['Wahyu', 'Hidayat', 'male', 'Operations', 'Finance Staff', 'permanent', '2023-03-08', 6300000],
            ['Sari', 'Indah', 'female', 'Marketing', 'Marketing Staff', 'contract', '2024-10-01', 5900000],
        ];

        $statuses = ['active', 'active', 'active', 'active', 'inactive', 'active', 'active', 'active', 'resigned', 'active',
            'active', 'active', 'active', 'active', 'terminated', 'active', 'active', 'active', 'active', 'active'];

        foreach ($data as $i => [$first, $last, $gender, $dept, $pos, $type, $hire, $salary]) {
            $employee = Employee::create([
                'employee_number' => sprintf('EMP%03d', $i + 1),
                'first_name' => $first,
                'last_name' => $last,
                'email' => strtolower("$first.$last").'@example.com',
                'phone' => '08'.str_pad((string) ($i + 12), 2, '0', STR_PAD_LEFT).'-'.rand(1000, 9999).'-'.rand(1000, 9999),
                'gender' => $gender,
                'date_of_birth' => now()->subYears(24 + ($i % 15))->subDays($i * 13)->format('Y-m-d'),
                'address' => 'Jl. Merdeka No. '.($i + 1).', Jakarta',
                'department_id' => $departments[$dept] ?? null,
                'position_id' => $positions[$pos] ?? null,
                'employment_type' => $type,
                'hire_date' => $hire,
                'employment_status' => $statuses[$i],
            ]);

            SalaryRate::create([
                'employee_id' => $employee->id,
                'salary_type' => 'monthly',
                'base_salary' => $salary,
                'overtime_rate' => 50000,
                'effective_from' => $hire,
            ]);
        }
    }
}
