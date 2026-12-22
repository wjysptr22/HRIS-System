@extends('adminlte::page')

@section('title', 'Salary Rates')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Salary Rates</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Salary Rates</li>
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

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('salary-rates.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Salary Rate
        </a>
    </div>

    <x-adminlte-card title="Salary Rate List" icon="bi bi-cash-coin" theme="primary" body-class="p-0">
        @php
            $heads = ['#', 'Employee', 'Type', 'Base Salary', 'Overtime Rate', 'Effective From', 'Effective Until', 'Notes', 'Actions'];
            $config = ['order' => [[5, 'desc']]];
        @endphp

        <x-adminlte-datatable id="salary-rates-table" :heads="$heads" :config="$config" hoverable bordered striped head-theme="dark">
            @foreach ($salaryRates as $i => $rate)
                <tr>
                    <td>{{ $salaryRates->firstItem() + $i }}</td>
                    <td>{{ $rate->employee?->full_name ?? '—' }}</td>
                    <td>{{ ucfirst($rate->salary_type) }}</td>
                    <td class="text-end">Rp {{ number_format((float) $rate->base_salary, 0, ',', '.') }}</td>
                    <td class="text-end">Rp {{ number_format((float) $rate->overtime_rate, 0, ',', '.') }}</td>
                    <td>{{ $rate->effective_from?->format('d M Y') }}</td>
                    <td>{{ $rate->effective_until?->format('d M Y') ?? 'present' }}</td>
                    <td>{{ $rate->notes ?: '—' }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('salary-rates.edit', $rate) }}" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>
                        <form method="POST" action="{{ route('salary-rates.destroy', $rate) }}" class="d-inline" onsubmit="return confirm('Delete this salary rate?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-adminlte-datatable>

        <div class="p-2">
            {{ $salaryRates->links() }}
        </div>
    </x-adminlte-card>
@stop

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
