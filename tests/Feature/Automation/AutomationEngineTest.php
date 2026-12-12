<?php

declare(strict_types=1);

namespace Tests\Feature\Automation;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\FollowUp;
use Tests\TestCase;

class AutomationEngineTest extends TestCase
{
    public function test_followup_rule_fires_once_per_lead(): void
    {
        foreach (range(1, 3) as $p) {
            $this->seedDemo($p);
        }
        $admin = $this->withTenantContext();

        $rule = new AutomationRule([
            'name' => 'Auto followup', 'trigger' => 'lead.created', 'action' => 'create_followup',
            'action_config' => ['type' => 'call', 'due_in_hours' => 24],
        ]);
        $rule->tenant_id = $admin->tenant_id;
        $rule->save();

        $before = FollowUp::count();
        $submission = app(\App\Domain\Leads\LeadIntakeService::class)->submit([
            'name' => 'Automation Test', 'phone' => '9876503030',
        ], 'manual');
        $this->assertSame($before + 1, FollowUp::count());
        $this->assertSame(1, AutomationRun::where('rule_id', $rule->id)->count());

        // disabled rule does not fire
        $rule->forceFill(['enabled' => false])->save();
        app(\App\Domain\Leads\LeadIntakeService::class)->submit(['name' => 'Automation Two', 'phone' => '9876503031'], 'manual');
        $this->assertSame(1, AutomationRun::where('rule_id', $rule->id)->count());
    }
}
