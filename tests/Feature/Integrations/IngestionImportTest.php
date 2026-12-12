<?php

declare(strict_types=1);

namespace Tests\Feature\Integrations;

use App\Domain\Integrations\LeadImportService;
use App\Domain\Integrations\LeadIngestionService;
use App\Models\FormMapping;
use App\Models\IntegrationEvent;
use App\Models\LeadSubmission;
use Tests\TestCase;

class IngestionImportTest extends TestCase
{
    public function test_fixture_event_ingests_into_shared_intake_with_custom_slots(): void
    {
        foreach (range(1, 3) as $p) {
            $this->seedDemo($p);
        }
        $admin = $this->withTenantContext();

        // active form mapping routing to the first project
        $project = \App\Models\Project::firstOrFail();
        $mapping = new FormMapping([
            'provider' => 'meta', 'form_id' => 'FORM-A', 'form_name' => 'Campaign Form A',
            'project_id' => $project->id, 'status' => 'active', 'version' => 1,
            'field_map' => ['budget_range' => 'slot_1', 'bhk' => 'slot_2'],
        ]);
        $mapping->tenant_id = $admin->tenant_id;
        $mapping->save();

        $event = new IntegrationEvent([
            'provider' => 'meta', 'page_id' => 'PAGE-1', 'leadgen_id' => 'LG-100',
            'idempotency_key' => 'meta:PAGE-1:LG-100', 'status' => 'queued', 'is_fixture' => true,
            'payload' => [
                'form_id' => 'FORM-A',
                'field_data' => [
                    ['name' => 'full_name', 'values' => ['Fixture Lead']],
                    ['name' => 'phone_number', 'values' => ['+919876500101']],
                    ['name' => 'budget_range', 'values' => ['50-80L']],
                    ['name' => 'bhk', 'values' => ['2BHK']],
                    ['name' => 'preferred_callback', 'values' => ['evening']],
                ],
            ],
        ]);
        $event->tenant_id = $admin->tenant_id;
        $event->save();

        app(LeadIngestionService::class)->process($event);
        $event->refresh();
        $this->assertSame('processed', $event->status);
        $this->assertNotNull($event->lead_id);

        $lead = \App\Models\Lead::findOrFail($event->lead_id);
        $this->assertSame($project->id, $lead->project_id);
        $this->assertSame('50-80L', $lead->custom_fields['slot_1']);
        // unmapped extra preserved, never silently discarded
        $this->assertSame('evening', $lead->custom_fields['additional_information']['preferred_callback']);
    }

    public function test_csv_import_counts_rows_honestly(): void
    {
        foreach (range(1, 3) as $p) {
            $this->seedDemo($p);
        }
        $this->withTenantContext();

        $result = app(LeadImportService::class)->importCsv("name,phone,email\nImport One,9876502020,one@example.com\n,9876502021,bad@example.com\nImport One,9876502020,dupe@example.com");
        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['review']); // missing name
        $this->assertSame(1, $result['duplicates']); // same phone attached
    }
}
