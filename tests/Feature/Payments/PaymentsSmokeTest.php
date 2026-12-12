<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use Tests\TestCase;

class PaymentsSmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (range(1, 5) as $p) {
            $this->seedDemo($p);
        }
    }

    public function test_payments_page_renders_with_position(): void
    {
        $this->actingAsDemo();
        $booking = \App\Models\Booking::where('status', 'booked')->firstOrFail();
        $response = $this->get('/bookings/'.$booking->id.'/payments');
        $response->assertOk();
        $response->assertSee('Net Received');
        $response->assertSee('Instalment schedule');
    }

    public function test_receipt_snapshot_numbers_unique(): void
    {
        $numbers = \App\Models\Receipt::withoutTenantScope()->pluck('receipt_number');
        $this->assertSame($numbers->count(), $numbers->unique()->count());
    }
}
