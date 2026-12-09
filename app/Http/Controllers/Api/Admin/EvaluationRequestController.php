<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EvaluationRequest;
use App\Models\EvaluationRequestEvaluator;
use App\Models\EvaluationTemplate;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Evaluations › Send Evaluation (admin).
 *
 * HR picks an evaluation template (form file), the employee to evaluate and
 * at least 3 evaluators. Evaluators are notified, download the form in the
 * Employee Portal, fill it up and upload it back.
 *
 *   GET    /admin/evaluation-requests?search=&status=open|closed|completed&page=&per_page=
 *   GET    /admin/evaluation-requests/options
 *   POST   /admin/evaluation-requests
 *   GET    /admin/evaluation-requests/{evaluationRequest}
 *   POST   /admin/evaluation-requests/{evaluationRequest}/remind
 *   PATCH  /admin/evaluation-requests/{evaluationRequest}/close
 *   PATCH  /admin/evaluation-requests/{evaluationRequest}/reopen
 *   DELETE /admin/evaluation-requests/{evaluationRequest}
 *   GET    /admin/evaluation-requests/evaluators/{evaluator}/download
 */
class EvaluationRequestController extends Controller
{
    public const MIN_EVALUATORS = 3;

    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['open', 'closed', 'completed'])],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $query = EvaluationRequest::query()
            ->with(['employee:id,emp_id,firstname,lastname,department_id', 'employee.department:id,department_name', 'template:id,title,template_code'])
            ->withCount([
                'evaluators',
                'evaluators as submitted_count' => fn ($q) => $q->where('status', 'submitted'),
            ])
            ->withMax('evaluators', 'reminded_at')
            ->when($data['search'] ?? null, function ($q, $term) {
                $like = '%'.trim($term).'%';
                $q->where(fn ($w) => $w
                    ->where('title', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhereHas('employee', fn ($e) => $e
                        ->where('firstname', 'like', $like)
                        ->orWhere('lastname', 'like', $like)
                        ->orWhere('emp_id', 'like', $like)
                        ->orWhereRaw("CONCAT(firstname, ' ', lastname) LIKE ?", [$like])));
            });

        $status = $data['status'] ?? null;
        if ($status === 'closed') {
            $query->where('status', 'closed');
        } elseif ($status === 'open') {
            $query->where('status', 'open')
                ->whereHas('evaluators', fn ($q) => $q->where('status', 'pending'));
        } elseif ($status === 'completed') {
            $query->whereDoesntHave('evaluators', fn ($q) => $q->where('status', 'pending'));
        }

        $page = $query->latest('id')->paginate($data['per_page'] ?? 10);

        $all = EvaluationRequest::query()->withCount([
            'evaluators',
            'evaluators as submitted_count' => fn ($q) => $q->where('status', 'submitted'),
        ])->get(['id', 'status']);

        return response()->json([
            'success' => true,
            'message' => 'Evaluations retrieved.',
            'data' => [
                'rows' => collect($page->items())->map(fn (EvaluationRequest $r) => $this->row($r)),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem() ?? 0,
                    'to' => $page->lastItem() ?? 0,
                ],
                'stats' => [
                    'total' => $all->count(),
                    'in_progress' => $all->filter(fn ($r) => $r->status === 'open' && $r->submitted_count < $r->evaluators_count)->count(),
                    'completed' => $all->filter(fn ($r) => $r->evaluators_count > 0 && $r->submitted_count >= $r->evaluators_count)->count(),
                    'pending_forms' => (int) $all->where('status', 'open')->sum(fn ($r) => $r->evaluators_count - $r->submitted_count),
                ],
            ],
        ]);
    }

    /**
     * Send Evaluation form: active templates, companies, their departments and
     * active employees (with department and company), so the form can filter
     * Company → Department → Employees.
     */
    public function options(): JsonResponse
    {
        $templates = EvaluationTemplate::query()
            ->where('status', true)
            ->orderBy('title')
            ->get(['id', 'template_code', 'title', 'category', 'original_name']);

        $companies = DB::table('companies')
            ->orderBy('company_name')
            ->get(['id', 'company_name'])
            ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->company_name]);

        $departments = DB::table('departments')
            ->orderBy('department_name')
            ->get(['id', 'department_name', 'company_id'])
            ->map(fn ($d) => [
                'id' => (int) $d->id,
                'name' => $d->department_name,
                'company_id' => $d->company_id ? (int) $d->company_id : null,
            ]);

        $companyOf = $departments->pluck('company_id', 'id');

        $employees = Employee::query()
            ->where('status', true)
            ->with('department:id,department_name')
            ->orderBy('lastname')
            ->orderBy('firstname')
            ->get(['id', 'emp_id', 'firstname', 'lastname', 'department_id'])
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'emp_id' => (string) $e->emp_id,
                'name' => trim("{$e->firstname} {$e->lastname}"),
                'department_id' => $e->department_id ? (int) $e->department_id : null,
                'department' => $e->department?->department_name,
                'company_id' => $e->department_id ? ($companyOf[$e->department_id] ?? null) : null,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'templates' => $templates,
                'companies' => $companies,
                'departments' => $departments,
                'employees' => $employees,
                'min_evaluators' => self::MIN_EVALUATORS,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'evaluation_template_id' => ['required', 'integer', Rule::exists('evaluation_templates', 'id')->where('status', true)],
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('status', true)],
            'evaluator_ids' => ['required', 'array', 'min:'.self::MIN_EVALUATORS, 'max:50'],
            'evaluator_ids.*' => ['integer', 'distinct', Rule::exists('employees', 'id')->where('status', true)],
            'title' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ], [
            'evaluator_ids.min' => 'Choose at least '.self::MIN_EVALUATORS.' evaluators.',
        ]);

        $evaluatorIds = collect($data['evaluator_ids'])->map(fn ($id) => (int) $id)->unique()->values();

        if ($evaluatorIds->contains((int) $data['employee_id'])) {
            throw ValidationException::withMessages([
                'evaluator_ids' => 'The employee being evaluated cannot be one of the evaluators.',
            ]);
        }

        $template = EvaluationTemplate::findOrFail($data['evaluation_template_id']);
        $employee = Employee::findOrFail($data['employee_id']);
        $employeeName = trim("{$employee->firstname} {$employee->lastname}");

        $evaluation = DB::transaction(function () use ($data, $template, $employee, $employeeName, $evaluatorIds, $request) {
            $evaluation = EvaluationRequest::create([
                'reference_no' => $this->referenceNo(),
                'evaluation_template_id' => $template->id,
                'title' => trim((string) ($data['title'] ?? '')) ?: "{$template->title} — {$employeeName}",
                'employee_id' => $employee->id,
                'instructions' => $data['instructions'] ?? null,
                'status' => 'open',
                'created_by' => $request->user()?->id,
            ]);

            foreach ($evaluatorIds as $id) {
                $evaluation->evaluators()->create(['employee_id' => $id, 'status' => 'pending']);
            }

            return $evaluation;
        });

        foreach ($evaluation->evaluators as $evaluator) {
            $this->notifyEvaluator($evaluation, $evaluator, $employeeName, false);
        }

        return response()->json([
            'success' => true,
            'message' => "Evaluation sent to {$evaluatorIds->count()} evaluator(s).",
            'data' => $this->detail($evaluation->fresh()),
        ], 201);
    }

    public function show(EvaluationRequest $evaluationRequest): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->detail($evaluationRequest),
        ]);
    }

    /** Notify evaluators who have not submitted yet. */
    public function remind(EvaluationRequest $evaluationRequest): JsonResponse
    {
        abort_if($evaluationRequest->status !== 'open', 422, 'This evaluation is closed.');

        $pending = $evaluationRequest->evaluators()->where('status', 'pending')->get();

        if ($pending->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Every evaluator has already submitted.']);
        }

        $employee = $evaluationRequest->employee;
        $name = trim("{$employee?->firstname} {$employee?->lastname}");

        foreach ($pending as $evaluator) {
            $this->notifyEvaluator($evaluationRequest, $evaluator, $name, true);
            $evaluator->update(['reminded_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => "Reminder sent to {$pending->count()} evaluator(s).",
        ]);
    }

    /** Stop accepting forms (pending evaluators can no longer upload). */
    public function close(EvaluationRequest $evaluationRequest): JsonResponse
    {
        $evaluationRequest->update(['status' => 'closed', 'closed_at' => now()]);

        return response()->json(['success' => true, 'message' => 'Evaluation closed.', 'data' => $this->detail($evaluationRequest)]);
    }

    public function reopen(EvaluationRequest $evaluationRequest): JsonResponse
    {
        $evaluationRequest->update(['status' => 'open', 'closed_at' => null]);

        return response()->json(['success' => true, 'message' => 'Evaluation reopened.', 'data' => $this->detail($evaluationRequest)]);
    }

    public function destroy(EvaluationRequest $evaluationRequest): JsonResponse
    {
        $paths = $evaluationRequest->evaluators()->whereNotNull('path')->pluck('path');
        $evaluationRequest->delete();

        foreach ($paths as $path) {
            Storage::disk('local')->delete($path);
        }

        return response()->json(['success' => true, 'message' => 'Evaluation deleted.']);
    }

    /** Download an evaluator's filled-up form. */
    public function downloadSubmission(EvaluationRequestEvaluator $evaluator): BinaryFileResponse
    {
        abort_unless($evaluator->path && Storage::disk('local')->exists($evaluator->path), 404, 'The filled-up form was not found.');

        return response()->download(
            Storage::disk('local')->path($evaluator->path),
            $evaluator->original_name ?: basename($evaluator->path),
            [
                'Content-Type' => $evaluator->mime_type ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    // =====================================================

    private function notifyEvaluator(EvaluationRequest $evaluation, EvaluationRequestEvaluator $evaluator, string $employeeName, bool $reminder): void
    {
        $this->notifications->toEmployee(
            employeeId: (int) $evaluator->employee_id,
            category: 'evaluation',
            title: $reminder ? 'Reminder: evaluation to fill up' : 'New evaluation to fill up',
            message: "Please fill up the evaluation for {$employeeName}.",
            url: '/employee/evaluations',
            level: $reminder ? 'warning' : 'success',
            subjectType: 'evaluation_request',
            subjectId: $evaluation->id,
        );
    }

    private function referenceNo(): string
    {
        do {
            $no = 'EVAL-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (EvaluationRequest::where('reference_no', $no)->exists());

        return $no;
    }

    private function row(EvaluationRequest $r): array
    {
        $total = (int) ($r->evaluators_count ?? 0);
        $submitted = (int) ($r->submitted_count ?? 0);

        return [
            'id' => $r->id,
            'reference_no' => $r->reference_no,
            'title' => $r->title,
            'template' => $r->template ? ['id' => $r->template->id, 'title' => $r->template->title, 'code' => $r->template->template_code] : null,
            'employee' => [
                'id' => $r->employee_id,
                'emp_id' => (string) ($r->employee?->emp_id ?? ''),
                'name' => trim("{$r->employee?->firstname} {$r->employee?->lastname}"),
                'department' => $r->employee?->department?->department_name,
            ],
            'due_date' => $r->due_date?->format('Y-m-d'),
            'overdue' => $r->status === 'open' && $r->due_date && $r->due_date->lt(today()) && $submitted < $total,
            'status' => $r->status,
            'progress_status' => $r->status === 'closed' ? 'closed' : ($total > 0 && $submitted >= $total ? 'completed' : 'in_progress'),
            'evaluators_count' => $total,
            'submitted_count' => $submitted,
            'created_at' => $r->created_at?->toIso8601String(),
            'last_reminded_at' => $r->evaluators_max_reminded_at
                ? \Illuminate\Support\Carbon::parse($r->evaluators_max_reminded_at)->toIso8601String()
                : null,
        ];
    }

    private function detail(EvaluationRequest $r): array
    {
        $r->load([
            'employee:id,emp_id,firstname,lastname,department_id',
            'employee.department:id,department_name',
            'template:id,title,template_code,original_name',
            'creator:id,name',
            'evaluators.employee:id,emp_id,firstname,lastname,department_id',
            'evaluators.employee.department:id,department_name',
        ])->loadCount([
            'evaluators',
            'evaluators as submitted_count' => fn ($q) => $q->where('status', 'submitted'),
        ]);

        return $this->row($r) + [
            'instructions' => $r->instructions,
            'created_by' => $r->creator?->name,
            'closed_at' => $r->closed_at?->toIso8601String(),
            'evaluators' => $r->evaluators
                ->sortBy(fn ($e) => [$e->status === 'submitted' ? 1 : 0, $e->employee?->lastname])
                ->values()
                ->map(fn (EvaluationRequestEvaluator $e) => [
                    'id' => $e->id,
                    'employee' => [
                        'id' => $e->employee_id,
                        'emp_id' => (string) ($e->employee?->emp_id ?? ''),
                        'name' => trim("{$e->employee?->firstname} {$e->employee?->lastname}"),
                        'department' => $e->employee?->department?->department_name,
                    ],
                    'status' => $e->status,
                    'submitted_at' => $e->submitted_at?->toIso8601String(),
                    'reminded_at' => $e->reminded_at?->toIso8601String(),
                    'remarks' => $e->remarks,
                    'file' => $e->path ? ['name' => $e->original_name, 'size' => $e->size] : null,
                ]),
        ];
    }
}
