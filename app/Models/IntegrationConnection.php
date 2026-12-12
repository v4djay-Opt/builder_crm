<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class IntegrationConnection extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
        'granted_scopes' => 'array',
        'field_map' => 'array',
        'payload' => 'array',
        'conditions' => 'array',
        'action_config' => 'array',
        'enabled' => 'boolean',
        'is_fixture' => 'boolean',
        'leased_until' => 'datetime',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
        'token_checked_at' => 'datetime',
        'last_health_check_at' => 'datetime',
    ];
}
