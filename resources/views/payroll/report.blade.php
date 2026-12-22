@extends('adminlte::page')

@section('title', 'Payroll Report')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Payroll Report</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">Payroll</a></li>
                <li class="breadcrumb-item active">Report</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <form method="GET" action="{{ route('payroll.report-pdf') }}" class="d-flex gap-2">
            <select name="period_id" class="form-select">
                <option value="">All periods</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected(request('period_id') == $period->id)>{{ $period->period_name }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> Export PDF</button>
        </form>
    </div>

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $totalPayroll }}" text="Payroll Entries" icon="bi bi-files" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $totalEmployees }}" text="Employees" icon="bi bi-people" theme="primary"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="Rp {{ number_format((float) $totalGross, 0, ',', '.') }}" text="Total Gross" icon="bi bi-cash-stack" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="Rp {{ number_format((float) $totalNet, 0, ',', '.') }}" text="Total Net" icon="bi bi-cash-coin" theme="warning"/>
        </div>
    </div>

    @foreach ($periodReports as $periodId => $group)
        <x-adminlte-card :title="'Period: ' . ($group->first()->period?->period_name ?? $periodId)" icon="bi bi-calendar3" theme="primary" body-class="p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th class="text-end">Basic</th>
                            <th class="text-end">Overtime</th>
                            <th class="text-end">Allowance</th>
                            <th class="text-end">Deduction</th>
                            <th class="text-end">Gross</th>
                            <th class="text-end">Net</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($group as $payroll)
                            <tr>
                                <td>{{ $payroll->employee?->full_name ?? '—' }}</td>
                                <td class="text-end">Rp {{ number_format((float) $payroll->basic_salary, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $payroll->overtime_amount, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $payroll->allowance_amount, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $payroll->deduction_amount, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $payroll->gross_salary, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                                <td><span class="badge text-bg-{{ $payroll->status === 'paid' ? 'success' : 'info' }}">{{ ucfirst($payroll->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-adminlte-card>
    @endforeach
@stop
