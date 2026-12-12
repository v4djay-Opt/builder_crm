<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class UnitStatusHistory extends Model
{
    use HasUuid;

    public const UPDATED_AT = null;

    protected $table = 'unit_status_history';

    protected $fillable = ['tenant_id', 'unit_id', 'from_status', 'to_status', 'actor_membership_id', 'reason'];
}
