<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ExpireStaleHoldsJob;
use Illuminate\Console\Command;

class ExpireHolds extends Command
{
    protected $signature = 'crm:expire-holds';

    protected $description = 'Release expired unit holds across all active tenants';

    public function handle(): int
    {
        ExpireStaleHoldsJob::dispatchSync();

        $this->info('Stale holds expired.');

        return self::SUCCESS;
    }
}
