<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('work_shifts', 'is_active')) {
            Schema::table('work_shifts', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('late_tolerance_minutes');
            });
        }

        Schema::table('attendance_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance_logs', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('timestamp');
            }
            if (! Schema::hasColumn('attendance_logs', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE attendance_logs MODIFY COLUMN action ENUM('clock_in', 'clock_out', 'leave', 'approval') NOT NULL DEFAULT 'clock_in'");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE attendance_logs MODIFY COLUMN action ENUM('clock_in', 'clock_out') NOT NULL DEFAULT 'clock_in'");
        }

        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('work_shifts', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
