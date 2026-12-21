<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 20);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->unsignedTinyInteger('months');
            $table->date('paid_at');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('method', 20)->default('manual');
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_payments');
    }
};
