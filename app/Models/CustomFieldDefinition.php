<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CustomFieldDefinition extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'data' => 'array',
        'options' => 'array',
        'custom_fields' => 'array',
        'score_reasons' => 'array',
        'enabled' => 'boolean',
        'active' => 'boolean',
        'is_terminal' => 'boolean',
        'is_system' => 'boolean',
        'due_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'next_followup_at' => 'datetime',
        'old_due_at' => 'datetime',
        'new_due_at' => 'datetime',
        'old_scheduled_at' => 'datetime',
        'new_scheduled_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];
}
