<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class UnitPriceVersion extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'unit_id', 'base_amount_paise', 'plc_paise', 'parking_paise', 'other_charges_paise', 'rate_per_area', 'effective_at', 'actor_membership_id', 'source'];

    protected $casts = ['effective_at' => 'datetime', 'base_amount_paise' => 'integer', 'plc_paise' => 'integer', 'parking_paise' => 'integer', 'other_charges_paise' => 'integer'];

    public function totalPaise(): int
    {
        return $this->base_amount_paise + $this->plc_paise + $this->parking_paise + $this->other_charges_paise;
    }
}
