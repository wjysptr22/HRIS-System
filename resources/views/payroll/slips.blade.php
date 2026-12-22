@extends('adminlte::page')

@section('title', 'Payroll Slips')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Payroll Slips</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">Payroll</a></li>
                <li class="breadcrumb-item active">Slips</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="Approved & Paid Payrolls" icon="bi bi-receipt" theme="primary">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search employee name / number" value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Period</th>
                        <th class="text-end">Net Salary</th>
                        <th>Status</th>
                        <th>Paid At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payrolls as $i => $payroll)
                        <tr>
                            <td>{{ $payrolls->firstItem() + $i }}</td>
                            <td>{{ $payroll->employee?->full_name ?? '—' }}</td>
                            <td>{{ $payroll->period?->period_name ?? '—' }}</td>
                            <td class="text-end">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $payroll->status === 'paid' ? 'success' : 'info' }}">{{ ucfirst($payroll->status) }}</span></td>
                            <td>{{ $payroll->paid_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td>
                                <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('payroll.pdf', $payroll) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">No slips available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $payrolls->links() }}
        </div>
    </x-adminlte-card>
@stop
