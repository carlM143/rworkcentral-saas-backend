<?php

/*
|--------------------------------------------------------------------------
| Super Admin API routes
|--------------------------------------------------------------------------
| Loaded from routes/api.php inside Route::prefix('super-admin'), so every
| route here starts with /api/super-admin. Example:
|   Route::get('/tenants', ...)  →  GET /api/super-admin/tenants
*/

use App\Http\Controllers\Api\SuperAdmin\DemoServiceAreaController;
use App\Http\Controllers\Api\SuperAdmin\PlanController;
use App\Http\Controllers\Api\SuperAdmin\RequestDemoController;
use App\Http\Controllers\Api\SuperAdmin\SuperAdminAuthController;
use App\Http\Controllers\Api\SuperAdmin\TenantController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------
// Public: no sign-in needed (login, forgot password)
// ---------------------------------------------------------------------
Route::get('/ping', fn () => response()->json([
    'success' => true,
    'message' => 'Super Admin API is connected!',
]))->name('ping');

Route::post('/login', [SuperAdminAuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login');

// Route::post('/forgot-password', [SuperAdminAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');

// ---------------------------------------------------------------------
// Protected: signed-in Super Admin only
// ---------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'super-admin'])->group(function () {
    Route::get('/me', [SuperAdminAuthController::class, 'me'])->name('me');
    Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');

    // Demo requests from the website: list, view, update (e.g. mark done), delete
    Route::apiResource('request-demos', RequestDemoController::class)->except('store');
    // Settings › Demo service areas (face-to-face demos)
    Route::get('demo-areas', [DemoServiceAreaController::class, 'index']);
    Route::put('demo-areas', [DemoServiceAreaController::class, 'update']);

    // Plans: list (shown + hidden), add, view, edit, delete
    Route::apiResource('plans', PlanController::class);

    // Tenants: list, view, add (creates the database), edit / turn access on-off, payments, resend invite
    Route::apiResource('tenants', TenantController::class)->except('destroy');
    Route::post('/tenants/{tenant}/payments', [TenantController::class, 'recordPayment'])->name('tenants.payments.store');
    Route::post('/tenants/{tenant}/plan-request/dismiss', [TenantController::class, 'dismissPlanRequest'])->name('tenants.plan-request.dismiss');
    Route::post('/tenants/{tenant}/resend-invite', [TenantController::class, 'resendInvite'])->name('tenants.resend-invite');

    // Invoices, settings (pages under /super-admin in the frontend)
    // Route::get('/invoices', [InvoiceController::class, 'index']);
    // Route::get('/settings', [SettingController::class, 'show']);
});
