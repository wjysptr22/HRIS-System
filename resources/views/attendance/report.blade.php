@extends('adminlte::page')

@section('title', 'Rekap, Approval & Log Absensi')

@section('css')
<style>
    .hr-report-page .hr-card {
        border-radius: 0.6rem;
        box-shadow: 0 0.125rem 0.45rem rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }

    .hr-report-page .card-header {
        background-color: var(--bs-tertiary-bg);
        border-bottom-width: 1px;
        padding: 0.75rem 1.1rem;
    }

    .hr-report-page .card-title {
        font-weight: 600;
        letter-spacing: 0.01em;
    }

    .hr-report-page .table thead th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    .hr-report-page .btn {
        border-radius: 0.375rem;
    }

    .hr-report-page .form-control,
    .hr-report-page .form-select {
        border-radius: 0.375rem;
    }
</style>
@stop

@section('content')
<div class="container-fluid py-3 hr-report-page">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-2 border-bottom">
        <div>
            <h3 class="mb-0 fw-semibold">Rekap, Approval &amp; Log Absensi</h3>
            <div class="small text-muted">
                Periode: <span class="font-monospace">{{ $startDate }}</span> s/d <span class="font-monospace">{{ $endDate }}</span>
            </div>
        </div>
        <a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Absensi Karyawan
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    {{-- Filter Tanggal --}}
    <div class="card card-outline card-primary hr-card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('attendance.reports.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="start_date" class="form-label small fw-medium">Tanggal Mulai</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label small fw-medium">Tanggal Akhir</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Attendance Approvals --}}
    <div class="card card-outline card-warning hr-card mb-4">
        <div class="card-header">
            <h3 class="card-title mb-0">Attendance Approvals</h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pegawai</th>
                        <th>Shift</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingAttendances as $item)
                    <tr>
                        <td class="font-monospace">{{ $item->attendance_date?->format('Y-m-d') ?? $item->attendance_date }}</td>
                        <td>{{ optional($item->employee)->employee_number }} - {{ trim(optional($item->employee)->first_name . ' ' . optional($item->employee)->last_name) }}</td>
                        <td>{{ optional($item->shift)->name ?? '-' }}</td>
                        <td class="font-monospace">{{ $item->clock_in ? \Carbon\Carbon::parse($item->clock_in)->format('H:i:s') : '-' }}</td>
                        <td class="font-monospace">{{ $item->clock_out ? \Carbon\Carbon::parse($item->clock_out)->format('H:i:s') : '-' }}</td>
                        <td>{{ ucfirst((string) $item->status) }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                {{-- Tombol Approve langsung --}}
                                <form method="POST" action="{{ route('attendance.reports.approval', $item->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="approval_status" value="approved">
                                    @if(!empty($item->notes))
                                    <input type="hidden" name="notes" value="{{ $item->notes }}">
                                    @endif
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>

                                {{-- Tombol Reject langsung --}}
                                <form method="POST" action="{{ route('attendance.reports.approval', $item->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="approval_status" value="rejected">
                                    @if(!empty($item->notes))
                                    <input type="hidden" name="notes" value="{{ $item->notes }}">
                                    @endif
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>

                                {{-- Tombol buka Modal Edit (status, approval_status, clock_out_time, notes) --}}
                                <button
                                    type="button"
                                    class="btn btn-outline-primary btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editAttendanceModal{{ $item->id }}">
                                    Edit
                                </button>

                                <form
                                    method="POST"
                                    action="{{ route('attendance.reports.destroy', $item->id) }}"
                                    class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menghapus data absensi tanggal {{ substr((string) $item->attendance_date, 0, 10) }} milik {{ optional($item->employee)->employee_number ?? '-' }}?');"> @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        Delete
                                    </button>
                                </form>
                            </div>

                            {{-- Modal Edit Absensi --}}
                            <div class="modal fade" id="editAttendanceModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('attendance.reports.approval', $item->id) }}">
                                            @csrf
                                            @method('PATCH')

                                            <div class="modal-header">
                                                <h5 class="modal-title">
                                                    Edit Absensi - {{ optional($item->employee)->employee_number }}
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>

                                            <div class="modal-body text-start">
                                                <div class="mb-3">
                                                    <label class="form-label">Catatan Tersimpan (Notes)</label>
                                                    <div class="p-2 bg-body-tertiary text-body rounded border text-break">
                                                        {{ $item->notes ?: 'Belum ada catatan tersimpan.' }}
                                                    </div>
                                                </div>

                                                @php
                                                $logs = $item->logs ?? collect();
                                                $clockOutLog = $logs->first(fn ($log) => strtolower((string) $log->action) === 'clock_out' && filled($log->notes));
                                                $leaveLog = $logs->first(fn ($log) => strtolower((string) $log->action) === 'leave' && filled($log->notes));

                                                $currentStatus = strtolower((string) $item->status);
                                                $hasClockedOut = filled($item->clock_out);

                                                $isHalfDayCompleted = $currentStatus === 'half_day' && $hasClockedOut;
                                                $isLeave = $currentStatus === 'leave';

                                                $showReasonBox = ($isHalfDayCompleted && filled($clockOutLog?->notes))
                                                || ($isLeave && filled($leaveLog?->notes));

                                                $reasonLabel = $isLeave
                                                ? 'Alasan Pengajuan LEAVE (Catatan Pegawai)'
                                                : 'Alasan Pengajuan HALF-DAY (Catatan Pegawai)';

                                                $reasonText = $isLeave
                                                ? ($leaveLog?->notes ?? '-')
                                                : ($clockOutLog?->notes ?? '-');

                                                $logsCollection = $item->logs ?? collect();

                                                $isHalfDay = strtolower(trim((string) ($item->status ?? ''))) === 'half_day'
                                                || $logsCollection->contains(fn ($log) => strtolower(trim((string) ($log->action ?? ''))) === 'half_day');

                                                $clockInNote = $logsCollection
                                                ->where('action', 'clock_in')
                                                ->sortByDesc('timestamp')
                                                ->first()?->notes;

                                                $clockOutNote = $isHalfDay
                                                ? null
                                                : $logsCollection
                                                ->where('action', 'clock_out')
                                                ->sortByDesc('timestamp')
                                                ->first()?->notes;
                                                @endphp

                                                @if($showReasonBox)
                                                <div class="mb-3">
                                                    <label class="form-label">{{ $reasonLabel }}</label>
                                                    <div class="p-2 bg-body-tertiary text-body rounded border text-break">
                                                        {{ $reasonText }}
                                                    </div>
                                                    <div class="form-text">
                                                        Catatan pegawai dari <code>attendance_logs</code>, terpisah dari catatan HR.
                                                    </div>
                                                </div>
                                                @endif

                                                @if(filled($clockInNote) || filled($clockOutNote))
                                                <div class="mb-3">
                                                    <label class="form-label small text-muted mb-1">Catatan Clock In / Clock Out</label>

                                                    @if(filled($clockInNote))
                                                    <div class="py-2 px-3 mb-2 bg-body-tertiary text-body rounded border small text-break">
                                                        <span class="text-muted">Clock In:</span> {{ $clockInNote }}
                                                    </div>
                                                    @endif

                                                    @if(filled($clockOutNote))
                                                    <div class="py-2 px-3 bg-body-tertiary text-body rounded border small text-break">
                                                        <span class="text-muted">Clock Out:</span> {{ $clockOutNote }}
                                                    </div>
                                                    @endif
                                                </div>
                                                @endif

                                                {{-- Approval Status dikunci (tidak dapat diedit dari modal ini) --}}
                                                <div class="mb-3">
                                                    <label class="form-label">Approval Status</label>
                                                    <input type="hidden" name="approval_status" value="{{ $item->approval_status ?? 'pending' }}">
                                                    <select class="form-select" disabled>
                                                        <option value="pending" {{ ($item->approval_status ?? 'pending') === 'pending' ? 'selected' : '' }}>
                                                            Pending
                                                        </option>
                                                        <option value="approved" {{ ($item->approval_status ?? '') === 'approved' ? 'selected' : '' }}>
                                                            Approved
                                                        </option>
                                                        <option value="rejected" {{ ($item->approval_status ?? '') === 'rejected' ? 'selected' : '' }}>
                                                            Rejected
                                                        </option>
                                                    </select>
                                                    <div class="form-text">
                                                        Gunakan tombol Approve atau Reject di luar modal untuk mengubah approval status.
                                                    </div>
                                                </div>

                                                {{-- Bisa diedit --}}
                                                <div class="mb-3">
                                                    <label class="form-label">Status Kehadiran</label>
                                                    <select name="status" class="form-select">
                                                        <option value="">-- Otomatis / Biarkan --</option>
                                                        <option value="present" {{ $item->status === 'present' ? 'selected' : '' }}>Present</option>
                                                        <option value="late" {{ $item->status === 'late' ? 'selected' : '' }}>Late</option>
                                                        <option value="absent" {{ $item->status === 'absent' ? 'selected' : '' }}>Absent</option>
                                                        <option value="leave" {{ $item->status === 'leave' ? 'selected' : '' }}>Leave</option>
                                                        <option value="half_day" {{ $item->status === 'half_day' ? 'selected' : '' }}>Half Day</option>
                                                        <option value="incomplete" {{ $item->status === 'incomplete' ? 'selected' : '' }}>Incomplete</option>
                                                    </select>
                                                </div>

                                                {{-- Bisa diedit --}}
                                                <div class="mb-3">
                                                    <label class="form-label">Jam Clock Out Koreksi (HH:MM:SS)</label>
                                                    <input
                                                        type="time"
                                                        name="clock_out_time"
                                                        step="1"
                                                        class="form-control"
                                                        value="{{ $item->clock_out ? \Carbon\Carbon::parse($item->clock_out)->format('H:i:s') : '' }}">
                                                    <div class="form-text">
                                                        Diperlukan jika menyetujui baris incomplete yang belum memiliki jam clock out.
                                                    </div>
                                                </div>

                                                {{-- Bisa diedit --}}
                                                <div class="mb-0">
                                                    <label class="form-label">Catatan Baru / Pembaruan Notes</label>
                                                    <textarea
                                                        name="notes"
                                                        rows="2"
                                                        maxlength="1000"
                                                        class="form-control">{{ old('notes', $item->notes) }}</textarea>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Tidak ada absensi berstatus pending pada rentang tanggal ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Attendance Recap --}}
    <div class="card card-outline card-primary hr-card mb-4">
        <div class="card-header">
            <h3 class="card-title mb-0">Attendance Recap</h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Employee Number</th>
                        <th>Name</th>
                        <th class="text-center">Present</th>
                        <th class="text-center">Late</th>
                        <th class="text-center">Absent</th>
                        <th class="text-center">Leave</th>
                        <th class="text-center">Half Day</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">Logs</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recap as $row)
                    @php
                    $fullName = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
                    $rowLogs = $employeeLogs->get($row->employee_id, collect());
                    @endphp
                    <tr>
                        <td class="font-monospace">{{ $row->employee_number }}</td>
                        <td>{{ $fullName !== '' ? $fullName : '-' }}</td>
                        <td class="text-center">{{ $row->present_count ?? 0 }}</td>
                        <td class="text-center">{{ $row->late_count ?? 0 }}</td>
                        <td class="text-center">{{ $row->absent_count ?? 0 }}</td>
                        <td class="text-center">{{ $row->leave_count ?? 0 }}</td>
                        <td class="text-center">{{ $row->half_day_count ?? 0 }}</td>
                        <td class="text-center fw-semibold">{{ $row->total_records ?? 0 }}</td>
                        <td class="text-center">
                            <button
                                type="button"
                                class="btn btn-outline-secondary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#recapEmployeeLogsModal{{ $row->employee_id }}">
                                Logs ({{ $rowLogs->count() }} Attendances)
                            </button>

                            <div class="modal fade" id="recapEmployeeLogsModal{{ $row->employee_id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">
                                                Attendance Logs - {{ $row->employee_number }} ({{ $fullName !== '' ? $fullName : '-' }})
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body text-start p-0">
                                            <div class="px-3 py-2 small text-body-secondary border-bottom bg-body-tertiary">
                                                Periode: <span class="font-monospace">{{ $startDate }}</span> s/d <span class="font-monospace">{{ $endDate }}</span>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-striped table-hover align-middle mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Action</th>
                                                            <th>Timestamp</th>
                                                            <th>Shift</th>
                                                            <th>Status</th>
                                                            <th>Latitude</th>
                                                            <th>Longitude</th>
                                                            <th class="text-center">Notes</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($rowLogs as $log)
                                                        @php
                                                        $att = $log->attendance;
                                                        $lat = $log->latitude ?? optional($att)->latitude;
                                                        $lng = $log->longitude ?? optional($att)->longitude;
                                                        // $noteText = $log->notes ?: optional($att)->notes;
                                                        // <td class="text-break">{{ $noteText ?: '-' }}</td>
                                                        $hasLogNote = filled($log->notes);
                                                        $emp = $log->employee;
                                                        $att = $log->attendance;
                                                        $logName = trim((string) (($emp->first_name ?? '') . ' ' . ($emp->last_name ?? '')));
                                                        $displayName = $logName !== '' ? $logName : '-';
                                                        $formattedTime = $log->timestamp
                                                        ? \Carbon\Carbon::parse($log->timestamp)->format('Y-m-d H:i:s')
                                                        : '-';
                                                        $lat = $log->latitude ?? optional($att)->latitude;
                                                        $lng = $log->longitude ?? optional($att)->longitude;
                                                        $displayLat = ($lat !== null && $lat !== '') ? $lat : '-';
                                                        $displayLng = ($lng !== null && $lng !== '') ? $lng : '-';
                                                        $shiftName = $att?->shift?->name
                                                        ?? $att?->shift_name
                                                        ?? '-';
                                                        $attStatus = $att?->status ?? '-';
                                                        $statusLabel = $attStatus !== '-' ? strtoupper((string) $attStatus) : '-';
                                                        @endphp
                                                        <tr>
                                                            <td>{{ $log->action }}</td>
                                                            <td class="font-monospace">
                                                                {{ $log->timestamp ? \Carbon\Carbon::parse($log->timestamp)->format('Y-m-d H:i:s') : '-' }}
                                                            </td>
                                                            <td>{{ $shiftName }}</td>
                                                            <td>
                                                                @if($attStatus)
                                                                <span class="badge text-bg-secondary">{{ $statusLabel }}</span>
                                                                @else
                                                                <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                            <td class="font-monospace">{{ $lat !== null && $lat !== '' ? $lat : '-' }}</td>
                                                            <td class="font-monospace">{{ $lng !== null && $lng !== '' ? $lng : '-' }}</td>
                                                            <td>
                                                                @if($hasLogNote)
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-outline-secondary btn-sm btn-open-log-note"
                                                                    data-name="{{ $displayName }}"
                                                                    data-emp="{{ optional($emp)->employee_number ?? '-' }}"
                                                                    data-action="{{ $log->action }}"
                                                                    data-shift="{{ $shiftName }}"
                                                                    data-status="{{ $statusLabel }}"
                                                                    data-time="{{ $formattedTime }}"
                                                                    data-lat="{{ $displayLat }}"
                                                                    data-lng="{{ $displayLng }}"
                                                                    data-note="{{ $log->notes }}">
                                                                    Notes
                                                                </button>
                                                                @else
                                                                <span class="text-muted small">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted py-4">
                                                                Belum ada log absensi pada rentang tanggal ini.
                                                            </td>
                                                        </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data pegawai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Attendance Logs --}}
    <div class="card card-outline card-secondary hr-card">
        <div class="card-header">
            <h3 class="card-title mb-0">Attendance Logs</h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Employee Number</th>
                        <th>Name</th>
                        <th>Action</th>
                        <th>Timestamp</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                    $emp = $log->employee;
                    $att = $log->attendance;
                    $logName = trim((string) (($emp->first_name ?? '') . ' ' . ($emp->last_name ?? '')));
                    $lat = $log->latitude ?? optional($att)->latitude;
                    $lng = $log->longitude ?? optional($att)->longitude;
                    $displayLat = ($lat !== null && $lat !== '') ? $lat : '-';
                    $displayLng = ($lng !== null && $lng !== '') ? $lng : '-';
                    $formattedTime = $log->timestamp
                    ? \Carbon\Carbon::parse($log->timestamp)->format('Y-m-d H:i:s')
                    : '-';
                    @endphp
                    <tr>
                        <td class="font-monospace">{{ optional($emp)->employee_number ?? '-' }}</td>
                        <td>{{ $logName !== '' ? $logName : '-' }}</td>
                        <td>{{ $log->action }}</td>
                        <td class="font-monospace">{{ $formattedTime }}</td>
                        <td class="font-monospace">{{ $lat !== null && $lat !== '' ? $lat : '-' }}</td>
                        <td class="font-monospace">{{ $lng !== null && $lng !== '' ? $lng : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada log aktivitas absensi.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($logs, 'links'))
        <div class="card-footer clearfix">
            {{ $logs->links() }}
        </div>
        @endif
    </div>

</div>
<div class="modal fade" id="sharedLogNotesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sharedLogNoteTitle">Notes Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-start">
                <div class="mb-3 small">
                    <div><strong>Name:</strong> <span id="sharedLogNoteName">-</span></div>
                    <div class="font-monospace text-muted">
                        EMP: <strong id="sharedLogNoteEmp">-</strong> |
                        ACTION: <strong id="sharedLogNoteAction">-</strong>
                    </div>
                    <div class="font-monospace text-muted">
                        SHIFT: <strong id="sharedLogNoteShift">-</strong> |
                        STATUS: <strong id="sharedLogNoteStatus">-</strong>
                    </div>
                    <div class="font-monospace text-muted">
                        TIME: <strong id="sharedLogNoteTime">-</strong>
                    </div>
                    <div class="font-monospace text-muted">
                        LAT: <strong id="sharedLogNoteLat">-</strong> |
                        LNG: <strong id="sharedLogNoteLng">-</strong>
                    </div>
                </div>
                <div id="sharedLogNoteBody" class="p-3 bg-body-tertiary text-body rounded border text-break" style="white-space: pre-wrap;">-</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kembali</button>
            </div>
        </div>
    </div>
</div>
@stop
@section('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const targetModalEl = document.getElementById('sharedLogNotesModal');
        const targetModal = targetModalEl ? bootstrap.Modal.getOrCreateInstance(targetModalEl) : null;

        // Jika klik tombol X (.btn-close) di dalam modal catatan, jangan buka kembali modal sebelumnya
        targetModalEl?.querySelector('.btn-close')?.addEventListener('click', () => {
            targetModalEl._skipReturnOnClose = true;
        });

        // Saat sharedLogNotesModal ditutup:
        // - Jika lewat tombol X (_skipReturnOnClose = true), langsung kembali ke index
        // - Jika lewat tombol "Tutup" atau backdrop/ESC, buka kembali modal sebelumnya jika ada
        targetModalEl?.addEventListener('hidden.bs.modal', () => {
            const returnModalEl = targetModalEl._returnModalEl;
            const skipReturn = Boolean(targetModalEl._skipReturnOnClose);

            targetModalEl._returnModalEl = null;
            targetModalEl._skipReturnOnClose = false;

            if (!skipReturn && returnModalEl) {
                bootstrap.Modal.getOrCreateInstance(returnModalEl).show();
            }
        });

        document.addEventListener('click', (event) => {
            const btn = event.target.closest('.btn-open-log-note');
            if (!btn || !targetModalEl || !targetModal) return;

            targetModalEl._skipReturnOnClose = false;

            document.getElementById('sharedLogNoteTitle').textContent = `Notes Log — ${btn.dataset.name || '-'}`;
            document.getElementById('sharedLogNoteName').textContent = btn.dataset.name || '-';
            document.getElementById('sharedLogNoteEmp').textContent = btn.dataset.emp || '-';
            document.getElementById('sharedLogNoteAction').textContent = btn.dataset.action || '-';
            document.getElementById('sharedLogNoteShift').textContent = btn.dataset.shift || '-';
            document.getElementById('sharedLogNoteStatus').textContent = btn.dataset.status || '-';
            document.getElementById('sharedLogNoteTime').textContent = btn.dataset.time || '-';
            document.getElementById('sharedLogNoteLat').textContent = btn.dataset.lat || '-';
            document.getElementById('sharedLogNoteLng').textContent = btn.dataset.lng || '-';
            document.getElementById('sharedLogNoteBody').textContent = btn.dataset.note || '-';

            const parentModalEl = btn.closest('.modal');
            targetModalEl._returnModalEl = parentModalEl || null;

            if (parentModalEl) {
                const parentModal = bootstrap.Modal.getOrCreateInstance(parentModalEl);
                parentModalEl.addEventListener('hidden.bs.modal', () => {
                    targetModal.show();
                }, {
                    once: true
                });
                parentModal.hide();
            } else {
                targetModal.show();
            }
        });
    });
</script>
@stop