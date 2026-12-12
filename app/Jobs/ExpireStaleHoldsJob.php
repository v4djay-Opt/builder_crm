<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Inventory\InventoryService;
use App\Models\Tenant;
use App\Models\UnitHold;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExpireStaleHoldsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(InventoryService $inventory): void
    {
        Tenant::query()->pluck('id')->each(function () use ($inventory) {
            // loop until no more expired holds (chunked per unit for correct locking)
            do {
                $count = $inventory->expireDueHolds();
            } while ($count > 0);
        });
    }
}
