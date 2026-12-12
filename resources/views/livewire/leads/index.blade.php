<div>
    <x-page-header title="Leads" subtitle="Search, filter and manage your sales pipeline.">
        @if($canWrite)
            <button type="button" wire:click="$set('showCreate', true)" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white cursor-pointer">+ New lead</button>
        @endif
    </x-page-header>

    @if($createdMessage)
        <div class="mt-3 rounded-lg bg-pastel-mint px-3 py-2 text-[13px] text-green-800" role="status">{{ $createdMessage }} <button type="button" wire:click="$set('createdMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-2">
        <label class="sr-only" for="l-search">Search leads</label>
        <input id="l-search" wire:model.live.debounce.300ms="search" placeholder="Search name, phone, email…" class="min-h-[40px] w-64 rounded-lg border border-line px-3 text-[13px]">
        <label class="sr-only" for="l-stage">Stage</label>
        <select id="l-stage" wire:model.live="stageFilter" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="">All stages</option>
            @foreach($stages as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
        </select>
        <label class="sr-only" for="l-source">Source</label>
        <select id="l-source" wire:model.live="sourceFilter" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="">All sources</option>
            @foreach(['meta'=>'Meta','google'=>'Google','website'=>'Website','referral'=>'Referral','walkin'=>'Walk-in','property_portal'=>'Property Portal','partner'=>'Partner','manual'=>'Manual','other'=>'Other'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
        <label class="sr-only" for="l-project">Project</label>
        <select id="l-project" wire:model.live="projectFilter" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="">All projects</option>
            @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
        </select>
        <label class="sr-only" for="l-priority">Priority</label>
        <select id="l-priority" wire:model.live="priorityFilter" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="">All priorities</option>
            <option value="hot">Hot</option><option value="warm">Warm</option><option value="cold">Cold</option>
        </select>
        <label class="sr-only" for="l-owner">Owner</label>
        <select id="l-owner" wire:model.live="ownerFilter" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="">All owners</option>
            @foreach($owners as $o)<option value="{{ $o->id }}">{{ $o->user->name }}</option>@endforeach
        </select>
        <label class="sr-only" for="l-sort">Sort</label>
        <select id="l-sort" wire:model.live="sort" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="newest">Newest</option>
            <option value="score">Score</option>
            <option value="followup">Next follow-up</option>
        </select>
    </div>

    <div class="scroll-x mt-3 rounded-xl border border-line bg-white" tabindex="0">
        <table class="w-full min-w-[860px] text-[13px]">
            <thead><tr class="border-b border-line text-left text-muted">
                <th class="px-4 py-2.5 font-medium">Lead</th><th class="py-2.5 pr-4 font-medium">Contact</th><th class="py-2.5 pr-4 font-medium">Project</th><th class="py-2.5 pr-4 font-medium">Stage</th><th class="py-2.5 pr-4 font-medium">Score</th><th class="py-2.5 pr-4 font-medium">Owner</th><th class="py-2.5 pr-4 font-medium">Source</th><th class="py-2.5 pr-4 font-medium">Next follow-up</th>
            </tr></thead>
            <tbody>
            @forelse($leads as $lead)
                <tr class="border-b border-line/60 hover:bg-canvas/50 cursor-pointer" onclick="window.location='{{ route('leads.show', $lead->id) }}'">
                    <td class="px-4 py-2.5">
                        <span class="font-medium text-primary">{{ $lead->contact->name }}</span>
                        <span class="ml-1.5 rounded-full px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $lead->priority === 'hot' ? 'bg-rose-100 text-rose-700' : ($lead->priority === 'warm' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ $lead->priority }}</span>
                    </td>
                    <td class="py-2.5 pr-4 text-muted">{{ $lead->contact->phone_e164 ?? $lead->contact->email }}</td>
                    <td class="py-2.5 pr-4">{{ $lead->project?->name ?? '—' }}</td>
                    <td class="py-2.5 pr-4"><span class="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium">{{ $lead->stage?->name ?? '—' }}</span></td>
                    <td class="py-2.5 pr-4 font-semibold">{{ $lead->score }}</td>
                    <td class="py-2.5 pr-4">{{ $lead->owner?->user?->name ?? 'Unassigned' }}</td>
                    <td class="py-2.5 pr-4 capitalize">{{ $lead->source }}</td>
                    <td class="py-2.5 pr-4">
                        @if($lead->next_followup_at)
                            <span class="{{ $lead->next_followup_at->isPast() ? 'font-semibold text-red-600' : '' }}">{{ $lead->next_followup_at->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
                        @else — @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-muted">No leads match the current filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $leads->links() }}</div>

    @if($showCreate)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="New lead" @keydown.escape.window="$wire.set('showCreate', false)">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showCreate', false)"></div>
            <form wire:submit="createLead" class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">New lead</h2>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="nl-name">Full name</label>
                        <input id="nl-name" wire:model="name" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('name') border-red-400 @enderror">
                        @error('name')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="nl-phone">Mobile</label>
                            <input id="nl-phone" wire:model="phone" inputmode="tel" placeholder="98765 43210" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('phone') border-red-400 @enderror">
                            @error('phone')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="nl-email">Email (optional)</label>
                            <input id="nl-email" wire:model="email" type="email" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('email') border-red-400 @enderror">
                            @error('email')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="nl-project">Project interest</label>
                            <select id="nl-project" wire:model="projectId" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                                <option value="">Unknown</option>
                                @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="nl-source">Source</label>
                            <select id="nl-source" wire:model="source" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                                @foreach(['manual'=>'Manual','walkin'=>'Walk-in','referral'=>'Referral','website'=>'Website','meta'=>'Meta','google'=>'Google','property_portal'=>'Property Portal','partner'=>'Partner','other'=>'Other'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="nl-bmin">Budget min (₹)</label>
                            <input id="nl-bmin" wire:model="budgetMin" inputmode="numeric" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        </div>
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="nl-bmax">Budget max (₹)</label>
                            <input id="nl-bmax" wire:model="budgetMax" inputmode="numeric" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="nl-timeline">Purchase timeline</label>
                        <select id="nl-timeline" wire:model="timeline" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                            <option value="">Unknown</option>
                            @foreach(['immediate'=>'Immediate','1-3 months'=>'1–3 months','3-6 months'=>'3–6 months','6+ months'=>'6+ months'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" wire:click="$set('showCreate', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Create lead</button>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>
