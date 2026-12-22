<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class AttendanceReportController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());

        $recap = Employee::query()
            ->leftJoin('attendance as a', function ($join) use ($startDate, $endDate) {
                $join->on('employees.id', '=', 'a.employee_id')
                    ->whereBetween('a.attendance_date', [$startDate, $endDate]);
            })
            ->select([
                'employees.id as employee_id',
                'employees.employee_number',
                'employees.first_name',
                'employees.last_name',
                DB::raw("SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count"),
                DB::raw("SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
                DB::raw("SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) as leave_count"),
                DB::raw("SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as half_day_count"),
                DB::raw('COUNT(a.id) as total_records'),
            ])
            ->groupBy(
                'employees.id',
                'employees.employee_number',
                'employees.first_name',
                'employees.last_name'
            )
            ->orderBy('employees.employee_number')
            ->get();

        $pendingAttendances = Attendance::with(['employee', 'shift', 'logs'])
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->where('approval_status', 'pending')
            ->orderByDesc('attendance_date')
            ->get();

        $logs = AttendanceLog::with(['employee', 'attendance.shift'])
            ->whereBetween('timestamp', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->orderByDesc('timestamp')
            ->paginate(25)
            ->withQueryString();

        $employeeLogs = AttendanceLog::with(['attendance.shift'])
            ->whereBetween('timestamp', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->orderByDesc('timestamp')
            ->get()
            ->groupBy('employee_id');

        return view('attendance.report', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'recap' => $recap,
            'pendingAttendances' => $pendingAttendances,
            'logs' => $logs,
            'employeeLogs' => $employeeLogs,
        ]);
    }

    public function updateApproval(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'approval_status' => ['required', 'in:pending,approved,rejected'],
            'status' => ['nullable', 'in:present,late,absent,leave,half_day,incomplete'],
            'clock_out_time' => ['nullable', 'date_format:H:i:s'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $notesValue = array_key_exists('notes', $validated) ? $validated['notes'] : $attendance->notes;
            $dateStr = $attendance->attendance_date instanceof CarbonInterface
                ? $attendance->attendance_date->toDateString()
                : (string) $attendance->attendance_date;

            if ($validated['approval_status'] === 'approved') {
                $this->attendanceService->approveOrCorrectAttendance(
                    attendanceId: (int) $attendance->id,
                    approverId: (int) $request->user()->id,
                    clockOutTimeInput: $validated['clock_out_time'] ?? null,
                    notes: $notesValue
                );

                $approvedExtra = ['notes' => $notesValue];

                if (! empty($validated['status'])) {
                    $approvedExtra['status'] = $validated['status'];
                }

                $attendance->update($approvedExtra);

                return back()->with('success', 'Persetujuan dan koreksi absensi berhasil disimpan.');
            }

            if ($validated['approval_status'] === 'rejected') {
                $rejectedData = [
                    'approval_status' => 'rejected',
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'notes' => $notesValue,
                ];

                if (! empty($validated['status'])) {
                    $rejectedData['status'] = $validated['status'];
                }

                if (! empty($validated['clock_out_time'])) {
                    $rejectedData['clock_out'] = Carbon::parse(
                        $dateStr.' '.$validated['clock_out_time'],
                        'Asia/Jakarta'
                    );
                }

                $attendance->update($rejectedData);

                return back()->with('success', 'Pengajuan absensi telah ditolak.');
            }

            // Cabang 'pending': edit status, clock_out_time, atau notes tanpa mengubah approval_status
            $pendingData = [
                'approval_status' => 'pending',
                'notes' => $notesValue,
            ];

            if (! empty($validated['status'])) {
                $pendingData['status'] = $validated['status'];
            }

            if (! empty($validated['clock_out_time'])) {
                $pendingData['clock_out'] = Carbon::parse(
                    $dateStr.' '.$validated['clock_out_time'],
                    'Asia/Jakarta'
                );
            }

            $attendance->update($pendingData);

            return back()->with('success', 'Perubahan absensi berhasil disimpan.');
        } catch (RuntimeException $e) {
            return back()->withErrors(['attendance' => $e->getMessage()]);
        }
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        DB::transaction(function () use ($attendance) {
            AttendanceLog::where('attendance_id', $attendance->id)
                ->where('employee_id', $attendance->employee_id)
                ->delete();

            $attendance->delete();
        });

        return back()->with('success', 'Data absensi beserta log terkait berhasil dihapus.');
    }
}
