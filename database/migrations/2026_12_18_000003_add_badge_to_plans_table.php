<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plans: a badge on the pricing card ("Most popular", "Best value", ...).
 * Any plan can have one; empty = no badge. is_popular stays the highlighted plan
 * (blue border, picked first on sign up), one plan at a time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('badge', 30)->nullable()->after('is_popular');
        });

        // The plan that already showed "Most popular" keeps that badge.
        DB::table('plans')->where('is_popular', true)->update(['badge' => 'Most popular']);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('badge');
        });
    }
};
