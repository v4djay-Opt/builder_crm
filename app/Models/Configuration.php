<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'name', 'type', 'carpet_area', 'built_up_area', 'super_area', 'area_unit'];

    public function project() { return $this->belongsTo(Project::class); }
}
