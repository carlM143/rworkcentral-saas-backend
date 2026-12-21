<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A message sent from the public website Contact page.
 */
class Inquiry extends Model
{
    public const TOPICS = ['pricing', 'support', 'other'];

    public const STATUSES = ['new', 'contacted', 'closed'];

    public const SIZES = ['1–10', '11–25', '26–50', '51–100', '101–300', '300+'];

    protected $table = 'inquiries';

    protected $fillable = [
        'topic',
        'name',
        'company',
        'email',
        'phone',
        'company_size',
        'message',
        'status',
        'note',
    ];
}
