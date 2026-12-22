<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penggajian</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1 { text-align: center; font-size: 16px; margin: 0 0 4px; }
        .sub { text-align: center; margin-bottom: 12px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 4px 6px; }
        th { background: #eee; text-align: left; }
        .r { text-align: right; }
        .total td { font-weight: bold; background: #eee; }
    </style>
</head>
<body>
    <h1>LAPORAN PENGGAJIAN</h1>
    <div class="sub">HRIS System</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nama</th>
                <th>Periode</th>
                <th class="r">Gaji Pokok</th>
                <th class="r">Lembur</th>
                <th class="r">Tunjangan</th>
                <th class="r">Potongan</th>
                <th class="r">Gross</th>
                <th class="r">Net</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($payrolls as $i => $payroll)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $payroll->employee?->full_name ?? '—' }}</td>
                    <td>{{ $payroll->period?->period_name ?? '—' }}</td>
                    <td class="r">Rp {{ number_format((float) $payroll->basic_salary, 0, ',', '.') }}</td>
                    <td class="r">Rp {{ number_format((float) $payroll->overtime_amount, 0, ',', '.') }}</td>
                    <td class="r">Rp {{ number_format((float) $payroll->allowance_amount, 0, ',', '.') }}</td>
                    <td class="r">Rp {{ number_format((float) $payroll->deduction_amount, 0, ',', '.') }}</td>
                    <td class="r">Rp {{ number_format((float) $payroll->gross_salary, 0, ',', '.') }}</td>
                    <td class="r">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total">
                <td colspan="3">TOTAL</td>
                <td class="r">Rp {{ number_format((float) $totalBasicSalary, 0, ',', '.') }}</td>
                <td class="r">Rp {{ number_format((float) $totalOvertime, 0, ',', '.') }}</td>
                <td class="r">Rp {{ number_format((float) $totalAllowance, 0, ',', '.') }}</td>
                <td class="r">Rp {{ number_format((float) $totalDeduction, 0, ',', '.') }}</td>
                <td class="r">Rp {{ number_format((float) $totalGross, 0, ',', '.') }}</td>
                <td class="r">Rp {{ number_format((float) $totalNet, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
