@extends('adminlte::page')

@section('title', 'All Activity Logs')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">All Activity Logs</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Activity Logs</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="All Account Activity" icon="bi bi-clock-history" theme="primary">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="user_id" class="form-select">
                    <option value="">All users</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->username }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="activity" class="form-select">
                    <option value="">All activities</option>
                    @foreach ($activityTypes as $type)
                        <option value="{{ $type }}" @selected(request('activity') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search user / description / IP" value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Activity</th>
                        <th>Description</th>
                        <th>Device</th>
                        <th>IP Address</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $i => $activity)
                        <tr>
                            <td>{{ $activities->firstItem() + $i }}</td>
                            <td>
                                @if ($activity->user)
                                    <strong>{{ $activity->user->username }}</strong>
                                    <br><small class="text-muted">{{ $activity->user->email }}</small>
                                @else
                                    <span class="text-muted">Deleted user</span>
                                @endif
                            </td>
                            <td><span class="badge text-bg-secondary">{{ $activity->activity }}</span></td>
                            <td>{{ $activity->description ?? '-' }}</td>
                            <td class="text-truncate" style="max-width: 240px;">{{ $activity->user_agent ?? 'Unknown' }}</td>
                            <td>{{ $activity->ip_address ?? '-' }}</td>
                            <td>{{ $activity->created_at?->format('d M Y, H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">No activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $activities->links() }}
        </div>
    </x-adminlte-card>
@stop
