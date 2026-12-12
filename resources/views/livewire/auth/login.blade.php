<div>
    <h1 class="text-[22px] font-semibold tracking-tight">Sign in</h1>
    <p class="mt-1 text-[13px] text-muted">Welcome back. Enter your company account credentials.</p>

    @if(session('status'))
        <div class="mt-4 rounded-lg bg-pastel-mint px-3 py-2 text-[13px] text-green-800" role="status">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="mt-5 space-y-4" novalidate>
        <div>
            <label for="email" class="mb-1 block text-[13px] font-medium">Email</label>
            <input id="email" wire:model="email" type="email" autocomplete="username" required autofocus
                   class="min-h-[44px] w-full rounded-lg border border-line px-3 text-[14px] focus:border-primary @error('email') border-red-400 @enderror">
            @error('email')<p class="mt-1 text-[12px] text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-[13px] font-medium">Password</label>
            <input id="password" wire:model="password" type="password" autocomplete="current-password" required
                   class="min-h-[44px] w-full rounded-lg border border-line px-3 text-[14px] focus:border-primary @error('password') border-red-400 @enderror">
            @error('password')<p class="mt-1 text-[12px] text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-center justify-between">
            <label class="flex min-h-[44px] cursor-pointer items-center gap-2 text-[13px] text-muted">
                <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-line text-primary"> Remember me
            </label>
            <a href="{{ route('password.request') }}" class="text-[13px] font-medium text-primary hover:underline">Forgot password?</a>
        </div>
        <button type="submit" wire:loading.attr="disabled" wire:target="login"
                class="min-h-[44px] w-full rounded-lg bg-primary text-[14px] font-semibold text-white transition-colors hover:bg-primary-dark disabled:opacity-60 cursor-pointer">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in…</span>
        </button>
    </form>
</div>
