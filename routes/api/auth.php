<?php

/*
| Loaded inside the tenant group in routes/api.php (X-Tenant required).
| POST /login is a central route: it lives in routes/api.php.
*/

use App\Http\Controllers\Api\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [
        AuthController::class,
        'me',
    ]);

    Route::post('/logout', [
        AuthController::class,
        'logout',
    ]);
});
