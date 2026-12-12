<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'tower_id', 'floor_id', 'configuration_id', 'unit_number', 'status', 'carpet_area', 'super_area', 'facing', 'attributes', 'version'];

    protected $casts = ['attributes' => 'array'];

    public function project() { return $this->belongsTo(Project::class); }
    public function tower() { return $this->belongsTo(Tower::class); }
    public function floor() { return $this->belongsTo(Floor::class); }
    public function configuration() { return $this->belongsTo(Configuration::class); }

    public function priceVersions() { return $this->hasMany(UnitPriceVersion::class); }

    public function currentPrice()
    {
        return $this->hasOne(UnitPriceVersion::class)->where('effective_at', '<=', now())->orderByDesc('effective_at')->orderByDesc('created_at');
    }
}
