@extends('adminlte::page')

@section('title', 'Payroll Detail')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Payroll Detail</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">Payroll</a></li>
                <li class="breadcrumb-item active">Detail</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    @php
        $statusTheme = ['draft' => 'secondary', 'approved' => 'info', 'paid' => 'success'];
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex justify-content-end mb-3 gap-2">
        <a href="{{ route('payroll.pdf', $payroll) }}" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> Download Payslip</a>
        @if ($payroll->status === 'draft')
            <form method="POST" action="{{ route('payroll.approve', $payroll) }}" class="d-inline">
                @csrf
                <button class="btn btn-info"><i class="bi bi-check2-circle"></i> Approve</button>
            </form>
            <a href="{{ route('payroll.edit', $payroll) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Edit</a>
        @endif
        @if ($payroll->status === 'approved')
            <form method="POST" action="{{ route('payroll.mark-paid', $payroll) }}" class="d-inline">
                @csrf
                <button class="btn btn-success"><i class="bi bi-cash-coin"></i> Mark as Paid</button>
            </form>
            <a href="{{ route('payroll.edit', $payroll) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Edit</a>
        @endif
    </div>

    <div class="row">
        <div class="col-md-6">
            <x-adminlte-card title="Employee" icon="bi bi-person" theme="primary">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Employee No.</dt>
                    <dd class="col-sm-8">{{ $payroll->employee?->employee_number ?? '—' }}</dd>
                    <dt class="col-sm-4">Name</dt>
                    <dd class="col-sm-8">{{ $payroll->employee?->full_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Department</dt>
                    <dd class="col-sm-8">{{ $payroll->employee?->department?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Position</dt>
                    <dd class="col-sm-8">{{ $payroll->employee?->position?->name ?? '—' }}</dd>
                </dl>
            </x-adminlte-card>
        </div>
        <div class="col-md-6">
            <x-adminlte-card title="Period" icon="bi bi-calendar3" theme="info">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Period</dt>
                    <dd class="col-sm-8">{{ $payroll->period?->period_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Start</dt>
                    <dd class="col-sm-8">{{ $payroll->period?->start_date?->format('d M Y') ?? '—' }}</dd>
                    <dt class="col-sm-4">End</dt>
                    <dd class="col-sm-8">{{ $payroll->period?->end_date?->format('d M Y') ?? '—' }}</dd>
                    <dt class="col-sm-4">Payment date</dt>
                    <dd class="col-sm-8">{{ $payroll->period?->payment_date?->format('d M Y') ?? '—' }}</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8"><span class="badge text-bg-{{ $statusTheme[$payroll->status] ?? 'secondary' }}">{{ ucfirst($payroll->status) }}</span></dd>
                    <dt class="col-sm-4">Processed by</dt>
                    <dd class="col-sm-8">{{ $payroll->processor?->username ?? '—' }}</dd>
                </dl>
            </x-adminlte-card>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <x-adminlte-card title="Earnings" icon="bi bi-arrow-up-circle" theme="success" body-class="p-0">
                <table class="table table-striped mb-0">
                    <tbody>
                        <tr><th>Basic salary</th><td class="text-end">Rp {{ number_format((float) $payroll->basic_salary, 0, ',', '.') }}</td></tr>
                        <tr><th>Overtime</th><td class="text-end">Rp {{ number_format((float) $payroll->overtime_amount, 0, ',', '.') }}</td></tr>
                        <tr><th>Allowance</th><td class="text-end">Rp {{ number_format((float) $payroll->allowance_amount, 0, ',', '.') }}</td></tr>
                        <tr class="table-success"><th>Gross salary</th><td class="text-end fw-bold">Rp {{ number_format((float) $payroll->gross_salary, 0, ',', '.') }}</td></tr>
                    </tbody>
                </table>
            </x-adminlte-card>
        </div>
        <div class="col-md-6">
            <x-adminlte-card title="Deductions & Net" icon="bi bi-arrow-down-circle" theme="danger" body-class="p-0">
                <table class="table table-striped mb-0">
                    <tbody>
                        <tr><th>Deduction</th><td class="text-end">Rp {{ number_format((float) $payroll->deduction_amount, 0, ',', '.') }}</td></tr>
                        <tr class="table-danger"><th>Net salary</th><td class="text-end fw-bold">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td></tr>
                        <tr><th>Attendance days</th><td class="text-end">{{ $payroll->attendance_days }}</td></tr>
                        <tr><th>Absent days</th><td class="text-end">{{ $payroll->absent_days }}</td></tr>
                    </tbody>
                </table>
            </x-adminlte-card>
        </div>
    </div>

    @if ($payroll->notes)
        <x-adminlte-card title="Notes" icon="bi bi-sticky" theme="secondary">
            <p class="mb-0">{{ $payroll->notes }}</p>
        </x-adminlte-card>
    @endif

    <x-adminlte-card title="Line Items" icon="bi bi-list-ul" theme="primary" body-class="p-0">
        @if ($payroll->items->isEmpty())
            <p class="text-muted p-3 mb-0">No additional line items.</p>
        @else
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr><th>Type</th><th>Name</th><th class="text-end">Amount</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($payroll->items as $item)
                            <tr>
                                <td>{{ ucfirst($item->item_type) }}</td>
                                <td>{{ $item->item_name }}</td>
                                <td class="text-end">Rp {{ number_format((float) $item->amount, 0, ',', '.') }}</td>
                                <td>—</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-adminlte-card>
@stop
