<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Models\Membership;
use App\Models\Team;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Teams extends Component
{
    public string $newTeamName = '';

    /** @var array<string, array> team_id => membership ids */
    public array $picks = [];

    private function authorizeAccess(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'user.manage'), 403);
    }

    public function createTeam(): void
    {
        $this->authorizeAccess();
        $this->validate(['newTeamName' => ['required', 'string', 'min:2', 'max:100']]);
        $team = new Team(['name' => trim($this->newTeamName)]);
        $team->tenant_id = app(TenantContext::class)->tenantId();
        $team->save();
        app(AuditService::class)->record('team.create', 'team', $team->id, ['name' => $team->name]);
        $this->newTeamName = '';
    }

    public function toggleMember(string $teamId, string $membershipId): void
    {
        $this->authorizeAccess();
        $tenantId = app(TenantContext::class)->tenantId();
        $team = Team::withoutTenantScope()->where('tenant_id', $tenantId)->findOrFail($teamId);
        $exists = DB::table('team_members')->where('team_id', $team->id)->where('membership_id', $membershipId)->exists();
        if ($exists) {
            DB::table('team_members')->where('team_id', $team->id)->where('membership_id', $membershipId)->delete();
        } else {
            // verify membership belongs to tenant
            $valid = Membership::where('tenant_id', $tenantId)->where('id', $membershipId)->exists();
            abort_unless($valid, 404);
            DB::table('team_members')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'team_id' => $team->id,
                'membership_id' => $membershipId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        app(AuditService::class)->record('team.membership.update', 'team', $team->id, ['membership' => $membershipId, 'added' => ! $exists]);
    }

    public function render()
    {
        $this->authorizeAccess();
        $tenantId = app(TenantContext::class)->tenantId();
        $teams = Team::withoutTenantScope()->where('tenant_id', $tenantId)->with('members.user')->orderBy('name')->get();
        $memberships = Membership::with('user')->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('created_at')->get();

        return view('livewire.users.teams', ['teams' => $teams, 'memberships' => $memberships]);
    }
}
