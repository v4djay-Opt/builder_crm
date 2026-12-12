<div>
    <h1 class="text-[22px] font-semibold tracking-tight">Choose a new password</h1>
    <form wire:submit="resetPassword" class="mt-5 space-y-4">
        <div>
            <label for="email" class="mb-1 block text-[13px] font-medium">Email</label>
            <input id="email" wire:model="email" type="email" autocomplete="username" required class="min-h-[44px] w-full rounded-lg border border-line px-3 text-[14px] @error('email') border-red-400 @enderror">
            @error('email')<p class="mt-1 text-[12px] text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-[13px] font-medium">New password (min 10 chars, mixed case + number)</label>
            <input id="password" wire:model="password" type="password" autocomplete="new-password" required class="min-h-[44px] w-full rounded-lg border border-line px-3 text-[14px] @error('password') border-red-400 @enderror">
            @error('password')<p class="mt-1 text-[12px] text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-[13px] font-medium">Confirm password</label>
            <input id="password_confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password" required class="min-h-[44px] w-full rounded-lg border border-line px-3 text-[14px]">
        </div>
        <button type="submit" wire:loading.attr="disabled" class="min-h-[44px] w-full rounded-lg bg-primary text-[14px] font-semibold text-white hover:bg-primary-dark disabled:opacity-60 cursor-pointer">Reset password</button>
    </form>
</div>
