<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A company (customer) with its own database. Lives in the central database.
 * The id is the tenant code (TEN-0001).
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    // The id is the string code (TEN-0001), never an auto-increment integer.
    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        'paid_until' => 'date',
    ];

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'company_name',
            'admin_name',
            'admin_email',
            'mobile',
            'plan_id',
            'status',
            'paid_until',
            'database',
            'created_at',
            'updated_at',
        ];
    }

    /** open | pending | ended */
    public function accessState(): string
    {
        if ($this->status === self::STATUS_PENDING) {
            return 'pending';
        }

        if ($this->status === self::STATUS_ACTIVE
            && $this->paid_until !== null
            && $this->paid_until->toDateString() >= now()->toDateString()) {
            return 'open';
        }

        return 'ended';
    }

    /** Next free code: TEN- plus (highest numeric part + 1), 4 digits. */
    public static function nextCode(): string
    {
        $max = 0;

        foreach (static::query()->pluck('id') as $id) {
            if (preg_match('/^TEN-(\d+)$/', (string) $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return 'TEN-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TenantPayment::class);
    }

    public function planRequests(): HasMany
    {
        return $this->hasMany(PlanChangeRequest::class);
    }
}
