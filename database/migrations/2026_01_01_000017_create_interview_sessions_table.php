<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interview_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_name', 150);
            $table->string('candidate_email', 150)->nullable();
            $table->string('candidate_phone', 30)->nullable();
            $table->string('position_applied', 150);
            $table->string('interviewer_name', 150);
            $table->date('interview_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('interview_type', ['onsite', 'online'])->default('onsite');
            $table->string('location', 255)->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled', 'rescheduled'])->default('scheduled');
            $table->enum('result', ['passed', 'failed', 'pending'])->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_sessions');
    }
};
