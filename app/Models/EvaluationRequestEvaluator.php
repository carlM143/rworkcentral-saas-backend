<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationRequestEvaluator extends Model
{
    protected $fillable = [
        'evaluation_request_id',
        'employee_id',
        'status',
        'path',
        'original_name',
        'mime_type',
        'size',
        'remarks',
        'submitted_at',
        'reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'submitted_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(EvaluationRequest::class, 'evaluation_request_id');
    }

    /** The evaluator. */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}