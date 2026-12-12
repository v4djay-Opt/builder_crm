<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Demand extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function booking() { return $this->belongsTo(Booking::class); }
    public function instalment() { return $this->belongsTo(Instalment::class); }

    protected $casts = [
        'payment_date' => 'date',
        'due_date' => 'date',
        'snapshot' => 'array',
        'is_draft' => 'boolean',
    ];
}
