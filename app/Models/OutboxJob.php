<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class OutboxJob extends Model
{
    use HasUuid;

    protected $fillable = ['tenant_id', 'event_key', 'job_class', 'payload', 'status', 'attempts', 'available_at', 'claimed_at', 'lease_owner'];

    protected $casts = ['payload' => 'array', 'available_at' => 'datetime', 'claimed_at' => 'datetime'];
}
