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

use App\Http\Controllers\Api\frontend\CheckoutController;
use App\Http\Controllers\Api\frontend\DemoOptionsController;
use App\Http\Controllers\Api\frontend\InquiryController;
use App\Http\Controllers\Api\frontend\PlanController;
use App\Http\Controllers\Api\frontend\RequestDemoController;
use Illuminate\Support\Facades\Route;

// Request a demo form
Route::post('/request-demo', [RequestDemoController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('request-demo.store');

// Request a demo: visit areas for face to face (set in Super Admin › Settings)
Route::get('/demo-options', [DemoOptionsController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('demo-options.index');

// Contact page form → Super Admin › Inquiries
Route::post('/inquiries', [InquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('inquiries.store');

// Pricing page: plans shown on the website
Route::get('/plans', [PlanController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('plans.index');

// Subscription checkout with HitPay (website Register → Pay → account opens)

Route::post('/signup', [CheckoutController::class, 'signup'])
    ->middleware('throttle:5,1')
    ->name('signup.store');
Route::get('/checkout/{reference}', [CheckoutController::class, 'show'])
    ->middleware('throttle:40,1') // the page polls every few seconds
    ->name('checkout.show');
Route::post('/checkout/{reference}/card', [CheckoutController::class, 'card'])
    ->middleware('throttle:10,1')
    ->name('checkout.card');
Route::post('/checkout/{reference}/retry', [CheckoutController::class, 'retry'])
    ->middleware('throttle:5,1')
    ->name('checkout.retry');
// HitPay event webhook (Developers › Webhook Endpoints). Checked by the Hitpay-Signature header.
Route::post('/hitpay/webhook', [CheckoutController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('hitpay.webhook');
