<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function lead() { return $this->belongsTo(Lead::class); }
    public function owner() { return $this->belongsTo(Membership::class, 'owner_membership_id'); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function coApplicants() { return $this->hasMany(CustomerCoApplicant::class); }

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
