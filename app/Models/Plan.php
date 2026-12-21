<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A subscription plan (Starter, Pro, Business, ...).
 */
class Plan extends Model
{
    use CentralConnection, SoftDeletes;

    /** Modules a plan can open (same names as the frontend). */
    public const MODULES = [
        'Employees', 'Timekeeping', 'Schedules', 'Leave Management', 'Payroll',
        'Contributions', 'Loans', 'Holiday Management', 'Approval Center',
        'Official Business', 'Work From Home', 'Documents', 'Government Reports',
        'Employee Lifecycle', 'Evaluations', 'Company Policies', 'Roles & Permissions',
        'Employee Portal', 'Reports & Analytics',
    ];

    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'price',
        'max_employees',
        'highlights',
        'modules',
        'is_popular',
        'badge',
        'is_active',
        'discount_percent',
        'discount_label',
        'discount_ends_at',
        'sort_order',
    ];

    protected $hidden = ['deleted_at'];

    protected $appends = ['is_discount_active', 'effective_price'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'max_employees' => 'integer',
            'highlights' => 'array',
            'modules' => 'array',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'discount_percent' => 'integer',
            'discount_ends_at' => 'date:Y-m-d',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // A new plan gets a unique slug from its name ("Pro Plus" → "pro-plus", "pro-plus-2", ...).
        static::creating(function (Plan $plan) {
            if (! $plan->slug) {
                $plan->slug = static::uniqueSlug($plan->name);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $n = 2;
        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }

    /** Plans shown on the website, in display order. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('price')->orderBy('id');
    }

    /** The promo counts only when it has a % and has not ended yet. */
    protected function isDiscountActive(): Attribute
    {
        return Attribute::get(fn () => $this->discount_percent > 0
            && (! $this->discount_ends_at || $this->discount_ends_at->endOfDay()->isFuture()));
    }

    /** Monthly price after the promo (bills issued while the promo is on use this). */
    protected function effectivePrice(): Attribute
    {
        return Attribute::get(fn () => $this->is_discount_active
            ? round($this->price * (1 - $this->discount_percent / 100))
            : $this->price);
    }
}
