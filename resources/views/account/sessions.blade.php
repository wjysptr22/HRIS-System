@extends('adminlte::page')

@section('title', 'Login Sessions')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Login Sessions</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('profile.show') }}">My Profile</a></li>
                <li class="breadcrumb-item active">Sessions</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->has('session'))
        <div class="alert alert-danger">{{ $errors->first('session') }}</div>
    @endif

    <x-adminlte-card title="Active Sessions" icon="bi bi-hdd-network" theme="primary" body-class="p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Device / Browser</th>
                        <th>IP Address</th>
                        <th>Last Activity</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $session)
                        @php
                            $agent = $session->user_agent ?? '';
                            $browser = match (true) {
                                str_contains($agent, 'Edg/') => 'Microsoft Edge',
                                str_contains($agent, 'Chrome/') => 'Google Chrome',
                                str_contains($agent, 'Firefox/') => 'Mozilla Firefox',
                                str_contains($agent, 'Safari/') => 'Safari',
                                default => 'Unknown browser',
                            };
                            $device = match (true) {
                                str_contains($agent, 'Windows') => 'Windows',
                                str_contains($agent, 'Android') => 'Android',
                                str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
                                str_contains($agent, 'Macintosh') => 'Mac',
                                str_contains($agent, 'Linux') => 'Linux',
                                default => 'Unknown device',
                            };
                            $isCurrent = $session->id === $currentSessionId;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $device }}</strong><br><small>{{ $browser }}</small></td>
                            <td>{{ $session->ip_address ?? '-' }}</td>
                            <td>{{ date('d M Y, H:i', $session->last_activity) }}</td>
                            <td>
                                @if ($isCurrent)
                                    <span class="badge text-bg-success">This session</span>
                                @else
                                    <span class="badge text-bg-warning">Other session</span>
                                @endif
                            </td>
                            <td>
                                @if ($isCurrent)
                                    <button class="btn btn-secondary btn-sm" disabled>Current</button>
                                @else
                                    <form action="{{ route('account.sessions.destroy', $session->id) }}" method="POST" onsubmit="return confirm('End this session?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">End session</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No active sessions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-adminlte-card>
@stop
