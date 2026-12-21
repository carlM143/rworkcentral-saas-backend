<?php

use App\Http\Controllers\Api\Admin\SystemSettingController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\SetPasswordController;
use App\Http\Middleware\EnsureNotInMaintenance;
use App\Http\Middleware\EnsurePasswordNotExpired;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json([
        'success' => true,
        'message' => 'Laravel API is connected!'
    ]);
});

// Public: system name, maintenance notice and password rules (sign-in pages).
// With X-Tenant: that company's settings. Without: the defaults.
Route::get('/system-status', [SystemSettingController::class, 'status'])
    ->middleware('tenant:optional');

// Public website (rworkcentral-super-admin): no sign-in, /api/...
require __DIR__.'/api/frontend.php';

// HRIS sign-in: central route. The company is found from the email
// (central tenant_user_emails), not from a header.
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

// Set the password from the tenant invite email. Central too: the company
// code is in the body. Open to pending and ended companies (login is where 402 applies).
Route::post('/password/set', SetPasswordController::class)
    ->middleware('throttle:10,1');

// HRIS (company admin and employee apps): every request names its company in
// the X-Tenant header (TEN-0001) and runs against that company's database.
// No header or an unknown company: 401. Subscription pending or ended: 402.
// The tenant middleware runs before auth:sanctum (priority list in
// bootstrap/app.php), so the token is looked up in the tenant database.
Route::middleware([
    'tenant',
    'tenant.active',
    EnsureNotInMaintenance::class,
    EnsurePasswordNotExpired::class,
])->group(function () {
    // /me, /logout
    require __DIR__.'/api/auth.php';

    Route::prefix('admin')->middleware(['auth:sanctum', 'plan.module:admin'])->group(function () {
        require __DIR__.'/api/admin.php';

        // files directly in api/admin/
        foreach (glob(__DIR__.'/api/admin/*.php') ?: [] as $file) {
            require $file;
        }

        // files in api/admin/carl/, api/admin/charles/, etc.
        foreach (glob(__DIR__.'/api/admin/*/*.php') ?: [] as $file) {
            require $file;
        }
    });

    Route::prefix('employee')->middleware(['auth:sanctum', 'plan.module:employee'])->group(function () {
        require __DIR__.'/api/employee.php';

        foreach (glob(__DIR__.'/api/employee/*.php') ?: [] as $file) {
            require $file;
        }

        foreach (glob(__DIR__.'/api/employee/*/*.php') ?: [] as $file) {
            require $file;
        }
    });
});

// Super Admin (platform owner portal): /api/super-admin/...
// Central: never initializes tenancy, even when X-Tenant is sent.
Route::prefix('super-admin')->name('super-admin.')->group(function () {
    // Not wrapped in sign-in, so superAdmin.php can also hold the public
    // routes (login, forgot password). Its protected routes add the sign-in there.
    require __DIR__.'/api/superAdmin.php';

    // Signed-in Super Admin only (a company admin or employee token is refused)
    Route::middleware(['auth:sanctum', 'super-admin'])->group(function () {
        // files directly in api/super-admin/
        foreach (glob(__DIR__.'/api/super-admin/*.php') ?: [] as $file) {
            require $file;
        }

        // files in api/super-admin/carl/, api/super-admin/charles/, etc.
        foreach (glob(__DIR__.'/api/super-admin/*/*.php') ?: [] as $file) {
            require $file;
        }
    });
});

// Route::get('/ping', function () {
//     return response()->json([
//         'success' => true,
//         'message' => 'Laravel API is connected!'
//     ]);
// });

// require __DIR__.'/api/auth.php';

// Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
//     require __DIR__.'/api/admin.php';
// });

// Route::prefix('employee')->middleware('auth:sanctum')->group(function () {
//     require __DIR__.'/api/employee.php';
// });