<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * An area where we hold face-to-face demos (e.g. Davao Region, Metro Manila).
 * Edited in Super Admin › Settings. "other" is not a row: it means outside these areas.
 */
class DemoServiceArea extends Model
{
    use CentralConnection;

    public const OTHER = 'other';

    protected $fillable = ['code', 'name', 'active', 'sort_order'];

    protected $casts = [
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    /** Codes the website form may send: active areas + "other". */
    public static function allowedCodes(): array
    {
        return static::query()->where('active', true)->pluck('code')->push(self::OTHER)->all();
    }
}
