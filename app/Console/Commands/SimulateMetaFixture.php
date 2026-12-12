<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\IntegrationEvent;
use App\Models\Tenant;
use Illuminate\Console\Command;

/** Demo adapter: creates signed-fixture integration events with fake IDs — always flagged. */
class SimulateMetaFixture extends Command
{
    protected $signature = 'crm:demo-meta-fixture {--count=3}';

    protected $description = 'Seed demo Meta webhook fixture events (clearly marked as fixtures)';

    public function handle(): int
    {
        $tenant = Tenant::where('slug', 'demo-optimax-builders')->first();
        if (! $tenant) {
            $this->error('Demo tenant missing — seed phase 1 first.');

            return self::FAILURE;
        }
        $names = ['Ananya Iyer', 'Vikram Shah', 'Pooja Nair', 'Rahul Menon', 'Sneha Kulkarni'];
        $count = (int) $this->option('count');
        for ($i = 0; $i < $count; $i++) {
            $fake = 'FIX-'.strtoupper(bin2hex(random_bytes(4)));
            IntegrationEvent::withoutTenantScope()->firstOrCreate(
                ['idempotency_key' => 'meta:FIXTURE-PAGE:'.$fake],
                [
                    'tenant_id' => $tenant->id,
                    'provider' => 'meta',
                    'page_id' => 'FIXTURE-PAGE',
                    'leadgen_id' => $fake,
                    'status' => 'queued',
                    'is_fixture' => true,
                    'payload' => [
                        'form_id' => 'FIXTURE-FORM',
                        'field_data' => [
                            ['name' => 'full_name', 'values' => [$names[$i % 5].' (fixture)']],
                            ['name' => 'phone_number', 'values' => ['+91987655'.str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT)]],
                            ['name' => 'budget_range', 'values' => ['60-90L']],
                        ],
                    ],
                ]
            );
        }
        $this->info("Created {$count} fixture event(s). Run crm:process-integrations to ingest.");

        return self::SUCCESS;
    }
}
