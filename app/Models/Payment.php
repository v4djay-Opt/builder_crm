<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function booking() { return $this->belongsTo(Booking::class); }
    public function allocations() { return $this->hasMany(PaymentAllocation::class); }
    public function receipt() { return $this->hasOne(Receipt::class); }
    public function postedBy() { return $this->belongsTo(Membership::class, 'posted_by_membership_id'); }
    public function reversalOf() { return $this->belongsTo(Payment::class, 'reversal_of_id'); }

    protected $casts = [
        'payment_date' => 'date',
        'due_date' => 'date',
        'snapshot' => 'array',
        'is_draft' => 'boolean',
    ];
}
