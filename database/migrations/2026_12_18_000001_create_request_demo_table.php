<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demo requests from the public website (Request a demo page).
 * Sent by anyone (POST /api/request-demo); managed in the Super Admin portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_demo', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company_email')->unique();
            $table->string('company_phone');
            $table->string('company_name');
            $table->string('address')->nullable();
            $table->date('preferred_date');
            $table->dateTime('preferred_time');
            $table->string('current_system')->nullable();
            $table->text('message')->nullable();
            $table->string('method', 20); // virtual | face_to_face
            $table->boolean('status')->default(false); // false = new, true = done
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_demo');
    }
};
