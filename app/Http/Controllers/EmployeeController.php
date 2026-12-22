<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        return view('employees.index', [
            'employees' => Employee::with(['department', 'position'])
                ->orderBy('first_name')
                ->get(),
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('employees.form', [
            'employee' => new Employee(['employment_type' => 'permanent', 'employment_status' => 'active', 'hire_date' => now()]),
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
            'action' => route('employees.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $salary = $request->validate([
            'salary_type' => ['nullable', Rule::in(['monthly', 'daily', 'hourly'])],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $account = $request->validate([
            'account_type' => ['required', Rule::in(['employee', 'admin'])],
            'password' => ['required', 'string', 'min:8'],
            'email' => [Rule::unique('users', 'email')],
        ]);

        $data['employee_number'] ??= $this->nextEmployeeNumber();

        [$employee, $user] = DB::transaction(function () use ($data, $salary, $account) {
            $employee = Employee::create($data);

            if (($salary['base_salary'] ?? null) !== null) {
                $employee->salaryRates()->create([
                    'salary_type' => $salary['salary_type'] ?? 'monthly',
                    'base_salary' => $salary['base_salary'],
                    'overtime_rate' => $salary['overtime_rate'] ?? 0,
                    'effective_from' => $data['hire_date'] ?? now()->toDateString(),
                ]);
            }

            $user = User::create([
                'role_id' => Role::where('name', $account['account_type'])->value('id'),
                'employee_id' => $employee->id,
                'username' => $this->uniqueUsername($data['email']),
                'email' => $data['email'],
                'password' => $account['password'],
                'status' => 'active',
            ]);

            return [$employee, $user];
        });

        return redirect()->route('employees.index')
            ->with('success', "{$employee->full_name} registered with ".ucfirst($account['account_type'])." access (login: {$user->email}).");
    }

    private function uniqueUsername(string $email): string
    {
        $base = Str::slug(Str::before($email, '@'), '.') ?: 'user';
        $username = $base;
        $i = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base.'.'.$i++;
        }

        return $username;
    }

    public function edit(Employee $employee): View
    {
        return view('employees.form', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
            'action' => route('employees.update', $employee),
            'method' => 'PUT',
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validated($request, $employee));

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'employee_number' => ['nullable', 'string', 'max:30', Rule::unique('employees')->ignore($employee)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('employees')->ignore($employee)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'employment_type' => ['required', Rule::in(['permanent', 'contract', 'intern'])],
            'hire_date' => ['nullable', 'date'],
            'employment_status' => ['required', Rule::in(['active', 'inactive', 'resigned', 'terminated'])],
        ]);

        return $data;
    }

    private function nextEmployeeNumber(): string
    {
        $last = Employee::withTrashed()->max('employee_number');

        return sprintf('EMP%03d', $last ? ((int) substr($last, 3)) + 1 : 1);
    }
}
