{{-- Reusable Clock-In / Clock-Out panel. Expects: $shifts, $todayAttendances, $halfDayBufferNotes --}}
<style>
    .att-modern-wrap {
        --att-surface: var(--bs-body-bg);
        --att-soft: var(--bs-tertiary-bg);
        --att-border: var(--bs-border-color);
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
    .att-gps-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.65rem;
        padding: 0.7rem 0.95rem;
        border-radius: 0.65rem;
        background: var(--att-soft);
        border: 1px dashed var(--att-border);
        font-size: 0.875rem;
    }
    .att-shift-tile {
        border: 1px solid var(--att-border);
        border-radius: 0.75rem;
        padding: 1.1rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: var(--att-surface);
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .att-shift-tile:hover {
        transform: translateY(-2px);
        border-color: rgba(13, 110, 253, 0.4);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .att-time-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.6rem;
        margin: 0.85rem 0 1rem;
    }
    .att-time-box {
        background: var(--att-soft);
        border-radius: 0.55rem;
        padding: 0.55rem 0.7rem;
    }
    .att-time-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--bs-secondary-color);
        display: block;
    }
    .att-time-val {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 600;
        font-size: 0.92rem;
    }
</style>

<div class="att-modern-wrap">
    <div class="att-panel mb-4">
        <div class="att-panel-header">
            <div>
                <h5 class="mb-0 fw-semibold">Aksi Clock-In / Clock-Out Hari Ini</h5>
                <small class="text-muted">{{ now()->format('d M Y') }}</small>
            </div>
        </div>
        <div class="p-3 p-md-4">
            <div class="att-gps-strip mb-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-geo-alt-fill text-primary fs-5"></i>
                    <div id="geo-status" class="text-muted mb-0">Mendeteksi lokasi GPS...</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 small font-monospace">
                    <span class="badge text-bg-secondary" id="geo-badge">GPS</span>
                    <span>Latitude: <strong id="geo-lat">-</strong></span>
                    <span class="text-muted">|</span>
                    <span>Longitude: <strong id="geo-lng">-</strong></span>
                </div>
            </div>

            <div class="row g-3">
                <div id="halfday-action-alert" class="alert alert-danger alert-dismissible fade d-none mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span id="halfday-action-alert-text"></span>
                    <button type="button" class="btn-close" id="halfday-action-alert-close" aria-label="Close"></button>
                </div>
                @php
                    $isPastHalfDayCutoff = now()->format('H:i:s') > '13:15:00';
                    $halfDayShift = $shifts->first(fn ($shift) => ($todayAttendances->get($shift->id)->status ?? null) === 'half_day');
                    $activeHalfDayNote = $halfDayShift
                        ? ($halfDayBufferNotes[$halfDayShift->id] ?? null)
                        : collect($halfDayBufferNotes ?? [])->first(fn ($note) => filled($note));
                    $initialNotesValue = old('notes', $activeHalfDayNote ?? '');
                @endphp

                @forelse($shifts as $shift)
                    @php
                        $todayAtt = $todayAttendances->get($shift->id);
                        $hasClockedIn = $todayAtt && $todayAtt->clock_in !== null;
                        $hasClockedOut = $todayAtt && $todayAtt->clock_out !== null;
                        $isLeave = ($todayAtt->status ?? null) === 'leave';
                        $isHalfDay = ($todayAtt->status ?? null) === 'half_day';
                        $isHalfDayInitiated = $isHalfDay && ! $hasClockedOut;
                    @endphp
                    <div class="col-md-6">
                        <div class="att-shift-tile">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <h6 class="fw-bold mb-1">{{ $shift->name }}</h6>
                                        <div class="small text-muted">
                                            Jadwal: {{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }}
                                            (Toleransi: {{ $shift->late_tolerance_minutes }} mnt)
                                        </div>
                                    </div>
                                    @if($todayAtt)
                                        <span class="badge rounded-pill text-bg-info px-2 py-1">{{ strtoupper($todayAtt->status) }}</span>
                                    @else
                                        <span class="badge rounded-pill text-bg-secondary px-2 py-1">BELUM ABSEN</span>
                                    @endif
                                </div>

                                <div class="att-time-grid">
                                    <div class="att-time-box">
                                        <span class="att-time-label">Clock In</span>
                                        <span class="att-time-val">{{ $hasClockedIn ? \Carbon\Carbon::parse($todayAtt->clock_in)->format('H:i:s') : '-' }}</span>
                                    </div>
                                    <div class="att-time-box">
                                        <span class="att-time-label">Clock Out</span>
                                        <span class="att-time-val">{{ $hasClockedOut ? \Carbon\Carbon::parse($todayAtt->clock_out)->format('H:i:s') : '-' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div>
                                @if($isHalfDayInitiated)
                                    <div id="half-day-clockout-reminder-{{ $shift->id }}" class="alert alert-warning py-2 px-3 small mb-3" role="alert">
                                        <i class="bi bi-alarm me-1"></i>
                                        <strong>Pengingat Clock-Out Half-Day:</strong> Tekan <strong>Clock Out</strong> pada rentang pukul
                                        <strong>12:00:00 – 13:15:00</strong>. Sebelum <strong>12:00:00</strong> atau lewat dari <strong>13:15:00</strong> akan ditolak sistem.
                                    </div>
                                @endif

                                <div class="d-flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('attendance.clock-in') }}" class="attendance-form">
                                        @csrf
                                        <input type="hidden" name="shift_id" value="{{ $shift->id }}">
                                        <input type="hidden" name="latitude" class="lat-input">
                                        <input type="hidden" name="longitude" class="lng-input">
                                        <input type="hidden" name="notes" class="notes-input" value="{{ $initialNotesValue }}">
                                        <button type="submit" class="btn btn-success btn-sm px-3" {{ ($hasClockedIn || $isLeave) ? 'disabled' : '' }}>
                                            <i class="bi bi-box-arrow-in-right me-1"></i> Clock In
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('attendance.clock-out') }}" class="attendance-form">
                                        @csrf
                                        <input type="hidden" name="shift_id" value="{{ $shift->id }}">
                                        <input type="hidden" name="latitude" class="lat-input">
                                        <input type="hidden" name="longitude" class="lng-input">
                                        <input type="hidden" name="notes" class="notes-input" value="{{ $initialNotesValue }}">
                                        <button type="submit" class="btn btn-danger btn-sm px-3" {{ (! $hasClockedIn || $hasClockedOut || $isLeave) ? 'disabled' : '' }}>
                                            <i class="bi bi-box-arrow-left me-1"></i> Clock Out
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('attendance.half-day') }}" class="attendance-form" data-has-clock-in="{{ $hasClockedIn ? '1' : '0' }}">
                                        @csrf
                                        <input type="hidden" name="shift_id" value="{{ $shift->id }}">
                                        <input type="hidden" name="latitude" class="lat-input">
                                        <input type="hidden" name="longitude" class="lng-input">
                                        <input type="hidden" name="notes" class="notes-input" value="{{ $initialNotesValue }}">
                                        <button type="submit" class="btn btn-warning btn-sm px-3" {{ ($hasClockedOut || $isLeave || $isHalfDay || $isPastHalfDayCutoff) ? 'disabled' : '' }}>
                                            <i class="bi bi-clock-history me-1"></i> Half-Day
                                        </button>
                                    </form>
                                </div>

                                <div class="small text-muted mt-2">
                                    <i class="bi bi-info-circle me-1"></i>
                                    <strong>HALF-DAY</strong> diisi/disimpan saat Clock Out; <em>clock-out</em> valid pukul <strong>12:00:00 – 13:15:00</strong>.
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <p class="text-muted mb-0">Belum ada shift kerja aktif.</p>
                    </div>
                @endforelse

                <div class="col-md-6">
                    <div class="att-shift-tile">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <h6 class="fw-bold mb-1">Catatan Pegawai</h6>
                                    <div class="small text-muted">
                                        Keterangan tambahan saat absen (Opsional) atau wajib saat LEAVE / HALF-DAY
                                    </div>
                                </div>
                                <span class="badge rounded-pill text-bg-light border text-secondary px-2 py-1">NOTES</span>
                            </div>

                            <div class="att-time-box mt-3 mb-3">
                                <label for="employee-notes-input" class="att-time-label mb-1">Isi Catatan</label>
                                <textarea id="employee-notes-input" rows="3" maxlength="1000"
                                    class="form-control form-control-sm bg-body @error('notes') is-invalid @enderror"
                                    placeholder="Contoh: Dinas lapangan / WFH / Alasan LEAVE atau HALF-DAY...">{{ $initialNotesValue }}</textarea>
                                <div id="leave-notes-error" class="invalid-feedback d-none">
                                    Catatan wajib diisi (minimal 3 karakter) sebelum menekan tombol LEAVE atau HALF-DAY.
                                </div>
                                @error('notes')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="small text-muted">
                                Otomatis ikut terkirim saat klik <strong>Clock In</strong> dan <strong>Clock Out</strong>; wajib diisi untuk <strong>LEAVE</strong> dan <strong>HALF-DAY</strong>.
                            </div>
                            <button type="button" id="btn-mark-leave" class="btn btn-warning text-dark btn-sm fw-semibold px-3">
                                LEAVE
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <form id="form-mark-leave" action="{{ route('attendance.leave') }}" method="POST" class="d-none">
                @csrf
                <input type="hidden" name="shift_id" id="leave-shift-id" value="{{ $shifts->first()?->id ?? '' }}">
                <input type="hidden" name="latitude" id="leave-latitude" class="lat-input">
                <input type="hidden" name="longitude" id="leave-longitude" class="lng-input">
                <input type="hidden" name="notes" id="leave-notes-hidden">
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const geoStatus = document.getElementById('geo-status');
        const geoBadge = document.getElementById('geo-badge');
        const geoLat = document.getElementById('geo-lat');
        const geoLng = document.getElementById('geo-lng');
        const latInputs = document.querySelectorAll('.lat-input');
        const lngInputs = document.querySelectorAll('.lng-input');
        const btnMarkLeave = document.getElementById('btn-mark-leave');
        const formMarkLeave = document.getElementById('form-mark-leave');
        const halfDayAlert = document.getElementById('halfday-action-alert');
        const halfDayAlertText = document.getElementById('halfday-action-alert-text');
        const halfDayAlertClose = document.getElementById('halfday-action-alert-close');
        const leaveNotesError = document.getElementById('leave-notes-error');
        const leaveNotesHidden = document.getElementById('leave-notes-hidden');
        const leaveShiftId = document.getElementById('leave-shift-id');
        const leaveLat = document.getElementById('leave-latitude');
        const leaveLng = document.getElementById('leave-longitude');
        const notesSource = document.getElementById('employee-notes-input');
        const notesInputs = document.querySelectorAll('.notes-input');

        const setCoordsDisplay = (latText, lngText, badgeClass, badgeLabel) => {
            if (geoLat) geoLat.textContent = latText;
            if (geoLng) geoLng.textContent = lngText;
            if (geoBadge) {
                geoBadge.className = `badge ${badgeClass}`;
                geoBadge.textContent = badgeLabel;
            }
        };

        const clearHalfDayAlert = () => {
            halfDayAlert?.classList.add('d-none');
            halfDayAlert?.classList.remove('show');
            if (halfDayAlertText) halfDayAlertText.textContent = '';
        };

        const showHalfDayAlert = (message) => {
            if (!halfDayAlert || !halfDayAlertText) return;
            halfDayAlertText.textContent = message;
            halfDayAlert.classList.remove('d-none');
            halfDayAlert.classList.add('show');
            halfDayAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        const syncNotes = () => {
            const val = notesSource ? notesSource.value : '';
            notesInputs.forEach(el => { el.value = val; });
        };

        const clearNotesValidation = () => {
            notesSource?.classList.remove('is-invalid');
            leaveNotesError?.classList.add('d-none');
        };

        const showNotesValidation = (message) => {
            notesSource?.classList.add('is-invalid');
            if (leaveNotesError) {
                leaveNotesError.textContent = message;
                leaveNotesError.classList.remove('d-none');
            }
            notesSource?.focus();
        };

        if (!navigator.geolocation) {
            setCoordsDisplay('-', '-', 'text-bg-warning text-dark', 'NO GPS');
            if (geoStatus) geoStatus.textContent = 'Browser tidak mendukung Geolocation. Absensi tetap dapat dilakukan.';
        } else {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude.toFixed(7);
                    const lng = pos.coords.longitude.toFixed(7);
                    latInputs.forEach(el => el.value = lat);
                    lngInputs.forEach(el => el.value = lng);
                    setCoordsDisplay(lat, lng, 'text-bg-success', 'GPS AKTIF');
                    if (geoStatus) geoStatus.textContent = 'Lokasi terdeteksi.';
                },
                () => {
                    setCoordsDisplay('-', '-', 'text-bg-danger', 'GPS OFF');
                    if (geoStatus) geoStatus.textContent = 'Lokasi tidak diizinkan atau tidak tersedia. Absensi tetap dapat dilakukan.';
                }, { enableHighAccuracy: true, timeout: 8000 }
            );
        }

        halfDayAlertClose?.addEventListener('click', () => { clearHalfDayAlert(); });

        syncNotes();

        notesSource?.addEventListener('input', () => {
            syncNotes();
            const cleanVal = (notesSource.value || '').trim();
            if (cleanVal.length >= 3) {
                clearNotesValidation();
                clearHalfDayAlert();
            }
        });

        document.querySelectorAll('.attendance-form').forEach(form => {
            form.addEventListener('submit', (event) => {
                syncNotes();
                const actionUrl = form.getAttribute('action') || '';
                const isHalfDayForm = actionUrl.includes('half-day');
                const cleanNotes = (notesSource?.value || '').trim();

                if (isHalfDayForm) {
                    const hasClockedIn = form.dataset.hasClockIn === '1';
                    if (!hasClockedIn) {
                        event.preventDefault();
                        clearNotesValidation();
                        showHalfDayAlert('Anda harus melakukan Clock In terlebih dahulu sebelum mengajukan HALF-DAY.');
                        return;
                    }
                    if (cleanNotes.length < 3) {
                        event.preventDefault();
                        clearHalfDayAlert();
                        showNotesValidation('Catatan wajib diisi (minimal 3 karakter) saat mengajukan HALF-DAY.');
                        return;
                    }
                    clearHalfDayAlert();
                    clearNotesValidation();
                }

                const notesInput = form.querySelector('.notes-input');
                if (notesInput) { notesInput.value = cleanNotes; }
            });
        });

        btnMarkLeave?.addEventListener('click', () => {
            syncNotes();
            const cleanNotes = (notesSource?.value || '').trim();
            if (cleanNotes.length < 3) {
                clearHalfDayAlert();
                showNotesValidation('Catatan wajib diisi (minimal 3 karakter) sebelum menekan tombol LEAVE.');
                return;
            }
            clearNotesValidation();
            clearHalfDayAlert();
            if (leaveNotesHidden) leaveNotesHidden.value = cleanNotes;

            const firstLat = document.querySelector('.lat-input:not(#leave-latitude)');
            const firstLng = document.querySelector('.lng-input:not(#leave-longitude)');
            if (leaveLat && firstLat?.value) leaveLat.value = firstLat.value;
            if (leaveLng && firstLng?.value) leaveLng.value = firstLng.value;

            const firstShift = document.querySelector('.attendance-form input[name="shift_id"]');
            if (leaveShiftId && firstShift?.value) leaveShiftId.value = firstShift.value;

            formMarkLeave?.submit();
        });
    });
</script>
