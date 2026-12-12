<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function members()
    {
        return $this->belongsToMany(Membership::class, 'team_members')
            ->wherePivot('tenant_id', $this->tenant_id)
            ->withTimestamps();
    }
}
