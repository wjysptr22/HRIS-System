<?php

namespace App\Console\Commands;

use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MarkAbsentEmployees extends Command
{
    protected $signature = 'attendance:mark-absent {--date=} {--shift=}';

    protected $description = 'Tandai status absent secara idempotent untuk karyawan aktif yang tidak masuk';

    public function handle(): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse($this->option('date'))->toDateString()
            : now()->subDay()->toDateString();

        $shiftOption = $this->option('shift');
        $shiftId = ($shiftOption !== null && $shiftOption !== '') ? (int) $shiftOption : null;

        if ($shiftId === null) {
            $this->error('Kolom shift_id pada tabel attendances bersifat NOT NULL. Isi opsi --shift=<id> atau tentukan shift bawaan karyawan.');

            return self::FAILURE;
        }

        $now = now();
        $table = 'attendance';

        $activeEmployees = Employee::query()
            ->where('employment_status', 'active')
            ->get();

        foreach ($activeEmployees as $employee) {
            $alreadyRecorded = DB::table($table)
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $targetDate)
                ->where('shift_id', $shiftId)
                ->exists();

            if ($alreadyRecorded) {
                continue;
            }

            DB::table($table)->updateOrInsert(
                [
                    'employee_id' => $employee->id,
                    'attendance_date' => $targetDate,
                    'shift_id' => $shiftId,
                ],
                [
                    'status' => 'absent',
                    'clock_in' => null,
                    'clock_out' => null,
                    'approved_by' => null,
                    'approved_at' => null,
                    'notes' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        $this->info("Proses idempotent status absent selesai untuk tanggal {$targetDate} (shift_id: {$shiftId}).");

        return self::SUCCESS;
    }
}
