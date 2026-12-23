<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A demo request sent from the public website.
 */
class RequestDemo extends Model
{
    use CentralConnection;

    public const METHODS = ['virtual', 'face_to_face'];

    /** How they would like to pay (optional on the form). */
    public const PAYMENT_TYPES = ['subscription', 'one_time', 'not_sure'];

    /** Estimated number of employees (same buckets as the website form). */
    public const COMPANY_SIZES = ['1-10', '11-25', '26-50', '51-100', '101-300', '300+'];

    // Face-to-face visit areas live in demo_service_areas (Super Admin › Settings).
    // visit_area saves the area's code, or "other" = outside the areas we cover.

    protected $table = 'request_demo';

    protected $fillable = [
        'name',
        'company_email',
        'company_phone',
        'company_name',
        'company_size',
        'address',
        'preferred_date',
        'preferred_time',
        'current_system',
        'message',
        'method',
        'payment_type',
        'visit_area',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date:Y-m-d',
            'preferred_time' => 'datetime:Y-m-d H:i',
            'status' => 'boolean',
        ];
    }
}
