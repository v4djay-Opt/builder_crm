<div>
    <x-page-header title="New Booking" subtitle="Four steps — customer, unit, commercial terms, review.">
        <a href="{{ route('bookings.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] cursor-pointer flex items-center">Cancel</a>
    </x-page-header>

    @if($errorMessage)
        <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }}</div>
    @endif

    {{-- Stepper --}}
    <ol class="mt-4 flex gap-1 text-[12px]" aria-label="Booking steps">
        @foreach(['Customer', 'Unit', 'Terms', 'Review'] as $i => $label)
            <li class="flex-1 rounded-lg px-3 py-2 text-center font-medium {{ $step === $i + 1 ? 'bg-primary text-white' : ($step > $i + 1 ? 'bg-pastel-mint text-green-800' : 'bg-canvas text-muted') }}">{{ $i + 1 }}. {{ $label }}</li>
        @endforeach
    </ol>

    <div class="mt-4 rounded-xl border border-line bg-white p-5">
        @if($step === 1)
            <h2 class="text-[15px] font-semibold">Choose customer lead</h2>
            <p class="mt-0.5 text-[12px] text-muted">A customer record is created automatically from the lead's contact.</p>
            @if($lead)
                <div class="mt-3 flex items-center justify-between rounded-lg border border-primary/30 bg-pastel-blue/40 px-3 py-2">
                    <div>
                        <p class="text-[13px] font-medium">{{ $lead->contact->name }}</p>
                        <p class="text-[12px] text-muted">{{ $lead->contact->phone_e164 }} · {{ $lead->project?->name ?? 'No project' }}</p>
                    </div>
                    <button type="button" wire:click="$set('leadId', '')" class="min-h-[36px] rounded-lg px-2 text-[12px] text-primary underline cursor-pointer">Change</button>
                </div>
            @else
                <label class="mt-3 mb-1 block text-[13px] font-medium" for="bl-search">Search open leads</label>
                <input id="bl-search" wire:model.live.debounce.300ms="leadSearch" placeholder="Type a name…" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                <ul class="mt-2 space-y-1">
                    @foreach($leadResults as $result)
                        <li>
                            <button type="button" wire:click="selectLead('{{ $result->id }}')" class="flex min-h-[44px] w-full items-center justify-between rounded-lg border border-line px-3 text-left hover:border-primary cursor-pointer">
                                <span class="text-[13px] font-medium">{{ $result->contact->name }}</span>
                                <span class="text-[12px] text-muted">{{ $result->contact->phone_e164 }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        @elseif($step === 2)
            <h2 class="text-[15px] font-semibold">Choose unit</h2>
            <div class="mt-3">
                <label class="mb-1 block text-[13px] font-medium" for="bu-project">Project</label>
                <select id="bu-project" wire:model.live="projectId" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                    <option value="">Choose…</option>
                    @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                </select>
            </div>
            @if($projectId)
                <div class="mt-3 grid max-h-72 grid-cols-2 gap-2 overflow-y-auto sm:grid-cols-3">
                    @forelse($units as $u)
                        <button type="button" wire:click="selectUnit('{{ $u->id }}')"
                                class="min-h-[44px] rounded-lg border p-2 text-left cursor-pointer {{ $unitId === $u->id ? 'border-primary ring-2 ring-primary/30' : 'border-line hover:border-primary/50' }}">
                            <span class="block text-[13px] font-semibold">{{ $u->unit_number }}</span>
                            <span class="block text-[11px] text-muted">{{ $u->configuration?->name }} · {{ $u->tower->name }}</span>
                            <span class="block text-[11px] font-medium">{{ $u->currentPrice ? \App\Support\Money::compact($u->currentPrice->totalPaise()) : 'No price' }}</span>
                        </button>
                    @empty
                        <p class="col-span-full py-4 text-center text-[13px] text-muted">No available units in this project.</p>
                    @endforelse
                </div>
            @endif
        @elseif($step === 3)
            <h2 class="text-[15px] font-semibold">Commercial terms</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="bt-discount">Discount (₹, optional)</label>
                    <input id="bt-discount" wire:model.live.debounce.400ms="discount" inputmode="decimal" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium" for="bt-dreason">Discount reason</label>
                    <input id="bt-dreason" wire:model="discountReason" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[13px] font-medium" for="bt-plan">Payment plan</label>
                    <select id="bt-plan" wire:model.live="planTemplateId" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                        <option value="">No plan (manual collection)</option>
                        @foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }} (v{{ $t->version }})</option>@endforeach
                    </select>
                </div>
            </div>
            @if($quote)
                <div class="mt-4 rounded-lg bg-canvas p-3 text-[13px]">
                    <div class="flex justify-between"><span class="text-muted">Base price</span><span class="font-medium">{{ \App\Support\Money::format($quote['base_price_paise']) }}</span></div>
                    <div class="flex justify-between"><span class="text-muted">Discount</span><span class="font-medium text-red-600">− {{ \App\Support\Money::format($quote['discount_paise']) }}</span></div>
                    <div class="mt-1 flex justify-between border-t border-line pt-1"><span class="font-semibold">Agreed collectible</span><span class="font-semibold">{{ \App\Support\Money::format($quote['agreed_amount_paise']) }}</span></div>
                    <p class="mt-1 text-[11px] text-muted">{{ \App\Support\Money::words($quote['agreed_amount_paise']) }}</p>
                </div>
            @elseif($unit)
                <p class="mt-4 rounded-lg bg-pastel-amber px-3 py-2 text-[13px] text-amber-800">This unit has no active price — set a price version on the project first.</p>
            @endif
        @else
            <h2 class="text-[15px] font-semibold">Review & submit</h2>
            <dl class="mt-3 grid gap-x-6 gap-y-2 text-[13px] sm:grid-cols-2">
                <div class="flex justify-between"><dt class="text-muted">Customer</dt><dd class="font-medium">{{ $lead?->contact?->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Unit</dt><dd class="font-medium">{{ $unit?->unit_number }} — {{ $unit?->tower?->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Type</dt><dd>{{ $unit?->configuration?->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Agreed value</dt><dd class="font-semibold">{{ $quote ? \App\Support\Money::format($quote['agreed_amount_paise']) : '—' }}</dd></div>
            </dl>
            <p class="mt-3 rounded-lg bg-pastel-blue/50 px-3 py-2 text-[12px] text-blue-900">
                Submitting sends the booking for approval. The unit is only blocked for this customer after a different authorized approver confirms. Pricing is snapshotted immutably.
            </p>
        @endif

        <div class="mt-5 flex justify-between">
            <button type="button" wire:click="back" @disabled($step === 1) class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] disabled:opacity-40 cursor-pointer">Back</button>
            @if($step < 4)
                <button type="button" wire:click="next" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Continue</button>
            @else
                <button type="button" wire:click="submit" wire:loading.attr="disabled" @disabled(! $quote) class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-50 cursor-pointer">
                    <span wire:loading.remove>Submit for approval</span><span wire:loading>Submitting…</span>
                </button>
            @endif
        </div>
    </div>
</div>
