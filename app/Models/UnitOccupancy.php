<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class UnitOccupancy extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'unit_id', 'kind', 'hold_id', 'booking_id', 'expires_at'];

    protected $casts = ['expires_at' => 'datetime'];
}
