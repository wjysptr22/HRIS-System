<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkIncompleteEmployees extends Command
{
    /**
     * Nama dan signature Artisan command.
     *
     * @var string
     */
    protected $signature = 'attendance:mark-incomplete
                            {--date= : Tanggal absensi target (format Y-m-d), default kemarin sesuai timezone aplikasi}
                            {--shift= : ID work shift target (wajib diisi)}';

    /**
     * Deskripsi command.
     *
     * @var string
     */
    protected $description = 'Tandai status incomplete pada catatan attendances yang sudah clock_in tetapi clock_out masih null';

    public function handle(): int
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $shiftOption = $this->option('shift');

        if ($shiftOption === null || $shiftOption === '' || ! ctype_digit((string) $shiftOption) || (int) $shiftOption <= 0) {
            $this->error('Opsi --shift wajib diisi dengan ID shift yang valid (contoh: --shift=1).');

            return self::FAILURE;
        }

        $shiftId = (int) $shiftOption;
        $shift = WorkShift::find($shiftId);

        if (! $shift) {
            $this->error("WorkShift dengan ID [{$shiftId}] tidak ditemukan.");

            return self::FAILURE;
        }

        $dateOption = $this->option('date');

        if ($dateOption !== null && $dateOption !== '') {
            try {
                $targetDate = Carbon::createFromFormat('Y-m-d', (string) $dateOption, $timezone)->toDateString();
            } catch (\Throwable) {
                $this->error('Format opsi --date tidak valid. Gunakan format Y-m-d (contoh: 2026-12-07).');

                return self::FAILURE;
            }
        } else {
            $targetDate = Carbon::now($timezone)->subDay()->toDateString();
        }

        $updatedCount = Attendance::where('shift_id', $shiftId)
            ->whereDate('attendance_date', $targetDate)
            ->whereNotNull('clock_in')
            ->whereNull('clock_out')
            ->whereNotIn('status', ['incomplete', 'absent', 'leave', 'sick'])
            ->update([
                'status' => 'incomplete',
                'updated_at' => Carbon::now($timezone),
            ]);

        $this->info("Selesai: {$updatedCount} baris ditandai 'incomplete' untuk shift_id={$shiftId} pada tanggal {$targetDate} ({$timezone}).");

        return self::SUCCESS;
    }
}
