<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji {{ $payroll->employee->employee_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h2 { margin: 0; }
        .header { border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
        .company { font-size: 16px; font-weight: bold; }
        .box { border: 1px solid #000; padding: 8px 10px; margin-bottom: 12px; }
        .box h3 { margin: 0 0 6px; font-size: 13px; border-bottom: 1px solid #000; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 0; }
        .r { text-align: right; }
        .net { background: #f0f0f0; font-weight: bold; font-size: 13px; }
        .footer { margin-top: 24px; text-align: right; }
        .sig { display: inline-block; border-top: 1px solid #000; padding-top: 4px; width: 180px; text-align: center; }
        .muted { color: #555; font-size: 11px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">SLIP GAJI KARYAWAN</div>
        <div class="muted">Periode: {{ $payroll->period?->period_name }} ({{ $payroll->period?->start_date?->format('d/m/Y') }} – {{ $payroll->period?->end_date?->format('d/m/Y') }})</div>
    </div>

    <div class="box">
        <h3>Data Karyawan</h3>
        <table>
            <tr><td width="20%">No. Karyawan</td><td>: {{ $payroll->employee->employee_number }}</td></tr>
            <tr><td>Nama</td><td>: {{ $payroll->employee->full_name }}</td></tr>
            <tr><td>Departemen</td><td>: {{ $payroll->employee->department?->name ?? '—' }}</td></tr>
            <tr><td>Posisi</td><td>: {{ $payroll->employee->position?->name ?? '—' }}</td></tr>
            <tr><td>Status</td><td>: {{ ucfirst($payroll->status) }}{{ $payroll->paid_at ? ' — Dibayar ' . $payroll->paid_at->format('d/m/Y') : '' }}</td></tr>
        </table>
    </div>

    <div class="box">
        <h3>Pendapatan</h3>
        <table>
            <tr><td>Gaji Pokok</td><td class="r">Rp {{ number_format((float) $payroll->basic_salary, 0, ',', '.') }}</td></tr>
            <tr><td>Lembur</td><td class="r">Rp {{ number_format((float) $payroll->overtime_amount, 0, ',', '.') }}</td></tr>
            <tr><td>Tunjangan</td><td class="r">Rp {{ number_format((float) $payroll->allowance_amount, 0, ',', '.') }}</td></tr>
            <tr><td><strong>Gaji Kotor</strong></td><td class="r"><strong>Rp {{ number_format((float) $payroll->gross_salary, 0, ',', '.') }}</strong></td></tr>
        </table>
    </div>

    <div class="box">
        <h3>Potongan</h3>
        <table>
            <tr><td>Potongan</td><td class="r">Rp {{ number_format((float) $payroll->deduction_amount, 0, ',', '.') }}</td></tr>
        </table>
    </div>

    <div class="box net">
        <table>
            <tr><td>GAJI BERSIH</td><td class="r">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td></tr>
        </table>
    </div>

    <div class="box">
        <h3>Keterangan</h3>
        <table>
            <tr><td>Hari Hadir</td><td>: {{ $payroll->attendance_days }}</td></tr>
            <tr><td>Hari Absen</td><td>: {{ $payroll->absent_days }}</td></tr>
            @if ($payroll->notes)
                <tr><td>Catatan</td><td>: {{ $payroll->notes }}</td></tr>
            @endif
        </table>
    </div>

    <div class="footer">
        <div class="sig">Diterima oleh,<br>{{ $payroll->employee->full_name }}</div>
    </div>
</body>
</html>
