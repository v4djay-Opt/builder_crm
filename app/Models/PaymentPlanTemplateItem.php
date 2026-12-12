<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PaymentPlanTemplateItem extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'kyc_meta' => 'array',
        'price_snapshot' => 'array',
        'plan_snapshot' => 'array',
        'active' => 'boolean',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'cancellation_requested_at' => 'datetime',
        'due_date' => 'date',
    ];
}
