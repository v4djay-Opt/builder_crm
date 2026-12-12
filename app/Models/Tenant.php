<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasUuid;

    protected $fillable = ['name', 'slug', 'timezone', 'currency', 'branding', 'settings', 'is_active', 'is_demo'];

    protected $casts = [
        'branding' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
        'is_demo' => 'boolean',
    ];

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }
}
