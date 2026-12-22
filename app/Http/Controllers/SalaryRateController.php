<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SalaryRate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalaryRateController extends Controller
{
    public function index()
    {
        $salaryRates = SalaryRate::with('employee')
            ->latest()
            ->paginate(10);

        return view('salary-rates.index', compact('salaryRates'));
    }

    public function create()
    {
        $employees = Employee::where('employment_status', 'active')
            ->orderBy('first_name')
            ->get();

        return view('salary-rates.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'salary_type' => [
                'required',
                Rule::in(['monthly', 'daily', 'hourly']),
            ],
            'base_salary' => 'required|numeric|min:0',
            'overtime_rate' => 'nullable|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'notes' => 'nullable|string|max:255',
        ]);

        $overlap = SalaryRate::where('employee_id', $validated['employee_id'])
            ->where(function ($query) use ($validated) {
                if (! empty($validated['effective_until'])) {
                    $query->whereDate(
                        'effective_from',
                        '<=',
                        $validated['effective_until']
                    );
                }
            })
            ->where(function ($query) use ($validated) {
                $query->whereNull('effective_until')
                    ->orWhereDate(
                        'effective_until',
                        '>=',
                        $validated['effective_from']
                    );
            })
            ->exists();

        if ($overlap) {
            return back()
                ->withInput()
                ->withErrors([
                    'effective_from' => 'Periode gaji karyawan ini bertabrakan dengan pengaturan gaji yang sudah ada.',
                ]);
        }

        $validated['overtime_rate'] = $validated['overtime_rate'] ?? 0;

        SalaryRate::create($validated);

        return redirect()
            ->route('salary-rates.index')
            ->with('success', 'Pengaturan gaji berhasil ditambahkan.');
    }

    public function edit(SalaryRate $salaryRate)
    {
        $employees = Employee::orderBy('first_name')->get();

        return view('salary-rates.edit', compact(
            'salaryRate',
            'employees'
        ));
    }

    public function update(Request $request, SalaryRate $salaryRate)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'salary_type' => 'required|in:monthly,daily,hourly',
            'base_salary' => 'required|numeric|min:0',
            'overtime_rate' => 'nullable|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'notes' => 'nullable|string|max:255',
        ]);

        $overlap = SalaryRate::where('employee_id', $validated['employee_id'])
            ->where('id', '!=', $salaryRate->id)
            ->where(function ($query) use ($validated) {
                if (! empty($validated['effective_until'])) {
                    $query->whereDate(
                        'effective_from',
                        '<=',
                        $validated['effective_until']
                    );
                }
            })
            ->where(function ($query) use ($validated) {
                $query->whereNull('effective_until')
                    ->orWhereDate(
                        'effective_until',
                        '>=',
                        $validated['effective_from']
                    );
            })
            ->exists();

        if ($overlap) {
            return back()
                ->withInput()
                ->withErrors([
                    'effective_from' => 'Periode gaji karyawan ini bertabrakan dengan pengaturan gaji yang sudah ada.',
                ]);
        }

        $validated['overtime_rate'] = $validated['overtime_rate'] ?? 0;

        $salaryRate->update($validated);

        return redirect()
            ->route('salary-rates.index')
            ->with('success', 'Pengaturan gaji berhasil diperbarui.');
    }

    public function destroy(SalaryRate $salaryRate)
    {
        $salaryRate->delete();

        return redirect()
            ->route('salary-rates.index')
            ->with('success', 'Pengaturan gaji berhasil dihapus.');
    }
}
