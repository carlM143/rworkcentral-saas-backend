<?php

namespace App\Http\Controllers\Api\frontend;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public website: Contact page form (no sign-in).
 * POST /api/inquiries
 */
class InquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', Rule::in(Inquiry::TOPICS)],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]{7,30}$/'],
            'company_size' => ['nullable', Rule::in(Inquiry::SIZES)],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            // Spam trap: a hidden field people never fill in. Bots usually do.
            'website' => ['nullable', 'max:0'],
        ], [
            'topic.in' => 'Choose what we can help with.',
            'phone.regex' => 'Enter a valid mobile number.',
            'website.max' => 'Your message could not be sent.',
        ]);

        unset($data['website']);

        // A new message always starts as "new"; only Super Admin changes it.
        $inquiry = Inquiry::create([...$data, 'status' => 'new']);

        return response()->json([
            'success' => true,
            'message' => 'Thank you! Your message was sent. We will get back to you within one business day.',
            'data' => $inquiry->only(['id', 'topic', 'name', 'email', 'created_at']),
        ], 201);
    }
}
