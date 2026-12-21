<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A company admin's request to move to another plan; the Super Admin applies or dismisses it.
 */
class PlanChangeRequest extends Model
{
    use CentralConnection;

    public const STATUS_PENDING = 'pending';
    public const STATUS_DONE = 'done';
    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'tenant_id',
        'from_plan_id',
        'to_plan_id',
        'requested_by_name',
        'requested_by_email',
        'status',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function toPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'to_plan_id')->withTrashed();
    }

    public function fromPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'from_plan_id')->withTrashed();
    }
}
