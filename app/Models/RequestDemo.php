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

    protected $table = 'request_demo';

    protected $fillable = [
        'name',
        'company_email',
        'company_phone',
        'company_name',
        'address',
        'preferred_date',
        'preferred_time',
        'current_system',
        'message',
        'method',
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
