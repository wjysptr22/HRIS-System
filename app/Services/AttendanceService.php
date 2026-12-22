<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttendanceService
{
    public function clockIn(
        int $employeeId,
        int $shiftId,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $notes = null
    ): Attendance {
        return DB::transaction(function () use ($employeeId, $shiftId, $latitude, $longitude, $notes) {
            $now = Carbon::now();
            $today = $now->toDateString();

            $shift = WorkShift::where('id', $shiftId)
                ->where('is_active', true)
                ->firstOrFail();

            $attendance = Attendance::where('employee_id', $employeeId)
                ->where('shift_id', $shift->id)
                ->whereDate('attendance_date', $today)
                ->lockForUpdate()
                ->first();

            if ($attendance && $attendance->status === 'leave') {
                throw new RuntimeException('Absensi hari ini sudah tercatat sebagai LEAVE.');
            }

            if ($attendance && $attendance->clock_in !== null) {
                throw new RuntimeException('Anda sudah melakukan clock-in untuk shift ini hari ini.');
            }

            $scheduledStart = Carbon::parse($today.' '.$shift->start_time, $now->getTimezone());
            $lateThreshold = $scheduledStart->copy()->addMinutes((int) $shift->late_tolerance_minutes);
            $status = $now->greaterThan($lateThreshold) ? 'late' : 'present';
            $cleanNotes = filled($notes) ? trim($notes) : null;

            if (! $attendance) {
                $attendance = Attendance::create([
                    'employee_id' => $employeeId,
                    'shift_id' => $shift->id,
                    'attendance_date' => $today,
                    'clock_in' => $now,
                    'clock_out' => null,
                    'total_work_minutes' => 0,
                    'overtime_minutes' => 0,
                    'status' => $status,
                    'approval_status' => 'pending',
                ]);
            } else {
                $updateData = [
                    'clock_in' => $now,
                ];

                if ($attendance->status !== 'half_day') {
                    $updateData['status'] = $status;
                }

                if ($cleanNotes !== null) {
                    $updateData['notes'] = $cleanNotes;
                }

                $attendance->update($updateData);
            }

            AttendanceLog::create([
                'attendance_id' => $attendance->id,
                'employee_id' => $employeeId,
                'action' => 'clock_in',
                'timestamp' => $now,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'notes' => $cleanNotes,
            ]);

            return $attendance->fresh(['shift', 'logs']);
        });
    }

    public function clockOut(
        int $employeeId,
        int $shiftId,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $notes = null
    ): Attendance {
        return DB::transaction(function () use ($employeeId, $shiftId, $latitude, $longitude, $notes) {
            $clockOutTime = Carbon::now();
            $today = $clockOutTime->toDateString();

            $attendance = Attendance::with('shift')
                ->where('employee_id', $employeeId)
                ->where('shift_id', $shiftId)
                ->whereDate('attendance_date', $today)
                ->lockForUpdate()
                ->first();

            if (! $attendance || $attendance->clock_in === null) {
                throw new RuntimeException('Tidak dapat clock-out sebelum melakukan clock-in yang valid.');
            }

            if ($attendance->clock_out !== null) {
                throw new RuntimeException('Anda sudah melakukan clock-out untuk shift ini hari ini.');
            }

            $clockIn = Carbon::parse($attendance->clock_in, $clockOutTime->getTimezone());
            if ($clockOutTime->lessThan($clockIn)) {
                throw new RuntimeException('Waktu clock-out tidak boleh lebih awal dari clock-in.');
            }

            $shift = $attendance->shift;
            if (! $shift) {
                throw new RuntimeException('Data work shift untuk catatan absensi ini tidak ditemukan.');
            }

            $attendanceDateStr = $attendance->attendance_date instanceof Carbon
                ? $attendance->attendance_date->toDateString()
                : (string) $attendance->attendance_date;

            $isHalfDay = $attendance->status === 'half_day';
            $bufferKey = $this->halfDayBufferKey($employeeId, $shift->id, $attendanceDateStr);
            $resolvedHalfDayNote = null;

            if ($isHalfDay) {
                $halfDayStart = Carbon::parse($attendanceDateStr.' 12:00:00', $clockOutTime->getTimezone());
                $halfDayDeadline = Carbon::parse($attendanceDateStr.' 13:15:00', $clockOutTime->getTimezone());

                if ($clockOutTime->lessThan($halfDayStart)) {
                    throw new RuntimeException(
                        'Clock-out untuk status HALF-DAY baru dapat dilakukan mulai pukul '.$halfDayStart->format('H:i:s').'.'
                    );
                }

                if ($clockOutTime->greaterThan($halfDayDeadline)) {
                    throw new RuntimeException(
                        'Batas waktu clock-out HALF-DAY telah lewat (maksimal pukul '.$halfDayDeadline->format('H:i:s').'). Hubungi HR untuk koreksi.'
                    );
                }

                $bufferedNote = Cache::get($bufferKey);
                $submittedNote = $notes !== null ? trim($notes) : '';
                $candidateNote = $submittedNote !== '' ? $submittedNote : trim((string) $bufferedNote);

                if ($candidateNote === '' || mb_strlen($candidateNote) < 3) {
                    throw ValidationException::withMessages([
                        'notes' => 'Catatan HALF-DAY wajib tersedia (minimal 3 karakter) saat Clock Out.',
                    ]);
                }

                $resolvedHalfDayNote = $candidateNote;
            }

            $rawMinutes = (int) round(abs($clockIn->diffInMinutes($clockOutTime)));
            $breakMinutes = (int) ($shift->break_minutes ?? 0);

            $workMinutes = $rawMinutes > $breakMinutes
                ? $rawMinutes - $breakMinutes
                : $rawMinutes;

            $scheduledStart = Carbon::parse($attendanceDateStr.' '.$shift->start_time, $clockOutTime->getTimezone());
            $scheduledEnd = Carbon::parse($attendanceDateStr.' '.$shift->end_time, $clockOutTime->getTimezone());
            if ($scheduledEnd->lessThanOrEqualTo($scheduledStart)) {
                $scheduledEnd->addDay();
            }

            if ($isHalfDay) {
                $overtimeMinutes = 0;
                $status = 'half_day';
            } else {
                $overtimeMinutes = $clockOutTime->greaterThan($scheduledEnd)
                    ? $scheduledEnd->diffInMinutes($clockOutTime)
                    : 0;

                if ($clockOutTime->lessThan($scheduledEnd)) {
                    $status = 'incomplete';
                } elseif ($attendance->status === 'incomplete') {
                    $lateThreshold = $scheduledStart->copy()->addMinutes((int) ($shift->late_tolerance_minutes ?? 0));
                    $status = $clockIn->greaterThan($lateThreshold) ? 'late' : 'present';
                } else {
                    $status = $attendance->status;
                }
            }

            $cleanNotes = filled($notes) ? trim($notes) : null;
            $finalNotes = $isHalfDay ? $resolvedHalfDayNote : $cleanNotes;

            $updateData = [
                'clock_out' => $clockOutTime,
                'total_work_minutes' => $workMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'status' => $status,
            ];

            // if ($finalNotes !== null) {
            //     $updateData['notes'] = $finalNotes;
            // } Buat Update notes di attendance, which tidak diperlukan

            $attendance->update($updateData);

            AttendanceLog::create([
                'attendance_id' => $attendance->id,
                'employee_id' => $employeeId,
                'action' => 'clock_out',
                'timestamp' => $clockOutTime,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'notes' => $finalNotes,
            ]);

            if ($isHalfDay) {
                Cache::forget($bufferKey);
            }

            return $attendance->fresh(['shift', 'logs']);
        });
    }

    public function markLeave(
        int $employeeId,
        int $shiftId,
        string $notes,
        ?float $latitude = null,
        ?float $longitude = null
    ): Attendance {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw ValidationException::withMessages([
                'notes' => 'Catatan wajib diisi saat mengajukan LEAVE.',
            ]);
        }

        $now = Carbon::now();
        $today = $now->toDateString();

        $shift = WorkShift::findOrFail($shiftId);

        return DB::transaction(function () use (
            $employeeId,
            $shift,
            $today,
            $now,
            $cleanNotes,
            $latitude,
            $longitude
        ) {
            $existing = Attendance::where('employee_id', $employeeId)
                ->where('shift_id', $shift->id)
                ->whereDate('attendance_date', $today)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->clock_in !== null) {
                throw ValidationException::withMessages([
                    'leave' => 'Absensi hari ini sudah memiliki Clock In, tidak bisa diubah ke LEAVE.',
                ]);
            }

            if ($existing) {
                $existing->update([
                    'clock_in' => null,
                    'clock_out' => null,
                    'total_work_minutes' => 0,
                    'overtime_minutes' => 0,
                    'status' => 'leave',
                    'approval_status' => 'pending',
                ]);
                $attendance = $existing;
            } else {
                $attendance = Attendance::create([
                    'employee_id' => $employeeId,
                    'shift_id' => $shift->id,
                    'attendance_date' => $today,
                    'clock_in' => null,
                    'clock_out' => null,
                    'total_work_minutes' => 0,
                    'overtime_minutes' => 0,
                    'status' => 'leave',
                    'approval_status' => 'pending',
                ]);
            }

            AttendanceLog::create([
                'attendance_id' => $attendance->id,
                'employee_id' => $employeeId,
                'action' => 'leave',
                'timestamp' => $now,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'notes' => $cleanNotes,
            ]);

            return $attendance->fresh(['shift', 'logs']);
        });
    }

    public function markHalfDay(
        int $employeeId,
        int $shiftId,
        string $notes,
        ?float $latitude = null,
        ?float $longitude = null
    ): Attendance {
        $cleanNotes = trim($notes);

        $now = Carbon::now();
        $today = $now->toDateString();

        $cutoff = $now->copy()->setTime(13, 15, 0);
        if ($now->gt($cutoff)) {
            throw ValidationException::withMessages([
                'half_day' => 'Pengajuan HALF-DAY hanya dapat dilakukan maksimal pukul 13:15:00.',
            ]);
        }

        $shift = WorkShift::where('id', $shiftId)
            ->where('is_active', true)
            ->firstOrFail();

        return DB::transaction(function () use (
            $employeeId,
            $shift,
            $today,
            $now,
            $cleanNotes
        ) {
            $existing = Attendance::where('employee_id', $employeeId)
                ->where('shift_id', $shift->id)
                ->whereDate('attendance_date', $today)
                ->lockForUpdate()
                ->first();

            if (! $existing || $existing->clock_in === null) {
                throw ValidationException::withMessages([
                    'half_day' => 'Anda harus melakukan Clock In terlebih dahulu sebelum mengajukan HALF-DAY.',
                ]);
            }

            if ($existing->clock_out !== null) {
                throw ValidationException::withMessages([
                    'half_day' => 'Absensi hari ini sudah memiliki Clock Out, tidak bisa diubah ke HALF-DAY.',
                ]);
            }

            if (in_array($existing->status, ['leave', 'half_day'], true)) {
                throw ValidationException::withMessages([
                    'half_day' => 'Absensi hari ini sudah tercatat sebagai '.strtoupper($existing->status).'.',
                ]);
            }

            if ($cleanNotes === '' || mb_strlen($cleanNotes) < 3) {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi (minimal 3 karakter) saat mengajukan HALF-DAY.',
                ]);
            }

            $existing->update([
                'clock_out' => null,
                'status' => 'half_day',
                'approval_status' => 'pending',
            ]);

            Cache::put(
                $this->halfDayBufferKey($employeeId, $shift->id, $today),
                $cleanNotes,
                $now->copy()->endOfDay()
            );

            return $existing->fresh(['shift', 'logs']);
        });
    }

    public function halfDayBufferKey(int $employeeId, int $shiftId, string $date): string
    {
        return "hris:half_day_note:{$employeeId}:{$shiftId}:{$date}";
    }

    /**
     * Build the data set required by the clock-in/out panel partial.
     *
     * @return array{0: Collection, 1: Collection, 2: array}
     */
    public function clockPanelData(?int $employeeId): array
    {
        $today = Carbon::now()->toDateString();

        $shifts = WorkShift::where('is_active', true)->orderBy('id')->get();
        $todayAttendances = collect();
        $halfDayBufferNotes = [];

        if ($employeeId) {
            $todayAttendances = Attendance::with([
                'shift',
                'logs' => fn ($q) => $q->latest('timestamp')->latest('id'),
            ])
                ->where('employee_id', $employeeId)
                ->whereDate('attendance_date', $today)
                ->get()
                ->keyBy('shift_id');

            foreach ($shifts as $shift) {
                $att = $todayAttendances->get($shift->id);

                if ($att && $att->status === 'half_day') {
                    $halfDayBufferNotes[$shift->id] = Cache::get(
                        $this->halfDayBufferKey($employeeId, $shift->id, $today)
                    );
                }
            }
        }

        return [$shifts, $todayAttendances, $halfDayBufferNotes];
    }

    public function approveOrCorrectAttendance(
        int $attendanceId,
        int $approverId,
        ?string $clockOutTimeInput = null,
        ?string $notes = null
    ): Attendance {
        return DB::transaction(function () use ($attendanceId, $approverId, $clockOutTimeInput, $notes) {
            $timezone = config('app.timezone', 'Asia/Jakarta');
            $now = Carbon::now($timezone);

            $attendance = Attendance::with('shift')
                ->where('id', $attendanceId)
                ->lockForUpdate()
                ->firstOrFail();

            $shift = $attendance->shift;
            if (! $shift) {
                throw new RuntimeException('Data work shift untuk catatan absensi ini tidak ditemukan.');
            }

            $attendanceDateStr = $attendance->attendance_date instanceof Carbon
                ? $attendance->attendance_date->toDateString()
                : (string) $attendance->attendance_date;

            $resolvedNotes = $notes ?? $attendance->notes;

            if ($attendance->status === 'half_day') {
                $updateData = [
                    'overtime_minutes' => 0,
                    'status' => 'half_day',
                    'approval_status' => 'approved',
                    'approved_by' => $approverId,
                    'approved_at' => $now,
                    'notes' => $resolvedNotes,
                ];

                if ($clockOutTimeInput) {
                    $clockOut = Carbon::parse($attendanceDateStr.' '.$clockOutTimeInput, $timezone);
                    if ($attendance->clock_in !== null) {
                        $clockIn = Carbon::parse($attendance->clock_in, $timezone);
                        if ($clockOut->lessThan($clockIn)) {
                            throw new RuntimeException('Waktu clock-out tidak boleh lebih awal dari clock-in.');
                        }
                        $rawMinutes = (int) round(abs($clockIn->diffInMinutes($clockOut)));
                        $breakMinutes = (int) ($shift->break_minutes ?? 0);
                        $updateData['total_work_minutes'] = $rawMinutes > $breakMinutes
                            ? $rawMinutes - $breakMinutes
                            : $rawMinutes;
                    }
                    $updateData['clock_out'] = $clockOut;
                }

                $attendance->update($updateData);

                AttendanceLog::create([
                    'attendance_id' => $attendance->id,
                    'employee_id' => $attendance->employee_id,
                    'action' => 'approval',
                    'timestamp' => $now,
                    'notes' => $resolvedNotes,
                ]);

                return $attendance->fresh(['shift', 'logs']);
            }

            if ($attendance->clock_in === null) {
                throw new RuntimeException('Catatan absensi tidak memiliki clock-in yang valid.');
            }

            $clockIn = Carbon::parse($attendance->clock_in, $timezone);

            $clockOut = $clockOutTimeInput
                ? Carbon::parse($attendanceDateStr.' '.$clockOutTimeInput, $timezone)
                : ($attendance->clock_out ? Carbon::parse($attendance->clock_out, $timezone) : null);

            if (! $clockOut) {
                throw new RuntimeException('Waktu clock-out wajib tersedia atau diisi saat koreksi status incomplete.');
            }

            if ($clockOut->lessThan($clockIn)) {
                throw new RuntimeException('Waktu clock-out tidak boleh lebih awal dari clock-in.');
            }

            $rawMinutes = (int) round(abs($clockIn->diffInMinutes($clockOut)));
            $breakMinutes = (int) ($shift->break_minutes ?? 0);
            $workMinutes = $rawMinutes > $breakMinutes
                ? $rawMinutes - $breakMinutes
                : $rawMinutes;

            $scheduledStart = Carbon::parse($attendanceDateStr.' '.$shift->start_time, $timezone);
            $scheduledEnd = Carbon::parse($attendanceDateStr.' '.$shift->end_time, $timezone);
            if ($scheduledEnd->lessThanOrEqualTo($scheduledStart)) {
                $scheduledEnd->addDay();
            }

            $overtimeMinutes = $clockOut->greaterThan($scheduledEnd)
                ? $scheduledEnd->diffInMinutes($clockOut)
                : 0;

            $lateThreshold = $scheduledStart->copy()->addMinutes((int) ($shift->late_tolerance_minutes ?? 0));
            $resolvedStatus = $clockIn->greaterThan($lateThreshold) ? 'late' : 'present';

            $attendance->update([
                'clock_out' => $clockOut,
                'total_work_minutes' => $workMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'status' => $resolvedStatus,
                'approval_status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => $now,
                'notes' => $resolvedNotes,
            ]);

            AttendanceLog::create([
                'attendance_id' => $attendance->id,
                'employee_id' => $attendance->employee_id,
                'action' => 'approval',
                'timestamp' => $now,
                'notes' => $resolvedNotes,
            ]);

            return $attendance->fresh(['shift', 'logs']);
        });
    }
}
