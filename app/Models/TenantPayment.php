<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A subscription payment recorded by a Super Admin for a tenant.
 */
class TenantPayment extends Model
{
    use CentralConnection;

    protected $fillable = [
        'tenant_id',
        'amount',
        'months',
        'paid_at',
        'period_start',
        'period_end',
        'method',
        'reference',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'months' => 'integer',
            'paid_at' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
