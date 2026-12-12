<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\Contact;
use App\Models\DuplicateCandidate;
use App\Models\Lead;
use App\Models\LeadSubmission;
use App\Models\PipelineStage;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Single intake path for manual, provider, website, partner and import leads (docs/06).
 * Every submission recorded once; dedupe attaches only on deterministic exact match,
 * otherwise routes a duplicate candidate to review. Never drops data, never merges tenants.
 */
class LeadIntakeService
{
    public function __construct(
        private ScoringService $scoring,
        private AssignmentService $assignment,
    ) {}

    /**
     * @param  array{name:string,phone?:?string,email?:?string,project_id?:?string,...}  $data
     */
    public function submit(array $data, string $channel, ?string $externalId = null, array $rawPayload = [], ?string $idempotencyKey = null): LeadSubmission
    {
        $tenantId = app(TenantContext::class)->requireTenantId();

        return DB::transaction(function () use ($data, $channel, $externalId, $rawPayload, $idempotencyKey, $tenantId) {
            // Idempotent replay: same channel+external id returns the original submission.
            if ($externalId) {
                $existing = LeadSubmission::where('intake_channel', $channel)->where('external_id', $externalId)->first();
                if ($existing) {
                    return $existing;
                }
            }
            if ($idempotencyKey) {
                $existing = LeadSubmission::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $submission = new LeadSubmission([
                'intake_channel' => $channel,
                'external_id' => $externalId,
                'payload' => $rawPayload ?: $data,
                'idempotency_key' => $idempotencyKey,
            ]);
            $submission->tenant_id = $tenantId;

            $name = trim((string) ($data['name'] ?? ''));
            $phoneE164 = PhoneNumber::normalize($data['phone'] ?? null);
            $email = strtolower(trim((string) ($data['email'] ?? ''))) ?: null;
            if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = null;
            }

            // Intelligible name + valid contact required; otherwise preserved in Needs Review.
            if ($name === '' || mb_strlen($name) < 2 || (! $phoneE164 && ! $email)) {
                $submission->forceFill([
                    'resolution' => 'needs_review',
                    'review_reason' => $name === '' || mb_strlen($name) < 2 ? 'missing or unintelligible name' : 'no valid phone or email',
                ])->save();

                return $submission;
            }

            $projectId = $data['project_id'] ?? null;

            // Deterministic exact-match dedupe: same normalized contact + same project + open lead.
            $candidates = $this->findMatches($tenantId, $phoneE164, $email, $projectId);
            $exact = $candidates['exact'];
            $fuzzy = $candidates['fuzzy'];

            if ($exact) {
                // attach to existing lead — ownership never overwritten
                $submission->forceFill(['lead_id' => $exact->id, 'resolution' => 'attached'])->save();
                LeadActivityService::record($exact->id, 'submission_attached', ['submission_id' => $submission->id, 'channel' => $channel]);

                return $submission;
            }

            // Create contact + lead.
            $contact = $this->findOrCreateContact($tenantId, $name, $phoneE164, $data['phone'] ?? null, $email);
            $lead = new Lead([
                'contact_id' => $contact->id,
                'project_id' => $projectId,
                'configuration_id' => $data['configuration_id'] ?? null,
                'team_id' => $data['team_id'] ?? null,
                'source' => $data['source'] ?? 'manual',
                'source_label' => $data['source_label'] ?? null,
                'budget_min_paise' => $data['budget_min_paise'] ?? null,
                'budget_max_paise' => $data['budget_max_paise'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'purchase_timeline' => $data['purchase_timeline'] ?? null,
                'location_preference' => $data['location_preference'] ?? null,
                'custom_fields' => $data['custom_fields'] ?? null,
                'stage_id' => $this->defaultStageId($tenantId),
                'status' => 'open',
            ]);
            $lead->tenant_id = $tenantId;
            $lead->save();

            $this->scoring->score($lead);
            $owner = $this->assignment->assign($lead);
            $lead->refresh();

            // automation rules fire after scoring/assignment so owner-based actions work
            try {
                app(\App\Domain\Automation\AutomationEngine::class)->fire('lead.created', $lead);
            } catch (\Throwable $automationError) {
                report($automationError); // automation failure never blocks intake
            }

            LeadActivityService::record($lead->id, 'created', [
                'channel' => $channel, 'source' => $lead->source, 'owner' => $owner?->id,
            ]);

            $submission->forceFill(['lead_id' => $lead->id, 'resolution' => 'created'])->save();

            // Fuzzy/same-contact-different-project candidates go to review; never auto-merged.
            foreach ($fuzzy as [$matchLead, $matchType]) {
                $dupe = new DuplicateCandidate([
                    'lead_id' => $lead->id,
                    'submission_id' => $submission->id,
                    'match_type' => $matchType,
                ]);
                $dupe->tenant_id = $tenantId;
                $dupe->save();
            }

            return $submission;
        });
    }

    /** @return array{exact:?Lead,fuzzy:array} */
    private function findMatches(string $tenantId, ?string $phone, ?string $email, ?string $projectId): array
    {
        $exact = null;
        $fuzzy = [];
        if (! $phone && ! $email) {
            return ['exact' => null, 'fuzzy' => []];
        }

        $contacts = Contact::where(function ($q) use ($phone, $email) {
            if ($phone) {
                $q->orWhere('phone_e164', $phone);
            }
            if ($email) {
                $q->orWhere('email', $email);
            }
        })->get();

        foreach ($contacts as $contact) {
            $openLeads = Lead::where('contact_id', $contact->id)->whereIn('status', ['open', 'unassigned', 'review'])->get();
            foreach ($openLeads as $lead) {
                $sameProject = ($lead->project_id === $projectId) || (! $lead->project_id && ! $projectId);
                $phoneExact = $phone && $contact->phone_e164 === $phone;
                $emailExact = $email && $contact->email === $email;
                if ($sameProject && ($phoneExact || $emailExact)) {
                    $exact = $exact ?? $lead;
                } else {
                    $fuzzy[] = [$lead, $sameProject ? 'fuzzy' : ($phoneExact ? 'exact_phone' : 'exact_email')];
                }
            }
        }

        return ['exact' => $exact, 'fuzzy' => $fuzzy];
    }

    private function findOrCreateContact(string $tenantId, string $name, ?string $phone, ?string $phoneRaw, ?string $email): Contact
    {
        $existing = Contact::where(function ($q) use ($phone, $email) {
            if ($phone) {
                $q->orWhere('phone_e164', $phone);
            }
            if ($email) {
                $q->orWhere('email', $email);
            }
        })->first();

        if ($existing) {
            return $existing;
        }

        $contact = new Contact([
            'name' => $name,
            'phone_e164' => $phone,
            'phone_raw' => $phoneRaw,
            'email' => $email,
        ]);
        $contact->tenant_id = $tenantId;
        $contact->save();

        return $contact;
    }

    private function defaultStageId(string $tenantId): ?string
    {
        return PipelineStage::where('system_key', 'new')->value('id');
    }
}
