@extends('adminlte::page')

@section('title', 'Interview Sessions')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Interview Sessions</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Interview Sessions</li>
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

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $counts['total'] }}" text="Total Interview" icon="bi bi-calendar2-week" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $counts['scheduled'] }}" text="Scheduled" icon="bi bi-clock" theme="primary"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $counts['completed'] }}" text="Completed" icon="bi bi-check2-circle" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $counts['cancelled'] }}" text="Cancelled" icon="bi bi-x-circle" theme="danger"/>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('interview-sessions.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Interview
        </a>
    </div>

    <x-adminlte-card title="Interview List" icon="bi bi-people" theme="primary">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search candidate / position / interviewer" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach (['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'rescheduled' => 'Rescheduled'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Search</button>
            </div>
        </form>

        @php
            $statusTheme = ['scheduled' => 'primary', 'completed' => 'success', 'cancelled' => 'danger', 'rescheduled' => 'warning'];
        @endphp

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Candidate</th>
                        <th>Position</th>
                        <th>Interviewer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Result</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($interviews as $i => $interview)
                        <tr>
                            <td>{{ $interviews->firstItem() + $i }}</td>
                            <td>{{ $interview->candidate_name }}</td>
                            <td>{{ $interview->position_applied }}</td>
                            <td>{{ $interview->interviewer_name }}</td>
                            <td>{{ $interview->interview_date?->format('d M Y') }}</td>
                            <td>{{ substr((string) $interview->start_time, 0, 5) }}–{{ substr((string) $interview->end_time, 0, 5) }}</td>
                            <td>{{ ucfirst($interview->interview_type) }}</td>
                            <td><span class="badge text-bg-{{ $statusTheme[$interview->status] ?? 'secondary' }}">{{ ucfirst($interview->status) }}</span></td>
                            <td>{{ $interview->result ? ucfirst($interview->result) : '—' }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('interview-sessions.edit', $interview) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil-square"></i></a>
                                <form action="{{ route('interview-sessions.destroy', $interview) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this interview?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">No interview records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $interviews->links() }}
        </div>
    </x-adminlte-card>
@stop
