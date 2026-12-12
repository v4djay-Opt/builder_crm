<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-900">Channel Partners</h1>
            <p class="mt-1 text-sm text-gray-500">Partner onboarding, attribution reviews, commissions and payouts.</p>
        </div>
        <button wire:click="$set('showCreate', true)" class="btn-primary">+ Onboard Partner</button>
    </div>

    @if($flashMessage)<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flashMessage }}</div>@endif
    @if($errorMessage)<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errorMessage }}</div>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- partner list --}}
        <div class="card p-0 overflow-hidden">
            <div class="border-b border-gray-100 px-4 py-3 text-sm font-semibold text-gray-700">Partners ({{ $partners->count() }})</div>
            <div class="divide-y divide-gray-100">
                @forelse($partners as $partner)
                    <button wire:click="$set('selectedPartner', '{{ $partner->id }}')" class="w-full px-4 py-3 text-left hover:bg-gray-50 {{ $selectedPartner === $partner->id ? 'bg-navy-50' : '' }}">
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-gray-800">{{ $partner->company_name }}</span>
                            <span class="text-xs {{ $partner->status === 'active' ? 'text-emerald-600' : 'text-gray-400' }}">{{ ucfirst($partner->status) }}</span>
                        </div>
                        <div class="mt-0.5 text-xs text-gray-500">
                            {{ $partner->commission_kind === 'percent' ? number_format($partner->commission_value / 100, 2).'%' : \App\Support\Money::format($partner->commission_value) }} ·
                            {{ $partner->registrations_count }} regs · {{ $partner->commissions_count }} commissions
                        </div>
                    </button>
                @empty
                    <p class="px-4 py-6 text-sm text-gray-400">No partners yet.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            {{-- conflict review queue --}}
            @if($pendingReviews->count())
                <div class="card border-amber-200 bg-amber-50/40">
                    <h2 class="font-semibold text-amber-900">Attribution Review Queue ({{ $pendingReviews->count() }})</h2>
                    <div class="mt-3 divide-y divide-amber-100">
                        @foreach($pendingReviews as $reg)
                            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div class="text-sm">
                                    <span class="font-medium text-gray-800">{{ $reg->customer_name }}</span>
                                    <span class="text-gray-500"> by {{ $reg->partner->company_name }}</span>
                                    @if($reg->project)<span class="text-xs text-gray-400"> · {{ $reg->project->name }}</span>@endif
                                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-700">{{ str_replace('_', ' ', $reg->status) }}</span>
                                </div>
                                <div class="flex gap-2">
                                    <button wire:click="reviewRegistration('{{ $reg->id }}', true)" class="rounded-lg bg-emerald-600 px-3 py-1 text-xs font-medium text-white">Accept</button>
                                    <button wire:click="reviewRegistration('{{ $reg->id }}', false)" class="rounded-lg bg-gray-200 px-3 py-1 text-xs font-medium text-gray-700">Reject</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- commissions ledger --}}
            <div class="card p-0 overflow-hidden">
                <div class="border-b border-gray-100 px-4 py-3 text-sm font-semibold text-gray-700">Commissions</div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs text-gray-500">
                        <tr><th class="px-4 py-2">Partner</th><th class="px-4 py-2">Booking</th><th class="px-4 py-2">Amount</th><th class="px-4 py-2">Paid</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($commissions as $commission)
                            <tr class="{{ $commission->amount_paise < 0 ? 'text-red-700' : '' }}">
                                <td class="px-4 py-2">{{ $commission->partner->company_name }}</td>
                                <td class="px-4 py-2">{{ $commission->booking?->customer?->contact?->full_name ?? '—' }}</td>
                                <td class="px-4 py-2">{{ \App\Support\Money::format($commission->amount_paise) }}</td>
                                <td class="px-4 py-2">{{ \App\Support\Money::format($commission->paid_paise) }}</td>
                                <td class="px-4 py-2"><span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs">{{ str_replace('_', ' ', $commission->status) }}</span></td>
                                <td class="px-4 py-2 text-right">
                                    @if($commission->status === 'pending')<button wire:click="markEligible('{{ $commission->id }}')" class="text-xs font-medium text-navy-700">Mark eligible</button>@endif
                                    @if($commission->status === 'eligible')<button wire:click="approveCommission('{{ $commission->id }}')" class="text-xs font-medium text-emerald-700">Approve</button>@endif
                                    @if(in_array($commission->status, ['approved', 'partially_paid']))<button wire:click="startPayout('{{ $commission->id }}')" class="text-xs font-medium text-navy-700">Payout</button>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No commissions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- selected partner detail --}}
            @if($selected)
                <div class="card">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800">{{ $selected->company_name }} — detail</h2>
                        <button wire:click="$set('selectedPartner', null)" class="text-xs text-gray-400">Close</button>
                    </div>
                    <div class="mt-3 grid gap-4 md:grid-cols-2 text-sm">
                        <div>
                            <h3 class="text-xs font-semibold uppercase text-gray-400">Registrations</h3>
                            <ul class="mt-1 space-y-1">
                                @forelse($selected->registrations->take(10) as $reg)
                                    <li class="flex justify-between"><span>{{ $reg->customer_name }}</span><span class="text-xs text-gray-400">{{ $reg->status }}</span></li>
                                @empty
                                    <li class="text-gray-400">None</li>
                                @endforelse
                            </ul>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold uppercase text-gray-400">Payout history</h3>
                            <ul class="mt-1 space-y-1">
                                @forelse($selected->payouts->take(10) as $payout)
                                    <li class="flex justify-between"><span>{{ \App\Support\Money::format($payout->amount_paise) }}</span><span class="text-xs text-gray-400">{{ $payout->reference }}</span></li>
                                @empty
                                    <li class="text-gray-400">None</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- onboard modal --}}
    @if($showCreate)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-navy-950/50 p-4" wire:click.self="$set('showCreate', false)">
            <div class="w-full max-w-md card">
                <h2 class="font-semibold text-gray-800">Onboard partner</h2>
                <div class="mt-4 space-y-3">
                    <input wire:model="companyName" placeholder="Company name *" class="input">
                    @error('companyName')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <input wire:model="contactPerson" placeholder="Contact person" class="input">
                    <input wire:model="phone" placeholder="Phone" class="input">
                    <input wire:model="email" placeholder="Email" class="input">
                    <input wire:model="rera" placeholder="RERA number" class="input">
                    <div class="flex gap-2">
                        <select wire:model="commissionKind" class="input">
                            <option value="percent">Percent (%)</option>
                            <option value="flat">Flat (₹)</option>
                        </select>
                        <input wire:model="commissionValue" placeholder="Value *" class="input">
                    </div>
                    @error('commissionValue')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Permitted projects (empty = all)</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($projects as $project)
                                <label class="flex items-center gap-1 text-xs"><input type="checkbox" wire:model="permittedProjects" value="{{ $project->id }}"> {{ $project->name }}</label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button wire:click="$set('showCreate', false)" class="btn-ghost">Cancel</button>
                    <button wire:click="createPartner" class="btn-primary">Onboard</button>
                </div>
            </div>
        </div>
    @endif

    {{-- payout modal --}}
    @if($showPayout)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-navy-950/50 p-4" wire:click.self="$set('showPayout', false)">
            <div class="w-full max-w-sm card">
                <h2 class="font-semibold text-gray-800">Record payout</h2>
                <div class="mt-4 space-y-3">
                    <input wire:model="payoutAmount" placeholder="Amount (₹)" class="input">
                    @error('payoutAmount')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <input wire:model="payoutReference" placeholder="UTR / reference *" class="input">
                    @error('payoutReference')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button wire:click="$set('showPayout', false)" class="btn-ghost">Cancel</button>
                    <button wire:click="postPayout" class="btn-primary">Post payout</button>
                </div>
            </div>
        </div>
    @endif
</div>
