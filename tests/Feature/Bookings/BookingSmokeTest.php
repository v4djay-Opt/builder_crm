<?php

declare(strict_types=1);

namespace Tests\Feature\Bookings;

use Tests\TestCase;

class BookingSmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
        $this->seedDemo(3);
        $this->seedDemo(4);
    }

    public function test_booking_pages_render(): void
    {
        $this->actingAsDemo();
        $this->get('/bookings')->assertOk()->assertSee('Bookings');
        $this->get('/bookings/create')->assertOk();
        $booking = \App\Models\Booking::firstOrFail();
        $this->get('/bookings/'.$booking->id)->assertOk()->assertSee('Booking summary');
        $this->get('/customers')->assertOk();
        $customer = \App\Models\Customer::firstOrFail();
        $this->get('/customers/'.$customer->id)->assertOk();
    }

    public function test_schedule_totals_reconcile_to_agreed(): void
    {
        $booking = \App\Models\Booking::where('status', 'booked')->whereHas('instalments')->firstOrFail();
        $this->assertSame((int) $booking->agreed_amount_paise, (int) $booking->instalments->sum('amount_paise'));
    }
}
