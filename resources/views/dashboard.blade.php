@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Dashboard</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Dashboard</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box
                title="Rp {{ number_format($monthlySalary, 0, ',', '.') }}"
                text="{{ now()->translatedFormat('F Y') }} payroll"
                icon="bi bi-cash-stack"
                theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box
                title="Rp {{ number_format($yearlySalary, 0, ',', '.') }}"
                text="{{ now()->year }} total payroll"
                icon="bi bi-calendar-check"
                theme="primary"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box
                title="{{ $presentToday }} / {{ $totalEmployees }}"
                text="Present today"
                icon="bi bi-person-check"
                theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box
                title="{{ $absentToday }}"
                text="Absent today"
                icon="bi bi-person-dash"
                theme="danger"/>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <x-adminlte-card title="Attendance — Last 7 Days" icon="bi bi-bar-chart" theme="primary" body-class="pt-3">
                @if ($attendanceChart->isEmpty())
                    <p class="text-muted mb-0">No attendance recorded yet.</p>
                @else
                    <div class="position-relative" style="height: 260px;">
                        <canvas id="attendance-chart"></canvas>
                    </div>
                @endif
            </x-adminlte-card>
        </div>

        <div class="col-lg-6">
            <x-adminlte-card title="Payroll — {{ now()->year }}" icon="bi bi-graph-up" theme="primary" body-class="pt-3">
                @if ($salaryChart->isEmpty())
                    <p class="text-muted mb-0">No approved payroll for {{ now()->year }} yet.</p>
                @else
                    <div class="position-relative" style="height: 260px;">
                        <canvas id="salary-chart"></canvas>
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <x-adminlte-card title="Employees" icon="bi bi-people" theme="secondary">
                <p class="d-flex justify-content-between mb-2">
                    <span>Active employees</span>
                    <strong>{{ $totalEmployees }}</strong>
                </p>
                <p class="d-flex justify-content-between mb-2">
                    <span>Departments</span>
                    <strong>{{ $totalDepartments }}</strong>
                </p>
                <p class="d-flex justify-content-between mb-0">
                    <span>Attendance rate today</span>
                    <strong>{{ $totalEmployees > 0 ? round($presentToday / $totalEmployees * 100) : 0 }}%</strong>
                </p>
            </x-adminlte-card>
        </div>
        <div class="col-lg-6">
            <x-adminlte-card title="Quick Links" icon="bi bi-lightning" theme="secondary">
                <a href="{{ route('employees.index') }}" class="btn btn-outline-primary btn-sm mb-2">
                    <i class="bi bi-people"></i> Employees
                </a>
                <a href="{{ route('departments.index') }}" class="btn btn-outline-primary btn-sm mb-2">
                    <i class="bi bi-diagram-3"></i> Departments
                </a>
                <a href="{{ route('attendance.index') }}" class="btn btn-outline-primary btn-sm mb-2">
                    <i class="bi bi-clock-history"></i> Attendance
                </a>
                <a href="{{ route('payroll.index') }}" class="btn btn-outline-primary btn-sm mb-2">
                    <i class="bi bi-cash-stack"></i> Payroll
                </a>
            </x-adminlte-card>
        </div>
    </div>
@stop

@section('plugins.Chartjs', true)

@section('js')
    @if ($attendanceChart->isNotEmpty())
        <script>
            new Chart(document.getElementById('attendance-chart'), {
                type: 'bar',
                data: {
                    labels: @json($attendanceChart->keys()->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d M'))),
                    datasets: [{
                        label: 'Employees present',
                        data: @json($attendanceChart->values()),
                        backgroundColor: 'rgba(13,110,253,.7)',
                        borderRadius: 4,
                    }],
                },
                options: { maintainAspectRatio: false, responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
            });
        </script>
    @endif

    @if ($salaryChart->isNotEmpty())
        <script>
            new Chart(document.getElementById('salary-chart'), {
                type: 'line',
                data: {
                    labels: @json($salaryChart->keys()->map(fn ($m) => \Carbon\Carbon::parse($m.'-01')->format('M Y'))),
                    datasets: [{
                        label: 'Net salary paid',
                        data: @json($salaryChart->values()),
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25,135,84,.15)',
                        fill: true,
                        tension: .3,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    responsive: true,
                    scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } } },
                },
            });
        </script>
    @endif
@stop
