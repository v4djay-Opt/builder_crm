<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ConstructionMilestone extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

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

    public function project() : \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function tower() : \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tower::class, 'tower_id');
    }
}
