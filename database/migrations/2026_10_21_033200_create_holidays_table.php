<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();

            // Company
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            // Admin / HR who created the holiday
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Holiday classification
            $table->foreignId('holiday_type_id')
                ->constrained('holiday_types')
                ->restrictOnDelete();

            // Holiday information
            $table->string('holiday_name');
            $table->date('holiday_date');

            // all_locations / specific_locations
            $table->string('applies_to')
                ->default('all_locations');

            $table->boolean('is_working_day')->default(false);

            // all / specific (see holiday_employee_coverage)
            $table->string('employee_coverage')->default('all');

            // Active / Inactive
            $table->boolean('status')->default(true);

            $table->timestamps();

            // Indexes
            $table->index([
                'company_id',
                'holiday_date',
                'status',
            ]);

            $table->index([
                'holiday_type_id',
                'holiday_date',
            ]);
        });

        // Employees covered by a holiday whose employee_coverage is "specific"
        Schema::create('holiday_employee_coverage', function (Blueprint $table) {
            $table->foreignId('holiday_id')->constrained('holidays')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->primary(['holiday_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_employee_coverage');
        Schema::dropIfExists('holidays');
    }
};
