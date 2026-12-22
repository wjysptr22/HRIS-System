<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('salary_rates', 'notes')) {
            Schema::table('salary_rates', function (Blueprint $table) {
                $table->string('notes', 255)->nullable()->after('effective_until');
            });
        }

        if (! Schema::hasColumn('payrolls', 'notes')) {
            Schema::table('payrolls', function (Blueprint $table) {
                $table->string('notes', 255)->nullable()->after('paid_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('salary_rates', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
