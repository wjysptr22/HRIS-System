<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Database\Seeder;

class HrTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $employees = Employee::with('currentSalaryRate')->where('employment_status', 'active')->get();
        if ($employees->isEmpty()) {
            $this->command->warn('No active employees — run EmployeeSeeder first.');

            return;
        }

        $admin = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first()
            ?? User::first();
        $payrollUser = User::whereHas('role', fn ($q) => $q->where('name', 'payroll'))->first()
            ?? $admin;

        $shift = WorkShift::where('name', 'Morning')->first() ?? WorkShift::first();

        // --- Attendance: last 10 working days ---
        $dates = collect();
        $d = now();
        while ($dates->count() < 10) {
            if ($d->isWeekday()) {
                $dates->push($d->copy());
            }
            $d->subDay();
        }

        foreach ($employees as $employee) {
            foreach ($dates as $i => $date) {
                // random-ish: everyone present except a couple of absences
                $absent = in_array($employee->id.$date->day, ['56', '73', '115', '168']);

                if ($absent) {
                    Attendance::create([
                        'employee_id' => $employee->id,
                        'shift_id' => $shift->id,
                        'attendance_date' => $date->format('Y-m-d'),
                        'status' => 'absent',
                        'approval_status' => 'approved',
                        'approved_by' => $admin->id,
                        'approved_at' => $date->copy()->setTime(18, 0),
                    ]);

                    continue;
                }

                $late = $i % 4 === 3;
                $clockIn = $date->copy()->setTime($late ? 8 : 7, $late ? 25 : 55);
                $clockOut = $date->copy()->setTime(17, rand(0, 20));

                $attendance = Attendance::create([
                    'employee_id' => $employee->id,
                    'shift_id' => $shift->id,
                    'attendance_date' => $date->format('Y-m-d'),
                    'clock_in' => $clockIn,
                    'clock_out' => $clockOut,
                    'total_work_minutes' => 480 + rand(0, 40),
                    'overtime_minutes' => rand(0, 60),
                    'status' => $late ? 'late' : 'present',
                    'approval_status' => 'approved',
                    'approved_by' => $admin->id,
                    'approved_at' => $date->copy()->setTime(18, 0),
                ]);

                AttendanceLog::create([
                    'attendance_id' => $attendance->id,
                    'employee_id' => $employee->id,
                    'action' => 'clock_in',
                    'timestamp' => $clockIn,
                ]);

                AttendanceLog::create([
                    'attendance_id' => $attendance->id,
                    'employee_id' => $employee->id,
                    'action' => 'clock_out',
                    'timestamp' => $clockOut,
                ]);
            }
        }

        // --- Payroll: current month + 2 previous months ---
        $periods = collect(range(0, 2))->map(function ($i) {
            $start = now()->subMonths($i)->startOfMonth();

            return PayrollPeriod::create([
                'period_name' => $start->format('F Y'),
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $start->endOfMonth()->format('Y-m-d'),
                'payment_date' => $start->endOfMonth()->format('Y-m-d'),
                'status' => $i === 0 ? 'processing' : 'finalized',
            ]);
        });

        foreach ($periods as $i => $period) {
            foreach ($employees as $employee) {
                $rate = $employee->currentSalaryRate;
                if (! $rate) {
                    continue;
                }

                $basic = (float) $rate->base_salary;
                $overtime = $i === 0 ? 0 : rand(150000, 400000);
                $allowance = 500000;
                $deduction = round($basic * 0.05, 2);
                $gross = $basic + $overtime + $allowance;
                $net = $gross - $deduction;

                $payroll = Payroll::create([
                    'employee_id' => $employee->id,
                    'period_id' => $period->id,
                    'salary_rate_id' => $rate->id,
                    'basic_salary' => $basic,
                    'attendance_days' => rand(18, 21),
                    'absent_days' => rand(0, 2),
                    'overtime_amount' => $overtime,
                    'allowance_amount' => $allowance,
                    'deduction_amount' => $deduction,
                    'gross_salary' => $gross,
                    'net_salary' => $net,
                    'status' => $i === 0 ? 'approved' : 'paid',
                    'processed_by' => $payrollUser->id,
                    'processed_at' => $period->end_date,
                    'paid_at' => $i === 0 ? null : $period->payment_date,
                ]);

                foreach ([
                    ['earning', 'Basic salary', $basic],
                    ['earning', 'Overtime', $overtime],
                    ['earning', 'Transport allowance', $allowance],
                    ['deduction', 'BPJS & tax deduction', $deduction],
                ] as [$type, $name, $amount]) {
                    PayrollItem::create([
                        'payroll_id' => $payroll->id,
                        'item_type' => $type,
                        'item_name' => $name,
                        'amount' => $amount,
                    ]);
                }
            }
        }
    }
}
