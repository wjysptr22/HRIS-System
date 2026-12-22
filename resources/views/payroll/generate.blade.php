@extends('adminlte::page')

@section('title', 'Generate Payroll')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Generate Payroll</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">Payroll</a></li>
                <li class="breadcrumb-item active">Generate</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="Generate Payroll for a Period" icon="bi bi-magic" theme="primary">
        @if ($periods->isEmpty())
            <div class="alert alert-info mb-0">
                No open periods available. <a href="{{ route('payroll.period-create') }}">Create a period</a> first.
            </div>
        @else
            <form method="POST" action="{{ route('payroll.generate-run') }}">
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

                <p class="text-muted">Creates a draft payroll for every active employee who has a monthly salary rate covering the selected period. Employees without a rate or already generated are skipped.</p>

                <div class="mb-3">
                    <label class="form-label">Payroll period <span class="text-danger">*</span></label>
                    <select name="period_id" class="form-select" required>
                        <option value="">— select period —</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected(old('period_id') == $period->id)>
                                {{ $period->period_name }} ({{ $period->start_date->format('d M Y') }} – {{ $period->end_date->format('d M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex justify-content-end">
                    <a href="{{ route('payroll.index') }}" class="btn btn-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Generate draft payrolls for this period?')">
                        <i class="bi bi-magic"></i> Generate
                    </button>
                </div>
            </form>
        @endif
    </x-adminlte-card>
@stop
