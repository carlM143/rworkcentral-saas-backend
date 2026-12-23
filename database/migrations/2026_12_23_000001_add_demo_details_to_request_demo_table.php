<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Request a demo: three new details from the website form.
 *   company_size  estimated number of employees (1–10 … 300+)
 *   payment_type  subscription | one_time | not_sure (optional)
 *   visit_area    face-to-face only: davao | metro_manila | other (optional)
 * All nullable so older requests stay valid. Safe on the shared DB (adds columns only).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('request_demo', function (Blueprint $table) {
            $table->string('company_size', 20)->nullable()->after('company_name');
            $table->string('payment_type', 20)->nullable()->after('method');
            $table->string('visit_area', 30)->nullable()->after('payment_type');
            $table->index('payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('request_demo', function (Blueprint $table) {
            $table->dropIndex(['payment_type']);
            $table->dropColumn(['company_size', 'payment_type', 'visit_area']);
        });
    }
};
