<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PartnerCommission extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function partner() { return $this->belongsTo(Partner::class); }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function payouts() { return $this->hasMany(PartnerPayout::class, 'commission_id'); }

    protected $casts = [
        'project_ids' => 'array',
        'consent_confirmed' => 'boolean',
        'reviewed_at' => 'datetime',
        'expires_at' => 'datetime',
        'approved_at' => 'datetime',
        'sla_due_at' => 'datetime',
        'payout_date' => 'date',
        'planned_date' => 'date',
        'actual_date' => 'date',
        'signed_at' => 'date',
        'handover_date' => 'date',
        'final_dues_cleared' => 'boolean',
        'kyc_complete' => 'boolean',
        'agreement_signed' => 'boolean',
        'inspection_done' => 'boolean',
        'documents_complete' => 'boolean',
    ];

    public function registration() : \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PartnerRegistration::class, 'partner_registration_id');
    }
}
