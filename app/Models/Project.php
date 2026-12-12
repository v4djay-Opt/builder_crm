<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'code', 'name', 'slug', 'developer', 'status', 'rera_number', 'launch_date', 'possession_date', 'address', 'city', 'state', 'latitude', 'longitude', 'description', 'amenities', 'labels', 'version'];

    protected $casts = [
        'amenities' => 'array', 'labels' => 'array',
        'launch_date' => 'date', 'possession_date' => 'date',
    ];

    public function towers() { return $this->hasMany(Tower::class); }
    public function units() { return $this->hasMany(Unit::class); }
    public function configurations() { return $this->hasMany(Configuration::class); }
}
