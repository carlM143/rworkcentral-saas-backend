<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\RequestDemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin: demo requests from the website (list, view, update, delete).
 * GET|PUT|DELETE /api/super-admin/request-demos[/{id}]
 */
class RequestDemoController extends Controller
{
    /**
     * List, newest first.
     * ?search=  name, company name, email or phone
     * ?status=  0 (new) | 1 (done)
     * ?method=  virtual | face_to_face
     * ?payment_type= subscription | one_time | not_sure
     * ?per_page= 1-100 (default 10)
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'boolean'],
            'method' => ['nullable', Rule::in(RequestDemo::METHODS)],
            'payment_type' => ['nullable', Rule::in(RequestDemo::PAYMENT_TYPES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $demos = RequestDemo::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('company_email', 'like', $term)
                    ->orWhere('company_phone', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->boolean('status')))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->input('method')))
            ->when($request->filled('payment_type'), fn ($q) => $q->where('payment_type', $request->input('payment_type')))
            ->latest()
            ->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'message' => 'Demo requests retrieved.',
            'data' => $demos->items(),
            'meta' => [
                'current_page' => $demos->currentPage(),
                'last_page' => $demos->lastPage(),
                'per_page' => $demos->perPage(),
                'total' => $demos->total(),
                'new_count' => RequestDemo::where('status', false)->count(),
            ],
        ]);
    }

    public function show(RequestDemo $requestDemo): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Demo request retrieved.',
            'data' => $requestDemo,
        ]);
    }

    /** Send only the fields to change, e.g. { "status": true } to mark it done. */
    public function update(Request $request, RequestDemo $requestDemo): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'company_email' => ['sometimes', 'required', 'email', 'max:255',
                Rule::unique('request_demo', 'company_email')->ignore($requestDemo->id)],
            'company_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'company_name' => ['sometimes', 'required', 'string', 'max:255'],
            'company_size' => ['sometimes', 'nullable', Rule::in(RequestDemo::COMPANY_SIZES)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'preferred_date' => ['sometimes', 'required', 'date'],
            'preferred_time' => ['sometimes', 'required', 'date'],
            'current_system' => ['sometimes', 'nullable', 'string', 'max:255'],
            'message' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'method' => ['sometimes', 'required', Rule::in(RequestDemo::METHODS)],
            'payment_type' => ['sometimes', 'nullable', Rule::in(RequestDemo::PAYMENT_TYPES)],
            'visit_area' => ['sometimes', 'nullable', 'string', 'max:60'],
            'status' => ['sometimes', 'required', 'boolean'],
        ]);

        // Switched to virtual: no visit area.
        if (($data['method'] ?? $requestDemo->method) !== 'face_to_face') {
            $data['visit_area'] = null;
        }

        $requestDemo->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Demo request updated.',
            'data' => $requestDemo->fresh(),
        ]);
    }

    public function destroy(RequestDemo $requestDemo): JsonResponse
    {
        $requestDemo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Demo request deleted.',
        ]);
    }
}
