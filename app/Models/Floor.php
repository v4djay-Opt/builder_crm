<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Floor extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'tower_id', 'name', 'level_number'];

    public function tower() { return $this->belongsTo(Tower::class); }
    public function units() { return $this->hasMany(Unit::class); }
}
