<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class UnitHold extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'unit_id', 'lead_id', 'customer_id', 'actor_membership_id', 'status', 'starts_at', 'expires_at', 'ended_at', 'end_reason'];

    protected $casts = ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'ended_at' => 'datetime'];

    public function unit() { return $this->belongsTo(Unit::class); }
}
