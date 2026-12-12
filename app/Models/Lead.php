<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function project() { return $this->belongsTo(Project::class); }
    public function configuration() { return $this->belongsTo(Configuration::class); }
    public function owner() { return $this->belongsTo(Membership::class, 'owner_membership_id'); }
    public function team() { return $this->belongsTo(Team::class); }
    public function stage() { return $this->belongsTo(PipelineStage::class, 'stage_id'); }
    public function activities() { return $this->hasMany(LeadActivity::class)->orderBy('created_at'); }
    public function followUps() { return $this->hasMany(FollowUp::class); }
    public function siteVisits() { return $this->hasMany(SiteVisit::class); }
    public function submissions() { return $this->hasMany(LeadSubmission::class); }

    protected $casts = [
        'payload' => 'array',
        'data' => 'array',
        'options' => 'array',
        'custom_fields' => 'array',
        'score_reasons' => 'array',
        'enabled' => 'boolean',
        'active' => 'boolean',
        'is_terminal' => 'boolean',
        'is_system' => 'boolean',
        'due_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'next_followup_at' => 'datetime',
        'old_due_at' => 'datetime',
        'new_due_at' => 'datetime',
        'old_scheduled_at' => 'datetime',
        'new_scheduled_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];
}
