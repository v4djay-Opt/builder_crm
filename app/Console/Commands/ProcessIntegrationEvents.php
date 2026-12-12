<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Integrations\LeadIngestionService;
use Illuminate\Console\Command;

class ProcessIntegrationEvents extends Command
{
    protected $signature = 'crm:process-integrations {--limit=20}';

    protected $description = 'Claim and process queued integration webhook events';

    public function handle(LeadIngestionService $service): int
    {
        $count = $service->processNext((int) $this->option('limit'));
        $this->info("Processed {$count} event(s).");

        return self::SUCCESS;
    }
}
