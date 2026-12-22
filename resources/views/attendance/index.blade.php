@extends('adminlte::page')

@section('title', 'Absensi Karyawan')

@section('css')
<style>
    .att-modern-wrap {
        --att-surface: var(--bs-body-bg);
        --att-soft: var(--bs-tertiary-bg);
        --att-border: var(--bs-border-color);
    }

    .att-hero-bar {
        background: linear-gradient(135deg, rgba(13, 110, 253, 0.08), rgba(13, 202, 240, 0.08));
        border: 1px solid var(--att-border);
        border-radius: 0.85rem;
        padding: 1.15rem 1.35rem;
    }

    .att-panel {
        background: var(--att-surface);
        border: 1px solid var(--att-border);
        border-radius: 0.85rem;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }

    .att-panel-header {
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid var(--att-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .att-modern-wrap .table thead th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--bs-secondary-color);
        background: var(--att-soft);
        white-space: nowrap;
    }
</style>
@stop

@section('content')
<div class="att-modern-wrap py-3">
    <div class="container-fluid">

        {{-- Header & Navigasi --}}
        <div class="att-hero-bar d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="small text-primary fw-semibold mb-1">
                    <i class="bi bi-clock-history me-1"></i> Portal Kehadiran Pegawai
                </div>
                <h3 class="mb-0 fw-bold">Absensi Karyawan</h3>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if(in_array(optional(optional(auth()->user())->role)->name, ['admin', 'payroll'], true))
                <a href="{{ route('attendance.reports.index') }}" class="btn btn-primary btn-sm px-3">
                    <i class="bi bi-clipboard-check me-1"></i> Buka Rekap & Approval HR
                </a>
                @endif
            </div>
        </div>

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @unless($hasEmployeeProfile)
        <div class="alert alert-warning border-0 shadow-sm" role="alert">
            Akun Anda belum terhubung dengan data pegawai (<code>employee_id</code>). Hubungi Admin atau HR untuk menghubungkan profil pegawai.
        </div>
        @else

        @include('attendance._clock-panel')

        {{-- Panel Riwayat Absensi Saya --}}
        <div class="att-panel">
            <div class="att-panel-header">
                <h5 class="mb-0 fw-semibold">Riwayat Absensi Saya</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Tanggal</th>
                            <th>Shift</th>
                            <th>Clock In</th>
                            <th>Clock Out</th>
                            <th class="text-center">Total Kerja (Menit)</th>
                            <th class="text-center">Lembur (Menit)</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Approval</th>
                            <th class="text-center">Notes HR</th>
                            <th class="text-center pe-3">Notes Employee</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $row)
                        @php
                        $dateFormatted = $row->attendance_date instanceof \Carbon\CarbonInterface
                        ? $row->attendance_date->format('Y-m-d')
                        : (string) $row->attendance_date;

                        $logs = $row->logs ?? collect();
                        $clockInLog = $logs->first(fn ($log) => strtolower((string) $log->action) === 'clock_in');
                        $clockOutLog = $logs->first(fn ($log) => strtolower((string) $log->action) === 'clock_out');
                        $leaveLog = $logs->first(fn ($log) => strtolower((string) $log->action) === 'leave');

                        $hasHrNotes = filled($row->notes);
                        $hasEmployeeNotes = filled($clockInLog?->notes) || filled($clockOutLog?->notes) || filled($leaveLog?->notes);
                        @endphp
                        <tr>
                            <td class="ps-3 font-monospace">{{ $dateFormatted }}</td>
                            <td>{{ optional($row->shift)->name ?? '-' }}</td>
                            <td class="font-monospace">{{ $row->clock_in ? \Carbon\Carbon::parse($row->clock_in)->format('H:i:s') : '-' }}</td>
                            <td class="font-monospace">{{ $row->clock_out ? \Carbon\Carbon::parse($row->clock_out)->format('H:i:s') : '-' }}</td>
                            <td class="text-center">{{ $row->total_work_minutes }}</td>
                            <td class="text-center">{{ $row->overtime_minutes }}</td>
                            <td class="text-center">{{ ucfirst((string) $row->status) }}</td>
                            <td class="text-center">{{ ucfirst((string) ($row->approval_status ?? '-')) }}</td>

                            <td class="text-center">
                                @if($hasHrNotes)
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#hrNotesModal{{ $row->id }}">
                                    Notes HR
                                </button>

                                <div class="modal fade" id="hrNotesModal{{ $row->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Notes HR ({{ $dateFormatted }})</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                <p class="mb-2 small text-muted">
                                                    Status: <strong>{{ strtoupper((string) $row->status) }}</strong> |
                                                    Approval: <strong>{{ strtoupper((string) ($row->approval_status ?? '-')) }}</strong>
                                                </p>
                                                <div class="p-3 bg-body-tertiary text-body rounded border text-break">
                                                    {{ $row->notes }}
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @else
                                <span class="text-muted small">-</span>
                                @endif
                            </td>

                            <td class="text-center pe-3">
                                @if($hasEmployeeNotes)
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#empNotesModal{{ $row->id }}">
                                    Notes Employee
                                </button>

                                @php
                                $record = $row ?? $item ?? null;
                                $logsCollection = $record?->logs ?? collect();
                                $isHalfDay = strtolower(trim((string) ($record?->status ?? ''))) === 'half_day'
                                || $logsCollection->contains(fn ($log) => strtolower(trim((string) ($log->action ?? ''))) === 'half_day');
                                $secondTitle = $isHalfDay ? 'Half Day' : 'Clock Out';
                                $candidateSecondNote = $isHalfDay
                                ? (filled($leaveLog?->notes) ? $leaveLog->notes : $clockOutLog?->notes)
                                : $clockOutLog?->notes;
                                $secondNote = filled($candidateSecondNote) ? $candidateSecondNote : '-';
                                @endphp

                                <div class="modal fade" id="empNotesModal{{ $row->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Notes Employee ({{ $dateFormatted }})</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                <div class="mb-3">
                                                    <div class="fw-semibold small mb-1">Clock In</div>
                                                    <div class="p-3 bg-body-tertiary text-body rounded border text-break">
                                                        {{ filled($clockInLog?->notes) ? $clockInLog->notes : '-' }}
                                                    </div>
                                                </div>

                                                <div class="{{ filled($leaveLog?->notes) ? 'mb-3' : '' }}">
                                                    <div class="fw-semibold small mb-1">{{ $secondTitle }}</div>
                                                    <div class="p-3 bg-body-tertiary text-body rounded border text-break">
                                                        {{ $secondNote }}
                                                    </div>
                                                </div>

                                                @if(filled($leaveLog?->notes))
                                                <div>
                                                    <div class="fw-semibold small mb-1">Leave</div>
                                                    <div class="p-3 bg-body-tertiary text-body rounded border text-break">
                                                        {{ $leaveLog->notes }}
                                                    </div>
                                                </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @else
                                <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Belum ada data riwayat absensi.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($history, 'links'))
            <div class="card-footer clearfix border-top">
                {{ $history->links() }}
            </div>
            @endif
        </div>
        @endunless

    </div>
</div>
@stop
