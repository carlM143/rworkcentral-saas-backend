<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            // Department head (first-level) approval
            $table->foreignId('dept_head_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('dept_head_status', 20)->default('skipped');
            $table->timestamp('dept_head_acted_at')->nullable();
            $table->text('dept_head_remarks')->nullable();
            $table->index(['dept_head_id', 'dept_head_status']);
            $table->foreignId('work_schedule_id')->constrained('work_schedules')->restrictOnDelete();
            $table->foreignId('time_log_id')->nullable()->constrained('time_logs')->nullOnDelete();
            $table->string('request_no')->unique();
            $table->date('ot_date');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->text('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('file_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};