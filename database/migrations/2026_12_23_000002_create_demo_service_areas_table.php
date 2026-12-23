<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Areas where we hold face-to-face demos (Super Admin › Settings › Demo service areas).
 * The website's "Where should we visit?" shows the active ones, plus "Other area".
 * Starts with Davao Region and Metro Manila.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_service_areas', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();   // saved in request_demo.visit_area
            $table->string('name', 100);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('demo_service_areas')->insert([
            ['code' => 'davao', 'name' => 'Davao Region', 'active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'metro_manila', 'name' => 'Metro Manila', 'active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_service_areas');
    }
};
