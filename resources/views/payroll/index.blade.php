@extends('adminlte::page')

@section('title', 'Payroll')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Payroll</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Payroll</li>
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

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $totalPayroll }}" text="Total Payrolls" icon="bi bi-files" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $totalDraft }}" text="Draft" icon="bi bi-pencil" theme="secondary"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $totalApproved }}" text="Approved" icon="bi bi-check2-circle" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $totalPaid }}" text="Paid" icon="bi bi-cash-coin" theme="success"/>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3 gap-2">
        <a href="{{ route('payroll.period-create') }}" class="btn btn-success">
            <i class="bi bi-calendar-plus"></i> New Period
        </a>
        <a href="{{ route('payroll.generate') }}" class="btn btn-primary">
            <i class="bi bi-magic"></i> Generate Payroll
        </a>
        <a href="{{ route('payroll.slips') }}" class="btn btn-outline-secondary">
            <i class="bi bi-receipt"></i> Slips
        </a>
        <a href="{{ route('payroll.report') }}" class="btn btn-outline-secondary">
            <i class="bi bi-bar-chart"></i> Report
        </a>
    </div>

    <x-adminlte-card title="Payroll List" icon="bi bi-cash-stack" theme="primary">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search employee name / number" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach (['draft', 'approved', 'paid'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="period_id" class="form-select">
                    <option value="">All periods</option>
                    @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected(request('period_id') == $period->id)>{{ $period->period_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i></button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Period</th>
                        <th class="text-end">Basic</th>
                        <th class="text-end">Overtime</th>
                        <th class="text-end">Allowance</th>
                        <th class="text-end">Deduction</th>
                        <th class="text-end">Net</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payrolls as $i => $payroll)
                        <tr>
                            <td>{{ $payrolls->firstItem() + $i }}</td>
                            <td>{{ $payroll->employee?->full_name ?? '—' }}</td>
                            <td>{{ $payroll->period?->period_name ?? '—' }}</td>
                            <td class="text-end">Rp {{ number_format((float) $payroll->basic_salary, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format((float) $payroll->overtime_amount, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format((float) $payroll->allowance_amount, 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format((float) $payroll->deduction_amount, 0, ',', '.') }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $statusTheme[$payroll->status] ?? 'secondary' }}">{{ ucfirst($payroll->status) }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                                @if ($payroll->status !== 'paid')
                                    <a href="{{ route('payroll.edit', $payroll) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if ($payroll->status === 'draft')
                                    <form method="POST" action="{{ route('payroll.destroy', $payroll) }}" class="d-inline" onsubmit="return confirm('Delete this payroll?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">No payroll records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $payrolls->links() }}
        </div>
    </x-adminlte-card>
@stop
