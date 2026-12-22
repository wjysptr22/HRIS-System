@extends('adminlte::page')

@section('title', 'Edit Payroll')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Edit Payroll</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">Payroll</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="Payroll: {{ $payroll->employee?->full_name ?? '' }} — {{ $payroll->period?->period_name ?? '' }}" icon="bi bi-pencil-square" theme="primary">
        <form method="POST" action="{{ route('payroll.update', $payroll) }}">
            @csrf
            @method('PUT')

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
                <div class="col-md-4 mb-3">
                    <label class="form-label">Basic salary <span class="text-danger">*</span></label>
                    <input type="number" name="basic_salary" class="form-control" value="{{ old('basic_salary', $payroll->basic_salary) }}" min="0" step="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Attendance days <span class="text-danger">*</span></label>
                    <input type="number" name="attendance_days" class="form-control" value="{{ old('attendance_days', $payroll->attendance_days) }}" min="0" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Absent days <span class="text-danger">*</span></label>
                    <input type="number" name="absent_days" class="form-control" value="{{ old('absent_days', $payroll->absent_days) }}" min="0" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Overtime amount <span class="text-danger">*</span></label>
                    <input type="number" name="overtime_amount" class="form-control" value="{{ old('overtime_amount', $payroll->overtime_amount) }}" min="0" step="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Allowance amount <span class="text-danger">*</span></label>
                    <input type="number" name="allowance_amount" class="form-control" value="{{ old('allowance_amount', $payroll->allowance_amount) }}" min="0" step="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Deduction amount <span class="text-danger">*</span></label>
                    <input type="number" name="deduction_amount" class="form-control" value="{{ old('deduction_amount', $payroll->deduction_amount) }}" min="0" step="0.01" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Notes</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes', $payroll->notes) }}" maxlength="255">
            </div>

            @php
                $gross = (float) old('basic_salary', $payroll->basic_salary) + (float) old('overtime_amount', $payroll->overtime_amount) + (float) old('allowance_amount', $payroll->allowance_amount);
                $net = $gross - (float) old('deduction_amount', $payroll->deduction_amount);
            @endphp
            <div class="alert alert-light border">
                <div class="row">
                    <div class="col"><strong>Gross:</strong> Rp {{ number_format($gross, 0, ',', '.') }}</div>
                    <div class="col"><strong>Net:</strong> Rp {{ number_format($net, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
            </div>
        </form>
    </x-adminlte-card>
@stop
