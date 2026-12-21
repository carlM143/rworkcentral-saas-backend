<?php

/*
| Carl's Super Admin routes. Loaded by routes/api.php inside
| prefix('super-admin') + auth:sanctum + super-admin, so every route here is
| /api/super-admin/... and needs a signed-in Super Admin.
*/

use App\Http\Controllers\Api\SuperAdmin\InquiryController;
use Illuminate\Support\Facades\Route;

// Contact page messages: list, view, update (status / note), delete
Route::apiResource('inquiries', InquiryController::class)->except('store');
