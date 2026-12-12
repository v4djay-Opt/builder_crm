<div>
    <x-page-header title="Profile" subtitle="Your account, roles and security." />
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-line bg-white p-5">
            <h2 class="text-[15px] font-semibold">Account</h2>
            <dl class="mt-3 space-y-2 text-[13px]">
                <div class="flex justify-between"><dt class="text-muted">Name</dt><dd class="font-medium">{{ $user->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Email</dt><dd>{{ $user->email }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Roles</dt><dd>{{ $roles->pluck('name')->join(', ') ?: '—' }}</dd></div>
            </dl>
            <h3 class="mt-4 text-[13px] font-semibold">Effective permissions</h3>
            <div class="mt-2 flex max-h-40 flex-wrap gap-1 overflow-y-auto">
                @foreach($permissions as $perm)
                    <span class="rounded-full bg-canvas px-2 py-0.5 font-mono text-[10.5px] text-muted">{{ $perm }}</span>
                @endforeach
            </div>
        </div>
        <form wire:submit="changePassword" class="rounded-xl border border-line bg-white p-5">
            <h2 class="text-[15px] font-semibold">Change password</h2>
            <div class="mt-3 space-y-3">
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="cur-pass">Current password</label>
                    <input id="cur-pass" wire:model="currentPassword" type="password" autocomplete="current-password" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('currentPassword') border-red-400 @enderror">
                    @error('currentPassword')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="new-pass">New password</label>
                    <input id="new-pass" wire:model="password" type="password" autocomplete="new-password" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('password') border-red-400 @enderror">
                    @error('password')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="conf-pass">Confirm new password</label>
                    <input id="conf-pass" wire:model="password_confirmation" type="password" autocomplete="new-password" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                </div>
                <button type="submit" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Update password</button>
            </div>
        </form>
    </div>
</div>
