<?php

namespace App\Http\Controllers\Api\frontend;

use App\Http\Controllers\Controller;
use App\Models\RequestDemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public website: Request a demo (no sign-in).
 * POST /api/request-demo
 */
class RequestDemoController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_email' => ['required', 'email', 'max:255', Rule::unique('request_demo', 'company_email')],
            'company_phone' => ['required', 'string', 'max:30'],
            'company_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'preferred_time' => ['required', 'date'],
            'current_system' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'method' => ['required', Rule::in(RequestDemo::METHODS)],
        ], [
            'company_email.unique' => 'A demo request was already sent with this email. We will contact you soon.',
            'method.in' => 'Choose virtual or face to face.',
        ]);

        // A new request always starts as "not done"; only Super Admin changes it.
        $demo = RequestDemo::create([...$data, 'status' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you! Your demo request was sent. We will contact you soon.',
            'data' => $demo,
        ], 201);
    }
}
