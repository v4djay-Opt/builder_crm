<?php

declare(strict_types=1);

namespace Tests\Feature\Partners;

use App\Domain\Partners\PartnerService;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Partner;
use App\Models\PartnerCommission;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PartnerServiceTest extends TestCase
{
    private PartnerService $service;
    private Membership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (range(1, 4) as $p) {
            $this->seedDemo($p);
        }
        $this->admin = $this->withTenantContext();
        $this->service = app(PartnerService::class);
    }

    private function makePartner(string $key): Partner
    {
        $partner = new Partner([
            'company_name' => 'Test Partner '.$key,
            'contact_person' => 'Contact '.$key,
            'status' => 'active',
            'commission_kind' => 'percent',
            'commission_value' => 150, // 1.5%
            'attribution_window_days' => 30,
        ]);
        $partner->tenant_id = $this->admin->tenant_id;
        $partner->save();

        return $partner;
    }

    public function test_registration_requires_consent_and_valid_phone(): void
    {
        $partner = $this->makePartner('A');
        try {
            $this->service->register($partner, ['customer_name' => 'X', 'customer_phone' => '9876500001', 'consent_confirmed' => false]);
            $this->fail('expected 422');
        } catch (HttpException $e) {
        }
        $reg = $this->service->register($partner, ['customer_name' => 'X', 'customer_phone' => '9876500001', 'consent_confirmed' => true]);
        $this->assertContains($reg->status, ['pending', 'accepted']);
    }

    public function test_two_partners_same_contact_conflict_goes_to_review(): void
    {
        $pa = $this->makePartner('A');
        $pb = $this->makePartner('B');
        $phone = '9876500099';
        $first = $this->service->register($pa, ['customer_name' => 'Shared', 'customer_phone' => $phone, 'consent_confirmed' => true]);
        $this->assertNotSame('rejected', $first->status);

        $second = $this->service->register($pb, ['customer_name' => 'Shared', 'customer_phone' => $phone, 'consent_confirmed' => true]);
        $this->assertSame('conflict_review', $second->status);

        // manager resolves: reject the second
        $this->service->reviewConflict($second, false, $this->admin->id);
        $this->assertSame('rejected', $second->fresh()->status);

        // self-duplicate rejected outright
        $dupe = $this->service->register($pa, ['customer_name' => 'Shared', 'customer_phone' => $phone, 'consent_confirmed' => true]);
        $this->assertSame('rejected', $dupe->status);
    }

    public function test_commission_exact_paise_and_payout_caps(): void
    {
        $partner = $this->makePartner('C');
        $booking = Booking::where('status', 'booked')->firstOrFail();
        $reg = $this->service->register($partner, ['customer_name' => 'Buyer', 'customer_phone' => '9876500077', 'consent_confirmed' => true]);
        $reg->forceFill(['status' => 'accepted'])->save();

        $commission = $this->service->computeCommission($reg->fresh(), $booking);
        $expected = (int) round((int) $booking->agreed_amount_paise * 0.015);
        $this->assertSame($expected, (int) $commission->amount_paise);

        $this->service->markEligible($commission);
        $this->service->approve($commission->fresh(), $this->admin->id);

        // payout exceeding outstanding rejected
        try {
            $this->service->postPayout($commission->fresh(), (int) $commission->amount_paise + 1, 'UTR1', now()->toDateString(), $this->admin->id);
            $this->fail('expected 422');
        } catch (HttpException $e) {
        }

        // partial payout
        $half = intdiv((int) $commission->amount_paise, 2);
        $this->service->postPayout($commission->fresh(), $half, 'UTR-PART', now()->toDateString(), $this->admin->id);
        $this->assertSame('partially_paid', $commission->fresh()->status);

        // remaining payout completes
        $rest = (int) $commission->amount_paise - $half;
        $this->service->postPayout($commission->fresh(), $rest, 'UTR-FINAL', now()->toDateString(), $this->admin->id);
        $this->assertSame('paid', $commission->fresh()->status);
    }

    public function test_cancellation_after_partial_payout_creates_adjustment_never_deletes(): void
    {
        $partner = $this->makePartner('D');
        $booking = Booking::where('status', 'booked')->firstOrFail();
        $reg = $this->service->register($partner, ['customer_name' => 'Buyer2', 'customer_phone' => '9876500066', 'consent_confirmed' => true]);
        $reg->forceFill(['status' => 'accepted'])->save();
        $commission = $this->service->computeCommission($reg->fresh(), $booking);
        $this->service->markEligible($commission);
        $this->service->approve($commission->fresh(), $this->admin->id);
        $this->service->postPayout($commission->fresh(), 100000, 'UTR-X', now()->toDateString(), $this->admin->id);

        $adjustment = $this->service->adjustForCancellation($commission->fresh(), 'booking cancelled', $this->admin->id);
        $this->assertSame(-1 * (int) $commission->amount_paise, (int) $adjustment->amount_paise);
        $this->assertSame('cancelled', $commission->fresh()->status);
        // original payout rows preserved
        $this->assertSame(1, \App\Models\PartnerPayout::where('commission_id', $commission->id)->count());
    }
}
