<div>
    <x-page-header title="Permission matrix" subtitle="Deny by default — every grant is explicit and scoped.">
        <a href="{{ route('users.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium hover:bg-canvas">← Users</a>
    </x-page-header>

    <div class="mt-4 grid gap-4 lg:grid-cols-[260px,1fr]">
        <div class="rounded-xl border border-line bg-white p-3">
            <ul class="space-y-1">
                @foreach($roles as $role)
                    <li>
                        <button type="button" wire:click="edit('{{ $role->id }}')"
                                class="flex min-h-[40px] w-full items-center justify-between rounded-lg px-3 text-left text-[13px] cursor-pointer {{ $editingRole === $role->id ? 'bg-navy-600 text-white' : 'hover:bg-canvas' }}">
                            {{ $role->name }}
                            @if($role->is_system)<span class="text-[10px] uppercase opacity-60">preset</span>@endif
                        </button>
                    </li>
                @endforeach
            </ul>
            <form wire:submit="createRole" class="mt-3 border-t border-line pt-3">
                <label class="sr-only" for="new-role">New role name</label>
                <input id="new-role" wire:model="newRoleName" placeholder="New custom role…" class="min-h-[38px] w-full rounded-lg border border-line px-3 text-[13px]">
                @error('newRoleName')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                <button type="submit" class="mt-2 min-h-[38px] w-full rounded-lg bg-navy-950 text-[13px] font-semibold text-white cursor-pointer">Create role</button>
            </form>
        </div>

        <div class="rounded-xl border border-line bg-white p-4">
            @if($editingModel)
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-semibold">{{ $editingModel->name }} — permissions</h2>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="min-h-[38px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Save matrix</button>
                </div>
                <p class="mt-1 text-[12px] text-muted">Scope: tenant = whole company, project = assigned projects, team = own teams, own = own records only.</p>
                <div class="mt-3 scroll-x">
                    <table class="w-full min-w-[520px] text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-line text-[11px] uppercase tracking-wide text-muted">
                                <th class="py-2 pr-2 font-semibold">Permission</th>
                                <th class="py-2 font-semibold">Scope</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($permissions as $permission)
                                <tr class="border-b border-line/50 last:border-0">
                                    <td class="py-2 pr-2">
                                        <span class="font-mono text-[12px]">{{ $permission->code }}</span>
                                        <span class="block text-[11px] text-muted">{{ $permission->description }}</span>
                                    </td>
                                    <td class="py-2">
                                        <label class="sr-only" for="scope-{{ $permission->id }}">Scope for {{ $permission->code }}</label>
                                        <select id="scope-{{ $permission->id }}" wire:model="matrix.{{ $permission->id }}" class="min-h-[36px] rounded-lg border border-line px-2 text-[13px]">
                                            <option value="">— denied —</option>
                                            <option value="tenant">tenant</option>
                                            <option value="project">project</option>
                                            <option value="team">team</option>
                                            <option value="own">own</option>
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty-state icon="shield" title="Select a role" message="Pick a preset or custom role on the left to edit its permission matrix. Empty selection means denied." />
            @endif
        </div>
    </div>
</div>
