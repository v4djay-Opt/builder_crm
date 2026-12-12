<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\Lead;
use App\Models\SiteVisit;

/**
 * Lead score 0–100 with explainable reasons (docs/06):
 * budget match +25, project match +20, verified contact +15, completed visit +25, responsive +15.
 * Hot >= 70, Warm >= 40, else Cold. No inferred protected attributes.
 */
class ScoringService
{
    public function score(Lead $lead): void
    {
        $score = 0;
        $reasons = [];

        if ($lead->budget_min_paise || $lead->budget_max_paise) {
            $score += 25;
            $reasons[] = ['key' => 'budget', 'points' => 25, 'label' => 'Budget range provided'];
        }
        if ($lead->project_id) {
            $score += 20;
            $reasons[] = ['key' => 'project', 'points' => 20, 'label' => 'Project interest identified'];
        }
        $contact = $lead->contact;
        if ($contact && ($contact->phone_e164 || $contact->email)) {
            $score += 15;
            $reasons[] = ['key' => 'contact', 'points' => 15, 'label' => 'Valid contact details'];
        }
        if (SiteVisit::where('lead_id', $lead->id)->where('status', 'completed')->exists()) {
            $score += 25;
            $reasons[] = ['key' => 'visit', 'points' => 25, 'label' => 'Completed site visit'];
        }
        $responsive = $lead->activities()->whereIn('type', ['call_connected', 'whatsapp_reply', 'email_reply'])->exists()
            || ($lead->stage && in_array($lead->stage->system_key, ['contacted', 'qualified', 'visit_planned', 'visit_done', 'negotiation', 'booking_pending'], true));
        if ($responsive) {
            $score += 15;
            $reasons[] = ['key' => 'responsive', 'points' => 15, 'label' => 'Responsive engagement'];
        }

        $priority = $score >= 70 ? 'hot' : ($score >= 40 ? 'warm' : 'cold');
        $lead->forceFill(['score' => $score, 'score_reasons' => $reasons, 'priority' => $priority])->save();
    }
}
