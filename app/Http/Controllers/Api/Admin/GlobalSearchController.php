<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function employees(Request $request): JsonResponse
    {
        $q = trim((string) $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ])['q']);

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        $employees = Employee::query()
            ->with('department:id,department_name')
            ->where(function ($w) use ($like) {
                $w->where('firstname', 'like', $like)
                    ->orWhere('lastname', 'like', $like)
                    ->orWhere('emp_id', 'like', $like)
                    ->orWhereRaw("CONCAT(firstname, ' ', lastname) LIKE ?", [$like]);
            })
            ->orderByDesc('status')
            ->orderBy('lastname')
            ->orderBy('firstname')
            ->limit(8)
            ->get(['id', 'emp_id', 'firstname', 'lastname', 'department_id', 'status'])
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'emp_id' => (string) $e->emp_id,
                'name' => trim("{$e->firstname} {$e->lastname}"),
                'department' => $e->department?->department_name,
                'active' => (bool) $e->status,
            ]);

        return response()->json(['success' => true, 'data' => $employees]);
    }
}