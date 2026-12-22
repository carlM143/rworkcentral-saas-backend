<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages from the public website Contact page (pricing questions, account help, other).
 * Sent by anyone (POST /api/inquiries); managed in Super Admin › Inquiries.
 * Demo requests are separate (request_demo table).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('topic', 20);                 // pricing | support | other
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('company_size', 20)->nullable(); // e.g. "26–50"
            $table->text('message');
            $table->string('status', 20)->default('new'); // new | contacted | closed
            $table->text('note')->nullable();             // Super Admin's internal note
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('topic');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
