<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'membership_id', 'kind', 'severity', 'title', 'body', 'link', 'dedupe_key', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];
}
