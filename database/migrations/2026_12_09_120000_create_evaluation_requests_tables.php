<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('evaluation_template_id')->nullable()->constrained('evaluation_templates')->nullOnDelete();
            $table->string('title');
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete(); // employee being evaluated
            $table->text('instructions')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('open'); // open | closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_date']);
        });

        Schema::create('evaluation_request_evaluators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_request_id')->constrained('evaluation_requests')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete(); // evaluator
            $table->string('status', 20)->default('pending'); // pending | submitted
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_request_id', 'employee_id'], 'eval_request_evaluator_unique');
            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_request_evaluators');
        Schema::dropIfExists('evaluation_requests');
    }
};
