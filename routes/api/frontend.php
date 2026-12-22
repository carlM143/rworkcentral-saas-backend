<?php

/*
|--------------------------------------------------------------------------
| Frontend (public website) API routes
|--------------------------------------------------------------------------
| Loaded from routes/api.php with no prefix and no sign-in: every route here
| is public and starts with /api. Example:
|   Route::post('/request-demo', ...)  →  POST /api/request-demo
| Add a throttle to every route that saves something, to stop spam.
*/

use App\Http\Controllers\Api\frontend\InquiryController;
use App\Http\Controllers\Api\frontend\PlanController;
use App\Http\Controllers\Api\frontend\RequestDemoController;
use Illuminate\Support\Facades\Route;

// Request a demo form
Route::post('/request-demo', [RequestDemoController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('request-demo.store');

// Contact page form → Super Admin › Inquiries
Route::post('/inquiries', [InquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('inquiries.store');

// Pricing page: plans shown on the website
Route::get('/plans', [PlanController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('plans.index');
