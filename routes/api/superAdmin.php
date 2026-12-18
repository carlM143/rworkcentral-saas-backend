<?php

/*
|--------------------------------------------------------------------------
| Super Admin API routes
|--------------------------------------------------------------------------
| Loaded from routes/api.php inside Route::prefix('super-admin'), so every
| route here starts with /api/super-admin. Example:
|   Route::get('/tenants', ...)  →  GET /api/super-admin/tenants
*/

use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------
// Public: no sign-in needed (login, forgot password)
// ---------------------------------------------------------------------
Route::get('/ping', fn () => response()->json([
    'success' => true,
    'message' => 'Super Admin API is connected!',
]))->name('ping');

// Route::post('/login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:10,1');
// Route::post('/forgot-password', [SuperAdminAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');

// ---------------------------------------------------------------------
// Protected: signed-in Super Admin only
// ---------------------------------------------------------------------
Route::middleware('auth:sanctum')->group(function () {
    // Route::get('/me', [SuperAdminAuthController::class, 'me']);
    // Route::post('/logout', [SuperAdminAuthController::class, 'logout']);

    // Tenants, plans, invoices, settings (pages under /super-admin in the frontend)
    // Route::apiResource('tenants', TenantController::class);
    // Route::apiResource('plans', PlanController::class);
    // Route::get('/invoices', [InvoiceController::class, 'index']);
    // Route::get('/settings', [SettingController::class, 'show']);
});
