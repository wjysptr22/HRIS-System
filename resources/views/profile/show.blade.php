@extends('adminlte::page')

@section('title', 'My Profile')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">My Profile</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                <li class="breadcrumb-item active">My Profile</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    @php
        $statusTheme = [
            'active' => 'success',
            'inactive' => 'secondary',
            'resigned' => 'warning',
            'terminated' => 'danger',
        ];
    @endphp

    <div class="row">
        <div class="col-lg-4">
            <x-adminlte-card title="Account" icon="bi bi-person-badge" theme="primary">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Username</dt>
                    <dd class="col-sm-7">{{ $user->username }}</dd>

                    <dt class="col-sm-5">Email</dt>
                    <dd class="col-sm-7"><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></dd>

                    <dt class="col-sm-5">Role</dt>
                    <dd class="col-sm-7">{{ ucfirst($user->role?->name ?? '—') }}</dd>

                    <dt class="col-sm-5">Account status</dt>
                    <dd class="col-sm-7">
                        <span class="badge text-bg-{{ $user->status === 'active' ? 'success' : 'secondary' }}">
                            {{ ucfirst($user->status) }}
                        </span>
                    </dd>

                    <dt class="col-sm-5">Last login</dt>
                    <dd class="col-sm-7">{{ $user->last_login_at?->format('d M Y H:i') ?? '—' }}</dd>
                </dl>

                <hr class="my-3">

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100">
                        <i class="bi bi-power me-1"></i> Log out
                    </button>
                </form>
            </x-adminlte-card>
        </div>

        @if ($employee)
            <div class="col-lg-8">
                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-small-box
                            title="Rp {{ number_format((float) ($currentRate->base_salary ?? 0), 0, ',', '.') }}"
                            text="{{ $currentRate ? ucfirst($currentRate->salary_type).' salary' : 'No salary on record' }}"
                            icon="bi bi-cash-stack"
                            theme="success"/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-small-box
                            title="Rp {{ number_format((float) ($currentRate->overtime_rate ?? 0), 0, ',', '.') }}"
                            text="Overtime rate"
                            icon="bi bi-clock"
                            theme="info"/>
                    </div>
                </div>

                <x-adminlte-card title="My Details" icon="bi bi-person-vcard" theme="primary">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Employee No.</dt>
                        <dd class="col-sm-8">{{ $employee->employee_number }}</dd>

                        <dt class="col-sm-4">Name</dt>
                        <dd class="col-sm-8">{{ $employee->full_name }}</dd>

                        <dt class="col-sm-4">Phone</dt>
                        <dd class="col-sm-8">{{ $employee->phone ?: '—' }}</dd>

                        <dt class="col-sm-4">Gender</dt>
                        <dd class="col-sm-8">{{ $employee->gender ? ucfirst($employee->gender) : '—' }}</dd>

                        <dt class="col-sm-4">Birth date</dt>
                        <dd class="col-sm-8">{{ $employee->date_of_birth?->format('d M Y') ?? '—' }}</dd>

                        <dt class="col-sm-4">Address</dt>
                        <dd class="col-sm-8">{{ $employee->address ?: '—' }}</dd>

                        <dt class="col-sm-4">Department</dt>
                        <dd class="col-sm-8">{{ $employee->department?->name ?? '—' }}</dd>

                        <dt class="col-sm-4">Position</dt>
                        <dd class="col-sm-8">{{ $employee->position?->name ?? '—' }}</dd>

                        <dt class="col-sm-4">Employment type</dt>
                        <dd class="col-sm-8">{{ ucfirst($employee->employment_type) }}</dd>

                        <dt class="col-sm-4">Hire date</dt>
                        <dd class="col-sm-8">{{ $employee->hire_date?->format('d M Y') ?? '—' }}</dd>

                        <dt class="col-sm-4">Employment status</dt>
                        <dd class="col-sm-8">
                            <span class="badge text-bg-{{ $statusTheme[$employee->employment_status] ?? 'secondary' }}">
                                {{ ucfirst($employee->employment_status) }}
                            </span>
                        </dd>
                    </dl>
                </x-adminlte-card>
            </div>
        @else
            <div class="col-lg-8">
                <x-adminlte-card title="Employment" icon="bi bi-briefcase" theme="secondary">
                    <p class="text-muted mb-0">No employee record is linked to this account.</p>
                </x-adminlte-card>
            </div>
        @endif
    </div>

    @if ($employee)
        <x-adminlte-card title="Salary History" icon="bi bi-graph-up" theme="primary" body-class="p-0">
            @if ($employee->salaryRates->isEmpty())
                <p class="text-muted p-3 mb-0">No salary history recorded.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th class="text-end">Base salary</th>
                                <th class="text-end">Overtime rate</th>
                                <th>Effective from</th>
                                <th>Effective until</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($employee->salaryRates as $rate)
                                <tr>
                                    <td>{{ ucfirst($rate->salary_type) }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $rate->base_salary, 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $rate->overtime_rate, 0, ',', '.') }}</td>
                                    <td>{{ $rate->effective_from?->format('d M Y') }}</td>
                                    <td>{{ $rate->effective_until?->format('d M Y') ?? 'present' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-adminlte-card>

        <x-adminlte-card title="My Payroll History" icon="bi bi-receipt" theme="primary" body-class="p-0">
            @if ($payrolls->isEmpty())
                <p class="text-muted p-3 mb-0">No payroll records yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th class="text-end">Basic salary</th>
                                <th class="text-end">Overtime</th>
                                <th class="text-end">Allowance</th>
                                <th class="text-end">Deduction</th>
                                <th class="text-end">Net salary</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payrolls as $payroll)
                                <tr>
                                    <td>{{ $payroll->period?->period_name }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $payroll->basic_salary, 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $payroll->overtime_amount, 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $payroll->allowance_amount, 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $payroll->deduction_amount, 0, ',', '.') }}</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format((float) $payroll->net_salary, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ ['draft' => 'secondary', 'approved' => 'info', 'paid' => 'success'][$payroll->status] ?? 'secondary' }}">
                                            {{ ucfirst($payroll->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-adminlte-card>
    @endif
@stop