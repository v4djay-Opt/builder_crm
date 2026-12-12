<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function payment() { return $this->belongsTo(Payment::class); }

    protected $casts = [
        'payment_date' => 'date',
        'due_date' => 'date',
        'snapshot' => 'array',
        'is_draft' => 'boolean',
    ];
}
