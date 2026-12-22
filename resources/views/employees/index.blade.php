@extends('adminlte::page')

@section('title', 'Employees')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Employees</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Home</a></li>
                <li class="breadcrumb-item active">Employees</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $statusTheme = [
            'active' => 'success',
            'inactive' => 'secondary',
            'resigned' => 'warning',
            'terminated' => 'danger',
        ];
    @endphp

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $employees->count() }}" text="Total Employees" icon="bi bi-people" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $employees->where('employment_status', 'active')->count() }}" text="Active" icon="bi bi-person-check" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $employees->where('employment_status', 'resigned')->count() }}" text="Resigned" icon="bi bi-person-dash" theme="warning"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $employees->where('employment_status', 'terminated')->count() }}" text="Terminated" icon="bi bi-person-x" theme="danger"/>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerModal">
            <i class="bi bi-person-plus"></i> Register Staff
        </button>
    </div>

    <x-adminlte-card title="Employee List" icon="bi bi-table" theme="primary" body-class="p-0">
        @php
            $heads = ['#', 'Employee No.', 'Name', 'Email', 'Phone', 'Department', 'Position', 'Status', 'Actions'];
            $config = [
                'order' => [[2, 'asc']],
                'columns' => [null, null, null, null, null, null, null, null, ['orderable' => false, 'searchable' => false]],
            ];
        @endphp

        <x-adminlte-datatable id="employees-table" :heads="$heads" :config="$config" hoverable bordered striped head-theme="dark">
            @foreach ($employees as $i => $emp)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $emp->employee_number }}</td>
                    <td>{{ $emp->full_name }}</td>
                    <td><a href="mailto:{{ $emp->email }}">{{ $emp->email }}</a></td>
                    <td>{{ $emp->phone }}</td>
                    <td>{{ $emp->department?->name }}</td>
                    <td>{{ $emp->position?->name }}</td>
                    <td><span class="badge text-bg-{{ $statusTheme[$emp->employment_status] ?? 'secondary' }}">{{ ucfirst($emp->employment_status) }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('employees.edit', $emp) }}" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>
                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-name="{{ $emp->full_name }}" data-action="{{ route('employees.destroy', $emp) }}">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-adminlte-datatable>
    </x-adminlte-card>

    <div class="modal fade" id="registerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('employees.store') }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-plus"></i> Register Staff</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <h6 class="text-muted mb-3">Personal Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First name <span class="text-danger">*</span></label>
                                <input type="text" name="first_name" class="form-control" value="{{ old('first_name') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last name <span class="text-danger">*</span></label>
                                <input type="text" name="last_name" class="form-control" value="{{ old('last_name') }}" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="">—</option>
                                    @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Date of birth</label>
                                <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Employee number</label>
                                <input type="text" name="employee_number" class="form-control" value="{{ old('employee_number') }}" placeholder="Auto">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address') }}">
                        </div>

                        <h6 class="text-muted mb-3 mt-2">Employment</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">—</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Position</label>
                                <select name="position_id" class="form-select">
                                    <option value="">—</option>
                                    @foreach ($positions as $position)
                                        <option value="{{ $position->id }}" @selected(old('position_id') == $position->id)>{{ $position->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Employment type <span class="text-danger">*</span></label>
                                <select name="employment_type" class="form-select" required>
                                    @foreach (['permanent' => 'Permanent', 'contract' => 'Contract', 'intern' => 'Intern'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('employment_type', 'permanent') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Hire date</label>
                                <input type="date" name="hire_date" class="form-control" value="{{ old('hire_date', now()->format('Y-m-d')) }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Employment status <span class="text-danger">*</span></label>
                                <select name="employment_status" class="form-select" required>
                                    @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'resigned' => 'Resigned', 'terminated' => 'Terminated'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('employment_status', 'active') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <h6 class="text-muted mb-3 mt-2">Salary (optional)</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Salary type</label>
                                <select name="salary_type" class="form-select">
                                    @foreach (['monthly' => 'Monthly', 'daily' => 'Daily', 'hourly' => 'Hourly'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('salary_type', 'monthly') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Base salary</label>
                                <input type="number" name="base_salary" class="form-control" value="{{ old('base_salary') }}" min="0" step="0.01" placeholder="e.g. 8500000">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Overtime rate</label>
                                <input type="number" name="overtime_rate" class="form-control" value="{{ old('overtime_rate') }}" min="0" step="0.01" placeholder="e.g. 50000">
                            </div>
                        </div>

                        <h6 class="text-muted mb-3 mt-2">Login Account</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Account type <span class="text-danger">*</span></label>
                                <select name="account_type" class="form-select" required>
                                    <option value="employee" @selected(old('account_type', 'employee') === 'employee')>Employee — own profile &amp; salary only</option>
                                    <option value="admin" @selected(old('account_type') === 'admin')>Admin — full admin panel access</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" minlength="8" required autocomplete="new-password" placeholder="Min. 8 characters">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Register
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" id="delete-form">
                @csrf
                @method('DELETE')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Delete Employee</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        Delete <strong id="delete-name"></strong>? Payroll and attendance records are kept.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@stop

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('js')
    <script>
        document.getElementById('deleteModal').addEventListener('show.bs.modal', e => {
            document.getElementById('delete-name').textContent = e.relatedTarget.dataset.name;
            document.getElementById('delete-form').action = e.relatedTarget.dataset.action;
        });

        @if ($errors->any())
            new bootstrap.Modal(document.getElementById('registerModal')).show();
        @endif
    </script>
@stop
