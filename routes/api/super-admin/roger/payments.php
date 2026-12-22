<?php

// Super Admin › Payments: website HitPay checkouts (loaded inside auth:sanctum + super-admin, prefix /api/super-admin)
use App\Http\Controllers\Api\SuperAdmin\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
