@extends('adminlte::page')

@section('title', 'New Payroll Period')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">New Payroll Period</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">Payroll</a></li>
                <li class="breadcrumb-item active">New Period</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="Create Payroll Period" icon="bi bi-calendar-plus" theme="primary">
        <form method="POST" action="{{ route('payroll.period-store') }}">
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

            <div class="mb-3">
                <label class="form-label">Period name <span class="text-danger">*</span></label>
                <input type="text" name="period_name" class="form-control" value="{{ old('period_name') }}" placeholder="e.g. January 2026" required>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Start date <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">End date <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Payment date</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date') }}">
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <a href="{{ route('payroll.index') }}" class="btn btn-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Create</button>
            </div>
        </form>
    </x-adminlte-card>
@stop
