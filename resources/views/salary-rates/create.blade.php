@extends('adminlte::page')

@section('title', 'Add Salary Rate')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Add Salary Rate</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('salary-rates.index') }}">Salary Rates</a></li>
                <li class="breadcrumb-item active">Add</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="New Salary Rate" icon="bi bi-cash-coin" theme="primary">
        <form method="POST" action="{{ route('salary-rates.store') }}">
            @csrf

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Employee <span class="text-danger">*</span></label>
                    <select name="employee_id" class="form-select" required>
                        <option value="">— select employee —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>
                                {{ $employee->employee_number }} — {{ $employee->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Salary type <span class="text-danger">*</span></label>
                    <select name="salary_type" class="form-select" required>
                        @foreach (['monthly' => 'Monthly', 'daily' => 'Daily', 'hourly' => 'Hourly'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('salary_type', 'monthly') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Base salary <span class="text-danger">*</span></label>
                    <input type="number" name="base_salary" class="form-control" value="{{ old('base_salary') }}" min="0" step="0.01" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Overtime rate</label>
                    <input type="number" name="overtime_rate" class="form-control" value="{{ old('overtime_rate', 0) }}" min="0" step="0.01">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Effective from <span class="text-danger">*</span></label>
                    <input type="date" name="effective_from" class="form-control" value="{{ old('effective_from') }}" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Effective until</label>
                    <input type="date" name="effective_until" class="form-control" value="{{ old('effective_until') }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="255">
            </div>

            <div class="d-flex justify-content-end">
                <a href="{{ route('salary-rates.index') }}" class="btn btn-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
            </div>
        </form>
    </x-adminlte-card>
@stop
