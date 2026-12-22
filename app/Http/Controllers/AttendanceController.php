<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $employeeId = $user->employee_id;

        [$shifts, $todayAttendances, $halfDayBufferNotes] =
            $this->attendanceService->clockPanelData($employeeId);

        $history = collect();

        if ($employeeId) {
            $history = Attendance::with([
                'shift',
                'logs' => fn ($q) => $q->latest('timestamp')->latest('id'),
            ])
                ->where('employee_id', $employeeId)
                ->orderByDesc('attendance_date')
                ->orderByDesc('id')
                ->paginate(15);
        }

        return view('attendance.index', [
            'shifts' => $shifts,
            'todayAttendances' => $todayAttendances,
            'history' => $history,
            'hasEmployeeProfile' => (bool) $employeeId,
            'halfDayBufferNotes' => $halfDayBufferNotes,
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $employeeId = $request->user()->employee_id;
        if (! $employeeId) {
            return back()->withInput()->withErrors(['attendance' => 'Akun Anda belum terhubung ke profil pegawai.']);
        }

        try {
            $this->attendanceService->clockIn(
                employeeId: (int) $employeeId,
                shiftId: (int) $validated['shift_id'],
                latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                notes: $validated['notes'] ?? null
            );

            return back()->with('success', 'Clock-in berhasil dicatat.');
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['attendance' => $e->getMessage()]);
        }
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $employeeId = $request->user()->employee_id;
        if (! $employeeId) {
            return back()->withInput()->withErrors(['attendance' => 'Akun Anda belum terhubung ke profil pegawai.']);
        }

        try {
            $this->attendanceService->clockOut(
                employeeId: (int) $employeeId,
                shiftId: (int) $validated['shift_id'],
                latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                notes: $validated['notes'] ?? null
            );

            return back()->with('success', 'Clock-out berhasil dicatat.');
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['attendance' => $e->getMessage()]);
        }
    }

    public function markLeave(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'notes.required' => 'Catatan wajib diisi saat menekan tombol LEAVE.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $cleanNotes = trim($validated['notes']);
        if (mb_strlen($cleanNotes) < 3) {
            return back()
                ->withInput()
                ->withErrors(['notes' => 'Catatan wajib diisi (minimal 3 karakter) sebelum mengajukan LEAVE.']);
        }

        $employeeId = $request->user()->employee_id;
        if (! $employeeId) {
            return back()->withInput()->withErrors(['attendance' => 'Akun Anda belum terhubung ke profil pegawai.']);
        }

        try {
            $this->attendanceService->markLeave(
                employeeId: (int) $employeeId,
                shiftId: (int) $validated['shift_id'],
                notes: $cleanNotes,
                latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null
            );

            return back()->with('success', 'Pengajuan LEAVE berhasil dicatat.');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['attendance' => $e->getMessage()]);
        }
    }

    public function markHalfDay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'notes.required' => 'Catatan wajib diisi saat mengajukan HALF-DAY.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $cleanNotes = trim($validated['notes']);
        if (mb_strlen($cleanNotes) < 3) {
            return back()
                ->withInput()
                ->withErrors(['notes' => 'Catatan wajib diisi (minimal 3 karakter) sebelum mengajukan HALF-DAY.']);
        }

        $employeeId = $request->user()->employee_id;
        if (! $employeeId) {
            return back()->withInput()->withErrors(['attendance' => 'Akun Anda belum terhubung ke profil pegawai.']);
        }

        try {
            $this->attendanceService->markHalfDay(
                employeeId: (int) $employeeId,
                shiftId: (int) $validated['shift_id'],
                notes: $cleanNotes,
                latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null
            );

            return back()->with('success', 'Pengajuan HALF-DAY berhasil dicatat.');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['attendance' => $e->getMessage()]);
        }
    }

    public function approve(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'clock_out_time' => ['nullable', 'date_format:H:i:s'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->attendanceService->approveOrCorrectAttendance(
                attendanceId: (int) $attendance->id,
                approverId: (int) $request->user()->id,
                clockOutTimeInput: $validated['clock_out_time'] ?? null,
                notes: $validated['notes'] ?? null
            );

            return back()->with('success', 'Koreksi kehadiran berhasil disetujui.');
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['attendance' => $e->getMessage()]);
        }
    }
}
