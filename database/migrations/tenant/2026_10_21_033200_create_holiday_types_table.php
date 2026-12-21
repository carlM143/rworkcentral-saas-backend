<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holiday_types', function (Blueprint $table) {
            $table->id();

            $table->string('type_code')->unique();
            $table->string('type_name');
            $table->text('description')->nullable();

            $table->boolean('requires_prior_day_present')->default(false);

            $table->boolean('status')->default(true);

            $table->timestamps();
        });

        // Built-in calendar classifications (the inactive ones are kept for older holidays).
        $now = now();
        $types = [
            'REGULAR' => ['Regular Holiday', true],
            'SPECIAL_NON_WORKING' => ['Special Non-working Holiday', false],
            'SPECIAL_WORKING' => ['Special Working Holiday', false],
            'WORKING_DAY' => ['Working Day', false],
            'NON_WORKING_DAY' => ['Non-working Day', false],
            'LOCAL' => ['Local Holiday', true],
            'SPECIAL' => ['Special Holiday', true],
            'COMPANY' => ['Company Holiday', true],
        ];

        foreach ($types as $code => [$name, $active]) {
            DB::table('holiday_types')->insertOrIgnore([
                'type_code' => $code,
                'type_name' => $name,
                'status' => $active,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_types');
    }
};
