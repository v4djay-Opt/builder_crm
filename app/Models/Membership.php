<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    use HasUuid;

    protected $fillable = ['tenant_id', 'user_id', 'is_active', 'is_partner_portal', 'last_login_at'];

    protected $casts = ['is_active' => 'boolean', 'is_partner_portal' => 'boolean', 'last_login_at' => 'datetime'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'membership_roles')
            ->wherePivot('tenant_id', $this->tenant_id)
            ->withTimestamps();
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->wherePivot('tenant_id', $this->tenant_id)
            ->withTimestamps();
    }
}
