<div>
    <x-page-header title="Inventory & Sales Operations" subtitle="Project-wise inventory, unit status and sales pipeline in one place.">
        <label class="sr-only" for="inv-project">Project</label>
        <select id="inv-project" wire:model.live="projectId" class="min-h-[40px] rounded-lg border border-line bg-white px-3 text-[13px] font-medium cursor-pointer">
            @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
        </select>
    </x-page-header>

    @if(! $project)
        <x-empty-state class="mt-6" icon="inventory" title="No projects yet" message="Create a project with towers, floors and units to see the live inventory matrix." />
    @else
        {{-- KPI strip --}}
        <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-kpi-card label="Total Units" :value="$totalUnits" icon="inventory" tint="blue" />
            <x-kpi-card label="Available" :value="$counts['available']" icon="check" tint="green" :note="$totalUnits ? round($counts['available'] / $totalUnits * 100, 1).'% of inventory' : null" />
            <x-kpi-card label="Booked" :value="$counts['booked']" icon="bookings" tint="violet" />
            <x-kpi-card label="Sold" :value="$counts['sold']" icon="rupee" tint="pink" />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-[1fr,340px]">
            {{-- Unit matrix --}}
            <div class="rounded-xl border border-line bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-[15px] font-semibold">Unit Inventory — {{ $project->name }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="sr-only" for="f-tower">Tower</label>
                        <select id="f-tower" wire:model.live="towerId" class="min-h-[36px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
                            <option value="">All towers</option>
                            @foreach($towers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                        </select>
                        <label class="sr-only" for="f-floor">Floor</label>
                        <select id="f-floor" wire:model.live="floorId" class="min-h-[36px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
                            <option value="">All floors</option>
                            @foreach($floors as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
                        </select>
                        <label class="sr-only" for="f-config">Type</label>
                        <select id="f-config" wire:model.live="configFilter" class="min-h-[36px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
                            <option value="">All types</option>
                            @foreach($configurations as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                        <label class="sr-only" for="f-status">Status</label>
                        <select id="f-status" wire:model.live="statusFilter" class="min-h-[36px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
                            <option value="">All statuses</option>
                            @foreach(['available', 'hold', 'blocked', 'booked', 'sold'] as $s)<option value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach
                        </select>
                        <button type="button" wire:click="$set('towerId', null); $set('floorId', null); $set('configFilter', ''); $set('statusFilter', '')" class="min-h-[36px] rounded-lg px-2 text-[12px] font-medium text-primary hover:underline cursor-pointer">Reset</button>
                    </div>
                </div>

                @if($errorMessage)
                    <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }}</div>
                @endif

                {{-- Legend: label + icon, not colour alone --}}
                <div class="mt-3 flex flex-wrap gap-3 text-[12px]" role="list" aria-label="Status legend">
                    <span role="listitem" class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-status-available"></span>Available ({{ $counts['available'] }})</span>
                    <span role="listitem" class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-status-hold"></span>Hold ({{ $counts['hold'] }})</span>
                    <span role="listitem" class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-status-booked"></span>Booked ({{ $counts['booked'] }})</span>
                    <span role="listitem" class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-status-sold"></span>Sold ({{ $counts['sold'] }})</span>
                    <span role="listitem" class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-status-blocked"></span>Blocked ({{ $counts['blocked'] }})</span>
                </div>

                @php
                    $statusClasses = [
                        'available' => 'border-green-200 bg-green-50/70 hover:border-green-400',
                        'hold' => 'border-amber-300 bg-amber-50 hover:border-amber-400',
                        'blocked' => 'border-slate-300 bg-slate-100 text-slate-500',
                        'booked' => 'border-blue-300 bg-blue-50 hover:border-blue-400',
                        'sold' => 'border-rose-300 bg-rose-50 hover:border-rose-400',
                    ];
                    $statusBadge = [
                        'available' => 'text-green-700', 'hold' => 'text-amber-700', 'blocked' => 'text-slate-500',
                        'booked' => 'text-blue-700', 'sold' => 'text-rose-700',
                    ];
                @endphp
                <div class="scroll-x mt-3" tabindex="0" role="region" aria-label="Unit matrix, horizontally scrollable">
                    <div class="grid min-w-[560px] grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5">
                        @forelse($units as $u)
                            <button type="button" wire:click="selectUnit('{{ $u->id }}')"
                                    class="flex min-h-[44px] flex-col rounded-lg border p-2 text-left transition-colors duration-150 cursor-pointer {{ $statusClasses[$u->status] }} {{ $selectedUnit === $u->id ? 'ring-2 ring-primary ring-offset-1' : '' }}"
                                    aria-label="Unit {{ $u->unit_number }}, {{ $u->configuration?->name }}, {{ $u->status }}">
                                <span class="text-[13px] font-semibold">{{ $u->unit_number }}</span>
                                <span class="text-[11px] text-muted">{{ $u->configuration?->name ?? '—' }}@if($u->super_area) · {{ number_format((float) $u->super_area) }} sq.ft @endif</span>
                                <span class="text-[11px] font-medium">{{ $u->currentPrice ? \App\Support\Money::compact($u->currentPrice->totalPaise()) : '—' }}</span>
                                <span class="mt-0.5 flex items-center gap-1 text-[10px] font-semibold uppercase tracking-wide {{ $statusBadge[$u->status] }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $u->status }}
                                </span>
                            </button>
                        @empty
                            <p class="col-span-full py-8 text-center text-[13px] text-muted">No units match the current filters.</p>
                        @endforelse
                    </div>
                </div>
                @if($units->count() >= 500)
                    <p class="mt-2 text-[12px] text-muted">Showing first 500 units — narrow the tower/floor filters.</p>
                @endif
            </div>

            {{-- Status donut + value bars --}}
            <div class="space-y-4">
                <div class="rounded-xl border border-line bg-white p-4">
                    <h2 class="text-[15px] font-semibold">Inventory by Status</h2>
                    <div class="mx-auto mt-2 max-w-[220px]">
                        <x-chart-donut id="inv-status-donut" :labels="['Available','Hold','Booked','Sold','Blocked']" :values="[$counts['available'],$counts['hold'],$counts['booked'],$counts['sold'],$counts['blocked']]" :colors="['#16A34A','#D97706','#2563EB','#E11D48','#64748B']" :center="$totalUnits.' Units'" />
                    </div>
                    <ul class="mt-3 space-y-1 text-[12px]">
                        @foreach(['available' => ['Available', '#16A34A'], 'hold' => ['Hold', '#D97706'], 'booked' => ['Booked', '#2563EB'], 'sold' => ['Sold', '#E11D48'], 'blocked' => ['Blocked', '#64748B']] as $key => [$label, $color])
                            <li class="flex items-center justify-between">
                                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{{ $color }}"></span>{{ $label }}</span>
                                <span class="font-medium">{{ $counts[$key] }} <span class="text-muted">({{ $totalUnits ? round($counts[$key] / $totalUnits * 100, 1) : 0 }}%)</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="rounded-xl border border-line bg-white p-4">
                    <h2 class="text-[15px] font-semibold">Inventory Value</h2>
                    @php $maxVal = max(1, max($statusValues)); @endphp
                    <ul class="mt-3 space-y-2.5">
                        @foreach(['available' => ['Available', '#16A34A'], 'booked' => ['Booked', '#2563EB'], 'sold' => ['Sold', '#E11D48'], 'hold' => ['Hold', '#D97706'], 'blocked' => ['Blocked', '#64748B']] as $key => [$label, $color])
                            <li>
                                <div class="flex items-center justify-between text-[12px]">
                                    <span>{{ $label }}</span>
                                    <span class="font-semibold">{{ \App\Support\Money::compact($statusValues[$key]) }}</span>
                                </div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-canvas">
                                    <div class="h-full rounded-full" style="width:{{ round($statusValues[$key] / $maxVal * 100) }}%;background:{{ $color }}"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-[11px] text-muted">Current listed price by status. Booked contractual value is reported separately in payments.</p>
                </div>
            </div>
        </div>

        {{-- Unit drawer --}}
        @if($unit)
            <div class="fixed inset-0 z-40 flex justify-end" role="dialog" aria-modal="true" aria-label="Unit {{ $unit->unit_number }} details" @keydown.escape.window="$wire.closeUnit()">
                <div class="fixed inset-0 bg-ink/40" wire:click="closeUnit"></div>
                <div class="relative h-full w-full max-w-md overflow-y-auto bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-line px-5 py-4">
                        <h2 class="text-[17px] font-semibold">Unit {{ $unit->unit_number }}</h2>
                        <button type="button" wire:click="closeUnit" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg hover:bg-canvas cursor-pointer" aria-label="Close"><x-icon name="x" :size="18" /></button>
                    </div>
                    <div class="space-y-4 px-5 py-4">
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-[13px]">
                            <div><dt class="text-muted">Project</dt><dd class="font-medium">{{ $unit->project->name }}</dd></div>
                            <div><dt class="text-muted">Tower / Floor</dt><dd class="font-medium">{{ $unit->tower->name }} / {{ $unit->floor->name }}</dd></div>
                            <div><dt class="text-muted">Type</dt><dd class="font-medium">{{ $unit->configuration?->name ?? '—' }}</dd></div>
                            <div><dt class="text-muted">Super area</dt><dd class="font-medium">{{ $unit->super_area ? number_format((float) $unit->super_area).' sq.ft' : '—' }}</dd></div>
                            <div><dt class="text-muted">Status</dt><dd><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase {{ $statusBadge[$unit->status] }} bg-canvas">{{ $unit->status }}</span></dd></div>
                            <div><dt class="text-muted">Current price</dt><dd class="font-semibold">{{ $unit->currentPrice ? \App\Support\Money::format($unit->currentPrice->totalPaise()) : 'Not priced' }}</dd></div>
                        </dl>

                        @if($activeHold)
                            <div class="rounded-lg bg-pastel-amber px-3 py-2 text-[13px] text-amber-800" role="status"
                                 x-data="{ expiry: new Date('{{ $activeHold->expires_at->toIso8601String() }}'), left: '' }"
                                 x-init="setInterval(() => { const s = Math.max(0, Math.floor((expiry - new Date()) / 1000)); left = Math.floor(s/60) + 'm ' + (s%60) + 's'; }, 1000)">
                                Active hold expires in <span class="font-mono font-semibold" x-text="left"></span> ({{ $activeHold->expires_at->setTimezone('Asia/Kolkata')->format('h:i A') }})
                            </div>
                        @endif

                        <div class="flex flex-wrap gap-2">
                            @if($unit->status === 'available' && $canHold)
                                <button type="button" wire:click="startHold('{{ $unit->id }}')" class="min-h-[40px] rounded-lg bg-amber-500 px-4 text-[13px] font-semibold text-white cursor-pointer">Hold unit</button>
                            @endif
                            @if($unit->status === 'hold' && $canHold)
                                <button type="button" wire:click="releaseUnit('{{ $unit->id }}')" class="min-h-[40px] rounded-lg border border-line bg-white px-4 text-[13px] font-medium cursor-pointer">Release hold</button>
                            @endif
                            @if($unit->status === 'available' && $canManage)
                                <button type="button" wire:click="blockUnit('{{ $unit->id }}')" class="min-h-[40px] rounded-lg border border-line bg-white px-4 text-[13px] font-medium cursor-pointer">Block</button>
                            @endif
                            @if($unit->status === 'blocked' && $canManage)
                                <button type="button" wire:click="unblockUnit('{{ $unit->id }}')" class="min-h-[40px] rounded-lg border border-line bg-white px-4 text-[13px] font-medium cursor-pointer">Unblock</button>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-[13px] font-semibold">Price history</h3>
                            <ul class="mt-2 space-y-1 text-[12px]">
                                @forelse($unit->priceVersions as $pv)
                                    <li class="flex justify-between rounded-lg bg-canvas px-3 py-1.5">
                                        <span class="text-muted">{{ $pv->effective_at->setTimezone('Asia/Kolkata')->format('d M Y') }}</span>
                                        <span class="font-medium">{{ \App\Support\Money::format($pv->totalPaise()) }}</span>
                                    </li>
                                @empty
                                    <li class="text-muted">No price versions recorded.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Hold confirm --}}
        @if($confirmHold)
            <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="alertdialog" aria-modal="true" aria-label="Confirm hold">
                <div class="fixed inset-0 bg-ink/50" wire:click="$set('confirmHold', false)"></div>
                <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                    <h2 class="text-[17px] font-semibold">Hold this unit?</h2>
                    <p class="mt-1.5 text-[13px] text-muted">A temporary hold blocks other users from booking it. Expired holds release automatically.</p>
                    <div class="mt-3">
                        <label class="mb-1 block text-[13px] font-medium" for="hold-minutes">Hold duration (minutes, 5–1440)</label>
                        <input id="hold-minutes" type="number" wire:model="holdMinutes" min="5" max="1440" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" wire:click="$set('confirmHold', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                        <button type="button" wire:click="confirmHoldNow" class="min-h-[40px] rounded-lg bg-amber-500 px-4 text-[13px] font-semibold text-white cursor-pointer">Hold unit</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
