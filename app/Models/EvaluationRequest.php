<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationRequest extends Model
{
    protected $fillable = [
        'reference_no',
        'evaluation_template_id',
        'title',
        'employee_id',
        'instructions',
        'due_date',
        'status',
        'created_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'closed_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EvaluationTemplate::class, 'evaluation_template_id');
    }

    /** The employee being evaluated. */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function evaluators(): HasMany
    {
        return $this->hasMany(EvaluationRequestEvaluator::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}