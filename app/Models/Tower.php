<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Tower extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'name', 'sort_order'];

    public function project() { return $this->belongsTo(Project::class); }
    public function floors() { return $this->hasMany(Floor::class); }
    public function units() { return $this->hasMany(Unit::class); }
}
