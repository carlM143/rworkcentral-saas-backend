<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Platform owner account for the Super Admin portal.
 * Not a company user: its tokens only work on /api/super-admin/*
 * (see AppServiceProvider: Sanctum::authenticateAccessTokensUsing).
 */
class SuperAdmin extends Authenticatable
{
    use CentralConnection, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }
}
