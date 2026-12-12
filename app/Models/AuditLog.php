<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasUuid;

    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'actor_user_id', 'actor_membership_id', 'action', 'entity_type', 'entity_id', 'meta', 'outcome', 'reason', 'request_id', 'ip'];

    protected $casts = ['meta' => 'array'];
}
