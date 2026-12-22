<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\SalaryRate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $query = Payroll::with([
            'employee',
            'period',
            'salaryRate',
        ]);

        // Pencarian karyawan
        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter periode
        if ($request->filled('period_id')) {
            $query->where('period_id', $request->period_id);
        }

        $payrolls = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Ambil semua periode penggajian
        $periods = PayrollPeriod::orderByDesc('start_date')->get();

        $totalPayroll = Payroll::count();
        $totalDraft = Payroll::where('status', 'draft')->count();
        $totalApproved = Payroll::where('status', 'approved')->count();
        $totalPaid = Payroll::where('status', 'paid')->count();

        return view('payroll.index', compact(
            'payrolls',
            'periods',
            'totalPayroll',
            'totalDraft',
            'totalApproved',
            'totalPaid'
        ));

    }

    public function destroy($id)
    {
        $payroll = Payroll::findOrFail($id);

        if ($payroll->status !== 'draft') {
            return redirect()
                ->route('payroll.index')
                ->with('error', 'Hanya payroll berstatus Draft yang dapat dihapus.');
        }

        DB::transaction(function () use ($payroll) {
            $payroll->items()->delete();
            $payroll->delete();
        });

        return redirect()
            ->route('payroll.index')
            ->with('success', 'Data payroll berhasil dihapus.');
    }

    public function createPeriod()
    {
        return view('payroll.period-create');
    }

    public function storePeriod(Request $request)
    {
        $validated = $request->validate([
            'period_name' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'payment_date' => 'nullable|date',
        ]);

        $exists = PayrollPeriod::where('start_date', $validated['start_date'])
            ->where('end_date', $validated['end_date'])
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->withErrors([
                    'start_date' => 'Periode penggajian ini sudah terdaftar.',
                ]);
        }

        PayrollPeriod::create([
            'period_name' => $validated['period_name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'payment_date' => $validated['payment_date'] ?? null,
            'status' => 'open',
        ]);

        return redirect()
            ->route('payroll.index')
            ->with('success', 'Periode penggajian berhasil dibuat.');
    }

    // Menampilkan halaman generate payroll
    public function createGenerate()
    {
        $periods = PayrollPeriod::where('status', 'open')
            ->orderByDesc('start_date')
            ->get();

        return view('payroll.generate', compact('periods'));
    }

    // Memproses generate payroll
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'period_id' => 'required|exists:payroll_periods,id',
        ]);

        $period = PayrollPeriod::findOrFail($validated['period_id']);

        if ($period->status !== 'open') {
            return back()->with('error', 'Periode ini tidak berstatus open.');
        }

        $employees = Employee::where('employment_status', 'active')->get();

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($employees, $period, &$created, &$skipped) {

            foreach ($employees as $employee) {

                // Cek apakah payroll karyawan pada periode ini sudah ada
                $alreadyExists = Payroll::where('employee_id', $employee->id)
                    ->where('period_id', $period->id)
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;

                    continue;
                }

                // Ambil salary rate yang berlaku pada periode penggajian
                $salaryRate = SalaryRate::where('employee_id', $employee->id)
                    ->where('salary_type', 'monthly')
                    ->whereDate('effective_from', '<=', $period->end_date)
                    ->where(function ($query) use ($period) {
                        $query->whereNull('effective_until')
                            ->orWhereDate('effective_until', '>=', $period->start_date);
                    })
                    ->orderByDesc('effective_from')
                    ->first();

                if (! $salaryRate) {
                    $skipped++;

                    continue;
                }

                $basicSalary = $salaryRate->base_salary;

                Payroll::create([
                    'employee_id' => $employee->id,
                    'period_id' => $period->id,
                    'salary_rate_id' => $salaryRate->id,

                    'basic_salary' => $basicSalary,
                    'attendance_days' => 0,
                    'absent_days' => 0,

                    'overtime_amount' => 0,
                    'allowance_amount' => 0,
                    'deduction_amount' => 0,

                    'gross_salary' => $basicSalary,
                    'net_salary' => $basicSalary,

                    'status' => 'draft',
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                ]);

                $created++;
            }

            if ($created > 0) {
                $period->update([
                    'status' => 'processing',
                ]);
            }
        });

        return redirect()
            ->route('payroll.index')
            ->with(
                'success',
                "Generate selesai. {$created} payroll berhasil dibuat dan {$skipped} dilewati."
            );
    }

    public function show(Payroll $payroll)
    {
        $payroll->load([
            'employee.department',
            'employee.position',
            'period',
            'salaryRate',
            'items',
            'processor',
        ]);

        return view('payroll.show', compact('payroll'));
    }

    public function edit(Payroll $payroll)
    {
        // Payroll yang sudah dibayar tidak boleh diedit
        if ($payroll->status === 'paid') {
            return redirect()
                ->route('payroll.index')
                ->with('error', 'Payroll yang sudah dibayar tidak dapat diedit.');
        }

        $payroll->load([
            'employee',
            'period',
        ]);

        return view('payroll.edit', compact('payroll'));
    }

    public function update(Request $request, Payroll $payroll)
    {
        if ($payroll->status === 'paid') {
            return redirect()
                ->route('payroll.index')
                ->with('error', 'Payroll yang sudah dibayar tidak dapat diedit.');
        }

        $validated = $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'attendance_days' => 'required|numeric|min:0',
            'absent_days' => 'required|numeric|min:0',
            'overtime_amount' => 'required|numeric|min:0',
            'allowance_amount' => 'required|numeric|min:0',
            'deduction_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Hitung ulang total gaji
        $grossSalary =
            $validated['basic_salary']
            + $validated['overtime_amount']
            + $validated['allowance_amount'];

        $netSalary =
            $grossSalary - $validated['deduction_amount'];

        $payroll->update([
            ...$validated,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
        ]);

        return redirect()
            ->route('payroll.show', $payroll->id)
            ->with('success', 'Data payroll berhasil diperbarui.');
    }

    public function approve(Payroll $payroll)
    {
        if ($payroll->status !== 'draft') {
            return redirect()
                ->route('payroll.index')
                ->with('error', 'Hanya payroll berstatus draft yang dapat disetujui.');
        }

        $payroll->update([
            'status' => 'approved',
        ]);

        return redirect()
            ->route('payroll.show', $payroll->id)
            ->with('success', 'Payroll berhasil disetujui.');
    }

    public function markAsPaid(Payroll $payroll)
    {
        if ($payroll->status !== 'approved') {
            return redirect()
                ->route('payroll.index')
                ->with('error', 'Hanya payroll yang sudah disetujui yang dapat dibayar.');
        }

        $payroll->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return redirect()
            ->route('payroll.show', $payroll->id)
            ->with('success', 'Payroll berhasil ditandai sebagai lunas.');
    }

    public function downloadPdf(Payroll $payroll)
    {
        $payroll->load([
            'employee.department',
            'employee.position',
            'period',
            'salaryRate',
            'items',
        ]);

        $pdf = Pdf::loadView('payroll.pdf', compact('payroll'));

        $pdf->setPaper('A4', 'portrait');

        return $pdf->download(
            'Slip-Gaji-'.$payroll->employee->employee_number.'.pdf'
        );
    }

    public function report(Request $request)
    {
        $periods = PayrollPeriod::orderByDesc('start_date')->get();

        $query = Payroll::with(['employee', 'period']);

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->period_id);
        }

        $payrolls = $query->whereIn('status', ['approved', 'paid'])
            ->orderByDesc('created_at')
            ->get();

        $totalPayroll = $payrolls->count();

        $totalEmployees = $payrolls->unique('employee_id')->count();

        $totalBasicSalary = $payrolls->sum('basic_salary');
        $totalAllowance = $payrolls->sum('allowance_amount');
        $totalOvertime = $payrolls->sum('overtime_amount');
        $totalDeduction = $payrolls->sum('deduction_amount');
        $totalGross = $payrolls->sum('gross_salary');
        $totalNet = $payrolls->sum('net_salary');

        $periodReports = $payrolls->groupBy('period_id');

        return view('payroll.report', compact(
            'periods',
            'payrolls',
            'totalPayroll',
            'totalEmployees',
            'totalBasicSalary',
            'totalAllowance',
            'totalOvertime',
            'totalDeduction',
            'totalGross',
            'totalNet',
            'periodReports'
        ));
    }

    public function exportReportPdf(Request $request)
    {
        $query = Payroll::with(['employee', 'period'])
            ->whereIn('status', ['approved', 'paid']);

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->period_id);
        }

        $payrolls = $query->orderByDesc('created_at')->get();

        $totalBasicSalary = $payrolls->sum('basic_salary');
        $totalAllowance = $payrolls->sum('allowance_amount');
        $totalOvertime = $payrolls->sum('overtime_amount');
        $totalDeduction = $payrolls->sum('deduction_amount');
        $totalGross = $payrolls->sum('gross_salary');
        $totalNet = $payrolls->sum('net_salary');

        $pdf = Pdf::loadView('payroll.report-pdf', compact(
            'payrolls',
            'totalBasicSalary',
            'totalAllowance',
            'totalOvertime',
            'totalDeduction',
            'totalGross',
            'totalNet'
        ));

        return $pdf->download('laporan-penggajian.pdf');
    }

    public function slips(Request $request)
    {
        $query = Payroll::with(['employee', 'period'])
            ->whereIn('status', ['approved', 'paid']);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        $payrolls = $query->latest()->paginate(10)->withQueryString();

        return view('payroll.slips', compact('payrolls'));
    }
}
