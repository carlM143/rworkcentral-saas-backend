<?php

use App\Http\Controllers\Api\Admin\SystemSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json([
        'success' => true,
        'message' => 'Laravel API is connected!'
    ]);
});

// Public: system name, maintenance notice and password rules (sign-in pages)
Route::get('/system-status', [SystemSettingController::class, 'status']);

// Public website (rworkcentral-super-admin): no sign-in, /api/...
require __DIR__.'/api/frontend.php';

require __DIR__.'/api/auth.php';

Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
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

Route::prefix('employee')->middleware('auth:sanctum')->group(function () {
    require __DIR__.'/api/employee.php';

    foreach (glob(__DIR__.'/api/employee/*.php') ?: [] as $file) {
        require $file;
    }

    foreach (glob(__DIR__.'/api/employee/*/*.php') ?: [] as $file) {
        require $file;
    }
});

// Super Admin (platform owner portal): /api/super-admin/...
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