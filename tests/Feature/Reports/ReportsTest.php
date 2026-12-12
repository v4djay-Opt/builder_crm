<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use Tests\TestCase;

class ReportsTest extends TestCase
{
    public function test_reports_and_dashboard_render_with_real_data(): void
    {
        foreach (range(1, 6) as $p) {
            $this->seedDemo($p);
        }
        $admin = $this->withTenantContext();

        $this->actingAs($admin->user)->get('/')->assertOk();
        $this->actingAs($admin->user)->get('/reports')->assertOk();
        $this->actingAs($admin->user)->get('/integrations')->assertOk();
    }
}
