<div>
    <x-page-header title="Settings" subtitle="Company identity, branding, and module configuration." />

    <div class="mt-4 grid gap-4 lg:grid-cols-[280px,1fr]">
        <nav class="rounded-xl border border-line bg-white p-3" aria-label="Settings sections">
            <ul class="space-y-1 text-[13px]">
                <li><span class="flex min-h-[38px] items-center rounded-lg bg-navy-600 px-3 font-medium text-white">Company & branding</span></li>
                <li><a href="{{ route('settings.audit') }}" class="flex min-h-[38px] items-center rounded-lg px-3 hover:bg-canvas">Audit log</a></li>
                <li><span class="flex min-h-[38px] items-center rounded-lg px-3 text-muted">Pipeline stages <span class="ml-auto text-[10px] uppercase">P3</span></span></li>
                <li><span class="flex min-h-[38px] items-center rounded-lg px-3 text-muted">Custom lead fields <span class="ml-auto text-[10px] uppercase">P3</span></span></li>
                <li><span class="flex min-h-[38px] items-center rounded-lg px-3 text-muted">Integrations <span class="ml-auto text-[10px] uppercase">P7</span></span></li>
                <li><span class="flex min-h-[38px] items-center rounded-lg px-3 text-muted">SMTP & templates <span class="ml-auto text-[10px] uppercase">P8</span></span></li>
            </ul>
        </nav>

        <form wire:submit="save" class="rounded-xl border border-line bg-white p-5">
            <h2 class="text-[15px] font-semibold">Company & branding</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="co-name">Company display name</label>
                    <input id="co-name" wire:model="companyName" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    @error('companyName')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="co-tag">Tagline</label>
                    <input id="co-tag" wire:model="tagline" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="co-color">Brand color</label>
                    <div class="flex items-center gap-2">
                        <input id="co-color" wire:model="primaryColor" type="color" class="h-10 w-14 cursor-pointer rounded border border-line">
                        <span class="font-mono text-[12px] text-muted">{{ $primaryColor }}</span>
                    </div>
                    @error('primaryColor')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="co-tz">Timezone</label>
                    <select id="co-tz" wire:model="timezone" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        <option value="Asia/Kolkata">Asia/Kolkata (IST)</option>
                        <option value="UTC">UTC</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[13px] font-medium" for="co-addr">Registered address (documents header)</label>
                    <textarea id="co-addr" wire:model="addressLine" rows="2" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="co-gstin">GSTIN (optional)</label>
                    <input id="co-gstin" wire:model="gstin" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="co-rera">RERA note (optional)</label>
                    <input id="co-rera" wire:model="reraNote" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                </div>
            </div>
            <div class="mt-5 flex justify-end">
                <button type="submit" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-5 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Save settings</button>
            </div>
        </form>
    </div>
</div>
