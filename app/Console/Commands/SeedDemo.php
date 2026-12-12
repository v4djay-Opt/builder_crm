<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Console\Command;

class SeedDemo extends Command
{
    protected $signature = 'crm:seed-demo {--phase=all : Phase number 1-7 or all}';

    protected $description = 'Seed deterministic synthetic demo data (demo environments only)';

    public function handle(DemoSeeder $seeder): int
    {
        try {
            DemoSeeder::guardOrFail();
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $phase = $this->option('phase');
        if ($phase === 'all') {
            for ($i = 1; $i <= 7; $i++) {
                try {
                    $seeder->runPhase($i);
                    $this->info("Phase {$i} seeded.");
                } catch (\InvalidArgumentException) {
                    break;
                } catch (\Throwable $e) {
                    $this->warn("Phase {$i} not seedable yet: {$e->getMessage()}");
                    break;
                }
            }
        } else {
            try {
                $seeder->runPhase((int) $phase);
                $this->info("Phase {$phase} seeded.");
            } catch (\Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
