<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin: Contact page messages (list, view, update status / note, delete).
 * GET|PATCH|PUT|DELETE /api/super-admin/inquiries[/{inquiry}]
 */
class InquiryController extends Controller
{
    /**
     * List, newest first.
     * ?search=   name, company, email, phone or message
     * ?status=   new | contacted | closed
     * ?topic=    pricing | support | other
     * ?per_page= 1-100 (default 10)
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(Inquiry::STATUSES)],
            'topic' => ['nullable', Rule::in(Inquiry::TOPICS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $inquiries = Inquiry::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('company', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('message', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('topic'), fn ($q) => $q->where('topic', $request->input('topic')))
            ->latest()
            ->paginate($request->integer('per_page', 10));

        // Counts for the status tabs (whole table, not just this page)
        $counts = Inquiry::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'success' => true,
            'message' => 'Inquiries retrieved.',
            'data' => $inquiries->items(),
            'meta' => [
                'current_page' => $inquiries->currentPage(),
                'last_page' => $inquiries->lastPage(),
                'per_page' => $inquiries->perPage(),
                'total' => $inquiries->total(),
                'new_count' => (int) ($counts['new'] ?? 0),
                'counts' => [
                    'all' => (int) $counts->sum(),
                    'new' => (int) ($counts['new'] ?? 0),
                    'contacted' => (int) ($counts['contacted'] ?? 0),
                    'closed' => (int) ($counts['closed'] ?? 0),
                ],
                'week' => Inquiry::where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }

    public function show(Inquiry $inquiry): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Inquiry retrieved.',
            'data' => $inquiry,
        ]);
    }

    /** Send only what changes, e.g. { "status": "contacted" } or { "note": "Called, will subscribe" }. */
    public function update(Request $request, Inquiry $inquiry): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(Inquiry::STATUSES)],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $inquiry->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Inquiry updated.',
            'data' => $inquiry->fresh(),
        ]);
    }

    public function destroy(Inquiry $inquiry): JsonResponse
    {
        $inquiry->delete();

        return response()->json([
            'success' => true,
            'message' => 'Inquiry deleted.',
        ]);
    }
}
