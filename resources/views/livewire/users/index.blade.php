<div>
    <x-page-header title="Users & Roles" subtitle="Invite team members, assign roles, and control access.">
        <div class="flex gap-2">
            <a href="{{ route('users.roles') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium hover:bg-canvas">Permission matrix</a>
            <a href="{{ route('users.teams') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium hover:bg-canvas">Teams</a>
            <button type="button" wire:click="$set('showInvite', true)" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white hover:bg-primary-dark cursor-pointer">+ Invite user</button>
        </div>
    </x-page-header>

    <div class="mt-4 max-w-xs">
        <label class="sr-only" for="user-search">Search users</label>
        <input id="user-search" wire:model.live.debounce.300ms="search" type="search" placeholder="Search name or email…" class="min-h-[40px] w-full rounded-lg border border-line bg-white px-3 text-[13px]">
    </div>

    <div class="mt-4 scroll-x rounded-xl border border-line bg-white">
        <table class="w-full min-w-[640px] text-left text-[13px]">
            <thead>
                <tr class="border-b border-line text-[11px] uppercase tracking-wide text-muted">
                    <th class="px-4 py-3 font-semibold">User</th>
                    <th class="px-4 py-3 font-semibold">Roles</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Last login</th>
                    <th class="px-4 py-3 font-semibold"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr class="border-b border-line/60 last:border-0 hover:bg-canvas/50">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $row->user->name }}</p>
                            <p class="text-[12px] text-muted">{{ $row->user->email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach($row->roles as $role)
                                    <span class="rounded-full bg-pastel-blue px-2 py-0.5 text-[11px] font-medium text-primary">{{ $role->name }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $row->is_active ? 'bg-pastel-mint text-green-700' : 'bg-slate-100 text-slate-600' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $row->is_active ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                                {{ $row->is_active ? 'Active' : 'Deactivated' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $row->last_login_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($row->is_active)
                                <button type="button" wire:click="confirmDeactivate('{{ $row->id }}')" class="text-[12px] font-medium text-red-600 hover:underline cursor-pointer">Deactivate</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $rows->links() }}</div>

    {{-- Invite modal --}}
    @if($showInvite)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Invite user" @keydown.escape.window="$wire.set('showInvite', false)">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showInvite', false)"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" x-data x-init="$el.querySelector('input')?.focus()">
                <h2 class="text-[17px] font-semibold">Invite user</h2>
                <form wire:submit="invite" class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="inv-name">Full name</label>
                        <input id="inv-name" wire:model="inviteName" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('inviteName') border-red-400 @enderror">
                        @error('inviteName')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="inv-email">Email</label>
                        <input id="inv-email" wire:model="inviteEmail" type="email" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('inviteEmail') border-red-400 @enderror">
                        @error('inviteEmail')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="inv-pass">Temporary password</label>
                        <input id="inv-pass" wire:model="invitePassword" type="password" autocomplete="new-password" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('invitePassword') border-red-400 @enderror">
                        @error('invitePassword')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <fieldset>
                        <legend class="mb-1 text-[13px] font-medium">Roles</legend>
                        <div class="grid max-h-40 grid-cols-2 gap-1 overflow-y-auto rounded-lg border border-line p-2">
                            @foreach($roles as $role)
                                <label class="flex min-h-[36px] cursor-pointer items-center gap-2 rounded px-2 text-[13px] hover:bg-canvas">
                                    <input type="checkbox" wire:model="inviteRoles" value="{{ $role->id }}" class="h-4 w-4 rounded border-line text-primary">{{ $role->name }}
                                </label>
                            @endforeach
                        </div>
                        @error('inviteRoles')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" wire:click="$set('showInvite', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Invite</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Deactivate confirm --}}
    @if($confirmingDeactivate)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="alertdialog" aria-modal="true" aria-label="Confirm deactivation">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('confirmingDeactivate', false)"></div>
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Deactivate this member?</h2>
                <p class="mt-2 text-[13px] text-muted">They will be logged out immediately and lose access to this company. Their records and history are preserved.</p>
                @error('deactivate')<p class="mt-2 text-[12px] text-red-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('confirmingDeactivate', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="button" wire:click="deactivate" class="min-h-[40px] rounded-lg bg-red-600 px-4 text-[13px] font-semibold text-white cursor-pointer">Deactivate</button>
                </div>
            </div>
        </div>
    @endif
</div>
