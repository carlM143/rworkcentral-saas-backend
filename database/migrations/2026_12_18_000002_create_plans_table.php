<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subscription plans (Starter, Pro, Business, ...).
 * Managed in the Super Admin portal (Plans page); active plans are shown on the
 * website pricing page (GET /api/plans).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            // Short id used by the frontend and by tenants (e.g. "starter"); never changes.
            $table->string('slug', 120)->unique();
            $table->string('name', 100);
            $table->string('tagline')->nullable();
            $table->decimal('price', 10, 2); // per month, PHP
            $table->unsignedInteger('max_employees')->default(0); // 0 = unlimited
            $table->json('highlights')->nullable(); // short bullets on the pricing cards
            $table->json('modules'); // modules this plan opens (see Plan::MODULES)
            $table->boolean('is_popular')->default(false); // highlighted plan (blue border, picked first on sign up), one at a time
            // Badge on the pricing card ("Most popular", "Best value", ...); any plan, empty = none
            $table->string('badge', 30)->nullable();
            $table->boolean('is_active')->default(true); // shown on the pricing page
            // Promo: % off the monthly price, optional last day
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->string('discount_label', 100)->nullable();
            $table->date('discount_ends_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            // Deleted plans are kept so old tenants / invoices can still show their name.
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
