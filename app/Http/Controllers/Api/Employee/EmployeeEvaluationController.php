<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EvaluationRequestEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Employee Portal › Evaluations: evaluations HR sent to the logged-in employee
 * to fill up. Download the form, fill it up, upload it back.
 *
 *   GET  /employee/evaluations
 *   GET  /employee/evaluations/reminders           count of forms HR reminded about (sidebar badge)
 *   GET  /employee/evaluations/{evaluator}/form        download the blank form
 *   POST /employee/evaluations/{evaluator}/submit      upload the filled-up form (file, remarks)
 *   GET  /employee/evaluations/{evaluator}/submission  download what was uploaded
 */
class EmployeeEvaluationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $employee = $this->employee($request);

        $rows = EvaluationRequestEvaluator::query()
            ->where('employee_id', $employee->id)
            ->with([
                'request.employee:id,emp_id,firstname,lastname,department_id',
                'request.employee.department:id,department_name',
                'request.template:id,title,original_name',
            ])
            ->latest('id')
            ->get()
            ->filter(fn ($e) => $e->request !== null)
            ->values()
            ->map(fn (EvaluationRequestEvaluator $e) => $this->format($e));

        return response()->json([
            'success' => true,
            'data' => [
                'evaluations' => $rows,
                'totals' => [
                    'total' => $rows->count(),
                    'pending' => $rows->where('status', 'pending')->where('can_submit', true)->count(),
                    'submitted' => $rows->where('status', 'submitted')->count(),
                    'reminded' => $rows->where('reminded', true)->count(),
                ],
            ],
        ]);
    }

    /**
     * Sidebar badge: forms HR sent a reminder for that this employee has not
     * submitted yet (evaluation still open). Goes away once submitted.
     */
    public function reminders(Request $request): JsonResponse
    {
        $employee = $this->employee($request);

        $count = EvaluationRequestEvaluator::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'pending')
            ->whereNotNull('reminded_at')
            ->whereHas('request', fn ($q) => $q->where('status', 'open'))
            ->count();

        return response()->json(['success' => true, 'data' => ['count' => $count]]);
    }

    public function form(Request $request, EvaluationRequestEvaluator $evaluator): BinaryFileResponse
    {
        $this->own($request, $evaluator);

        $template = $evaluator->request?->template;
        abort_unless($template && $template->path && Storage::disk('local')->exists($template->path), 404, 'The evaluation form was not found. Please contact HR.');

        return response()->download(
            Storage::disk('local')->path($template->path),
            $template->original_name,
            [
                'Content-Type' => $template->mime_type ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    public function submit(Request $request, EvaluationRequestEvaluator $evaluator): JsonResponse
    {
        $this->own($request, $evaluator);

        abort_if($evaluator->request?->status !== 'open', 422, 'This evaluation is already closed by HR.');

        $data = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg', 'max:20480'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $file = $data['document'];
        $path = $file->store('evaluation-submissions', 'local');
        abort_if($path === false, 500, 'Unable to store the uploaded form.');

        $oldPath = $evaluator->path;

        try {
            $evaluator->update([
                'status' => 'submitted',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'remarks' => $data['remarks'] ?? null,
                'submitted_at' => now(),
            ]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Evaluation submitted. Thank you!',
            'data' => $this->format($evaluator->fresh(['request.employee.department', 'request.template'])),
        ]);
    }

    public function submission(Request $request, EvaluationRequestEvaluator $evaluator): BinaryFileResponse
    {
        $this->own($request, $evaluator);
        abort_unless($evaluator->path && Storage::disk('local')->exists($evaluator->path), 404, 'No uploaded form found.');

        return response()->download(
            Storage::disk('local')->path($evaluator->path),
            $evaluator->original_name ?: basename($evaluator->path),
            ['Content-Type' => $evaluator->mime_type ?: 'application/octet-stream', 'Cache-Control' => 'private, no-store']
        );
    }

    // =====================================================

    private function format(EvaluationRequestEvaluator $e): array
    {
        $r = $e->request;
        $open = $r->status === 'open';

        return [
            'id' => $e->id,
            'reference_no' => $r->reference_no,
            'title' => $r->title,
            'instructions' => $r->instructions,
            'employee' => [
                'name' => trim("{$r->employee?->firstname} {$r->employee?->lastname}"),
                'emp_id' => (string) ($r->employee?->emp_id ?? ''),
                'department' => $r->employee?->department?->department_name,
            ],
            'form_name' => $r->template?->original_name,
            'has_form' => (bool) $r->template,
            'due_date' => $r->due_date?->format('Y-m-d'),
            'overdue' => $open && $e->status === 'pending' && $r->due_date && $r->due_date->lt(today()),
            'request_status' => $r->status,
            'status' => $e->status,
            'can_submit' => $open,
            'submitted_at' => $e->submitted_at?->toIso8601String(),
            'reminded_at' => $e->reminded_at?->toIso8601String(),
            'reminded' => $open && $e->status === 'pending' && $e->reminded_at !== null,
            'remarks' => $e->remarks,
            'file' => $e->path ? ['name' => $e->original_name, 'size' => $e->size] : null,
            'sent_at' => $e->created_at?->toIso8601String(),
        ];
    }

    private function employee(Request $request): Employee
    {
        $employee = $request->user()?->employee;
        abort_unless($employee, 404, 'No employee profile associated with this account.');

        return $employee;
    }

    /** Only the evaluator may open their own evaluation. */
    private function own(Request $request, EvaluationRequestEvaluator $evaluator): void
    {
        abort_unless((int) $evaluator->employee_id === (int) $this->employee($request)->id, 404, 'Evaluation not found.');
    }
}
