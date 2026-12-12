<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use Tests\TestCase;

class ReceiptPdfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (range(1, 5) as $p) {
            $this->seedDemo($p);
        }
    }

    public function test_receipt_pdf_downloads_with_authorization(): void
    {
        $this->actingAsDemo();
        $receipt = \App\Models\Receipt::firstOrFail();
        $response = $this->get('/receipts/'.$receipt->id.'/pdf');
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertGreaterThan(1000, strlen($response->getContent()));
    }

    public function test_pdf_denied_cross_tenant(): void
    {
        $receipt = \App\Models\Receipt::withoutTenantScope()->firstOrFail();
        $this->actingAsDemo('isoexec.demo@example.test');
        // scoped findOrFail fails closed → 404, never leaks
        $response = $this->get('/receipts/'.$receipt->id.'/pdf');
        $this->assertContains($response->status(), [403, 404]);
    }
}
