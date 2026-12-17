<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('work_date');
            $table->dateTime('time_in')->nullable();
            $table->dateTime('time_out')->nullable();
            $table->dateTime('break_out')->nullable();
            $table->dateTime('break_in')->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('undertime_minutes')->default(0);
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->string('source')->default('biometric_import'); // manual, biometric_import, qr, wfh, approved_correction
            $table->text('remarks')->nullable();
            $table->string('status')->default('incomplete');

            // Schedule snapshot used for the attendance computation
            $table->unsignedBigInteger('work_schedule_id')->nullable();
            $table->dateTime('scheduled_time_in')->nullable();
            $table->dateTime('scheduled_time_out')->nullable();
            $table->unsignedInteger('raw_late_minutes')->nullable();
            $table->unsignedInteger('grace_period_minutes')->nullable();
            $table->unsignedInteger('chargeable_late_minutes')->nullable();

            $table->index(['employee_id', 'work_date']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_logs');
    }
};