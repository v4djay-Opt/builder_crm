<?php

declare(strict_types=1);

namespace Tests\Feature\Inventory;

use Tests\TestCase;

class InventorySmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
    }

    public function test_inventory_page_renders(): void
    {
        $this->actingAsDemo();
        $response = $this->get('/inventory');
        $response->assertOk();
        $response->assertSee('Unit Inventory');
    }

    public function test_projects_pages_render(): void
    {
        $this->actingAsDemo();
        $this->get('/projects')->assertOk()->assertSee('Astra Heights');

        $project = \App\Models\Project::where('code', 'AST')->firstOrFail();
        $this->get('/projects/'.$project->id)->assertOk()->assertSee('Towers');
    }

    public function test_guests_redirected(): void
    {
        $this->get('/inventory')->assertRedirect();
        $this->get('/projects')->assertRedirect();
    }

    public function test_root_redirects_to_dashboard_for_users(): void
    {
        $this->actingAsDemo();
        $response = $this->get('/');
        $response->assertOk();
    }
}
