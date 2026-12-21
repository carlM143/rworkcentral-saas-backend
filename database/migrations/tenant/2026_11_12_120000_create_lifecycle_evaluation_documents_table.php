<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lifecycle_evaluation_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });

        // employee_lifecycle_milestones is created earlier, so its foreign key is added here.
        Schema::table('employee_lifecycle_milestones', function (Blueprint $table) {
            $table->foreign('evaluation_document_id')
                ->references('id')->on('lifecycle_evaluation_documents')->nullOnDelete();
        });

        Schema::create('employee_offboardings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('Draft');
            $table->json('details');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_offboardings');

        Schema::table('employee_lifecycle_milestones', function (Blueprint $table) {
            $table->dropForeign(['evaluation_document_id']);
        });

        Schema::dropIfExists('lifecycle_evaluation_documents');
    }
};
