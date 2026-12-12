<?php

declare(strict_types=1);

namespace Tests\Feature\Partners;

use Tests\TestCase;

class PartnerPagesTest extends TestCase
{
    public function test_partner_and_postsales_pages_render(): void
    {
        foreach (range(1, 6) as $p) {
            $this->seedDemo($p);
        }
        $admin = $this->withTenantContext();

        $this->actingAs($admin->user)->get('/partners')->assertOk();
        $this->actingAs($admin->user)->get('/post-sales')->assertOk();
    }
}
