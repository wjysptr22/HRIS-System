<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->employee_id && $request->user()->role?->name === 'employee') {
            return redirect()->route('profile.show');
        }
        $today = now()->toDateString();

        $monthlySalary = (float) Payroll::query()
            ->whereHas('period', fn ($q) => $q
                ->whereYear('start_date', now()->year)
                ->whereMonth('start_date', now()->month))
            ->whereIn('payrolls.status', ['approved', 'paid'])
            ->sum('net_salary');

        $yearlySalary = (float) Payroll::query()
            ->whereHas('period', fn ($q) => $q->whereYear('start_date', now()->year))
            ->whereIn('payrolls.status', ['approved', 'paid'])
            ->sum('net_salary');

        $presentToday = Attendance::query()
            ->whereDate('attendance_date', $today)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->distinct()
            ->count('employee_id');

        $absentToday = Employee::query()
            ->where('employment_status', 'active')
            ->whereDoesntHave('attendances', fn ($q) => $q
                ->whereDate('attendance_date', $today)
                ->whereIn('status', ['present', 'late', 'half_day']))
            ->count();

        $attendanceChart = Attendance::query()
            ->where('attendance_date', '>=', now()->subDays(6)->toDateString())
            ->selectRaw('DATE(attendance_date) as day, COUNT(DISTINCT employee_id) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $salaryChart = Payroll::query()
            ->with('period')
            ->whereIn('payrolls.status', ['approved', 'paid'])
            ->whereHas('period', fn ($q) => $q->whereYear('start_date', now()->year))
            ->get()
            ->filter(fn ($p) => $p->period)
            ->groupBy(fn ($p) => $p->period->start_date->format('Y-m'))
            ->map(fn ($group) => (float) $group->sum('net_salary'))
            ->sortKeys();

        return view('dashboard', [
            'monthlySalary' => $monthlySalary,
            'yearlySalary' => $yearlySalary,
            'presentToday' => $presentToday,
            'absentToday' => $absentToday,
            'totalEmployees' => Employee::where('employment_status', 'active')->count(),
            'totalDepartments' => Department::count(),
            'attendanceChart' => $attendanceChart,
            'salaryChart' => $salaryChart,
        ]);
    }
}
