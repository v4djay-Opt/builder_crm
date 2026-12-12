<div>
    <h1 class="text-[22px] font-semibold tracking-tight">Reset password</h1>
    <p class="mt-1 text-[13px] text-muted">Enter your email and we will send a reset link if the account exists.</p>
    @if($sent)
        <div class="mt-4 rounded-lg bg-pastel-mint px-3 py-2 text-[13px] text-green-800" role="status">
            If an account exists for {{ $email }}, a reset link is on its way.
        </div>
    @endif
    <form wire:submit="send" class="mt-5 space-y-4">
        <div>
            <label for="email" class="mb-1 block text-[13px] font-medium">Email</label>
            <input id="email" wire:model="email" type="email" autocomplete="username" required class="min-h-[44px] w-full rounded-lg border border-line px-3 text-[14px] @error('email') border-red-400 @enderror">
            @error('email')<p class="mt-1 text-[12px] text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="submit" wire:loading.attr="disabled" class="min-h-[44px] w-full rounded-lg bg-primary text-[14px] font-semibold text-white hover:bg-primary-dark disabled:opacity-60 cursor-pointer">Send reset link</button>
        <a href="{{ route('login') }}" class="block text-center text-[13px] font-medium text-primary hover:underline">Back to sign in</a>
    </form>
</div>
