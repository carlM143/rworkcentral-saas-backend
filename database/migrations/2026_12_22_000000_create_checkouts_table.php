<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website subscription checkout: the registration + its HitPay payment.
 * One row per payment attempt ("Try again" copies the registration into a new row).
 * Paid → the tenant is created (tenant_id) and a tenant_payments row is added.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();      // INV-2026-1A2B3C4D, also HitPay reference_number

            // registration
            $table->string('company_name');
            $table->string('address_street');
            $table->string('address_city', 120);
            $table->string('address_province', 120);
            $table->string('admin_name');
            $table->string('admin_email')->index();
            $table->string('mobile', 30);
            $table->string('company_size', 20)->nullable();
            $table->string('password');                     // hashed; becomes the admin's password
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->string('plan_name');
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);

            // payment
            $table->string('status', 20)->default('pending')->index(); // pending | paid | failed | expired
            $table->string('method', 20)->nullable();       // qr | card (how it was paid)
            $table->string('qr_request_id', 64)->nullable()->index();
            $table->text('qr_code')->nullable();
            $table->string('card_request_id', 64)->nullable()->index();
            $table->string('card_url', 1024)->nullable();
            $table->string('hitpay_payment_id', 64)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('checked_at')->nullable();    // last status check with HitPay

            // result
            $table->string('tenant_id', 20)->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->string('error')->nullable();            // e.g. tenant could not be created after payment
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkouts');
    }
};
