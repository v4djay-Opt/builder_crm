<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function project() { return $this->belongsTo(Project::class); }
    public function lead() { return $this->belongsTo(Lead::class); }
    public function instalments() { return $this->hasMany(Instalment::class)->orderBy('sort_order'); }
    public function approvals() { return $this->hasMany(BookingApproval::class)->orderBy('created_at'); }
    public function createdBy() { return $this->belongsTo(Membership::class, 'created_by_membership_id'); }
    public function approvedBy() { return $this->belongsTo(Membership::class, 'approved_by_membership_id'); }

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
