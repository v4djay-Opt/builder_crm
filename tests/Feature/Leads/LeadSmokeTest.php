<?php

declare(strict_types=1);

namespace Tests\Feature\Leads;

use Tests\TestCase;

class LeadSmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
        $this->seedDemo(3);
    }

    public function test_lead_pages_render(): void
    {
        $this->actingAsDemo();
        $this->get('/leads')->assertOk()->assertSee('Leads');
        $this->get('/pipeline')->assertOk()->assertSee('Sales Pipeline');
        $this->get('/follow-ups')->assertOk();
        $this->get('/visits')->assertOk();
        $lead = \App\Models\Lead::firstOrFail();
        $this->get('/leads/'.$lead->id)->assertOk()->assertSee($lead->contact->name);
    }

    public function test_sales_exec_own_scope(): void
    {
        $this->actingAsDemo('exec1.demo@example.test');
        $this->get('/leads')->assertOk();
        $this->get('/pipeline')->assertOk();
    }
}
