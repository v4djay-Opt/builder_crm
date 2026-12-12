<div>
    <x-page-header :title="$project->name" :subtitle="($project->city ?? '—').' · '.$project->code.' · '.ucfirst($project->status)">
        @if($canManage)
            @if($project->status === 'draft')
                <button type="button" wire:click="activate" class="min-h-[40px] rounded-lg bg-pastel-mint px-4 py-2 text-[13px] font-semibold text-green-800 cursor-pointer">Activate</button>
            @endif
            <button type="button" wire:click="$set('showWizard', true)" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white cursor-pointer">Generate units</button>
        @endif
        <a href="{{ route('inventory.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium cursor-pointer flex items-center">Inventory matrix</a>
    </x-page-header>

    <div class="mt-5 grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-line bg-white p-4">
            <h2 class="text-[15px] font-semibold">Towers</h2>
            <ul class="mt-2 space-y-1.5 text-[13px]">
                @forelse($towers as $tower)
                    <li class="flex justify-between rounded-lg bg-canvas px-3 py-1.5"><span>{{ $tower->name }}</span><span class="text-muted">{{ $tower->units_count }} units</span></li>
                @empty
                    <li class="text-muted">No towers — use the generator.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-xl border border-line bg-white p-4">
            <h2 class="text-[15px] font-semibold">Configurations</h2>
            <ul class="mt-2 space-y-1.5 text-[13px]">
                @forelse($configurations as $c)
                    <li class="flex justify-between rounded-lg bg-canvas px-3 py-1.5"><span>{{ $c->name }}</span><span class="text-muted">{{ $c->super_area ? number_format((float) $c->super_area).' sq.ft' : '—' }}</span></li>
                @empty
                    <li class="text-muted">None yet.</li>
                @endforelse
            </ul>
            @if($canManage)
                <form wire:submit="createConfiguration" class="mt-3 space-y-2">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="sr-only" for="cfg-name">Configuration name</label>
                            <input id="cfg-name" wire:model="configName" placeholder="e.g. 2BHK" class="min-h-[38px] w-full rounded-lg border border-line px-2.5 text-[13px]">
                            @error('configName')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="sr-only" for="cfg-area">Super area sq.ft</label>
                            <input id="cfg-area" wire:model="configSuperArea" placeholder="Super area sq.ft" inputmode="decimal" class="min-h-[38px] w-full rounded-lg border border-line px-2.5 text-[13px]">
                            @error('configSuperArea')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <button type="submit" class="min-h-[38px] rounded-lg border border-line px-3 text-[12px] font-medium cursor-pointer">+ Add configuration</button>
                </form>
            @endif
        </div>
        <div class="rounded-xl border border-line bg-white p-4">
            <h2 class="text-[15px] font-semibold">Project details</h2>
            <dl class="mt-2 space-y-1.5 text-[13px]">
                <div class="flex justify-between"><dt class="text-muted">Developer</dt><dd>{{ $project->developer ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">RERA</dt><dd>{{ $project->rera_number ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Total units</dt><dd>{{ $unitCount }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Created</dt><dd>{{ $project->created_at->format('d M Y') }}</dd></div>
            </dl>
            @if($canManage && $project->status !== 'archived')
                <form wire:submit="archive" class="mt-4" onsubmit="return confirm('Archive this project? It stays in reports but disappears from active selectors.')">
                    <button type="submit" class="min-h-[38px] rounded-lg border border-red-200 px-3 text-[12px] font-medium text-red-600 cursor-pointer">Archive project</button>
                </form>
            @endif
        </div>
    </div>

    <div class="mt-4 rounded-xl border border-line bg-white p-4">
        <h2 class="text-[15px] font-semibold">Units <span class="text-muted font-normal">(showing {{ $recentUnits->count() }} of {{ $unitCount }})</span></h2>
        <div class="scroll-x mt-2" tabindex="0">
            <table class="w-full min-w-[640px] text-[13px]">
                <thead><tr class="border-b border-line text-left text-muted">
                    <th class="py-2 pr-4 font-medium">Unit</th><th class="py-2 pr-4 font-medium">Tower/Floor</th><th class="py-2 pr-4 font-medium">Type</th><th class="py-2 pr-4 font-medium">Status</th><th class="py-2 pr-4 font-medium">Price</th>@if($canManage)<th class="py-2 font-medium"><span class="sr-only">Actions</span></th>@endif
                </tr></thead>
                <tbody>
                @foreach($recentUnits as $unit)
                    <tr class="border-b border-line/60">
                        <td class="py-2 pr-4 font-medium">{{ $unit->unit_number }}</td>
                        <td class="py-2 pr-4">{{ $unit->tower->name }} / {{ $unit->floor->name }}</td>
                        <td class="py-2 pr-4">{{ $unit->configuration?->name ?? '—' }}</td>
                        <td class="py-2 pr-4"><span class="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-semibold uppercase">{{ $unit->status }}</span></td>
                        <td class="py-2 pr-4">{{ $unit->currentPrice ? \App\Support\Money::format($unit->currentPrice->totalPaise()) : '—' }}</td>
                        @if($canManage)
                            <td class="py-2">
                                @if(! in_array($unit->status, ['booked', 'sold']))
                                    <button type="button" wire:click="startPrice('{{ $unit->id }}')" class="min-h-[36px] rounded-lg px-2 text-[12px] font-medium text-primary hover:underline cursor-pointer">Set price</button>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Unit generation wizard --}}
    @if($showWizard)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Generate units" @keydown.escape.window="$wire.set('showWizard', false)">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showWizard', false)"></div>
            <div class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Generate units</h2>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="w-tower">Tower name</label>
                        <input id="w-tower" wire:model="towerName" placeholder="Tower A" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('towerName') border-red-400 @enderror">
                        @error('towerName')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="w-config">Configuration</label>
                        <select id="w-config" wire:model="wizardConfig" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] cursor-pointer">
                            <option value="">None</option>
                            @foreach($configurations as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="w-floors">Floors</label>
                        <input id="w-floors" type="number" wire:model="floorCount" min="1" max="60" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="w-upf">Units per floor</label>
                        <input id="w-upf" type="number" wire:model="unitsPerFloor" min="1" max="12" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                    <div class="col-span-2">
                        <label class="mb-1 block text-[13px] font-medium" for="w-pattern">Numbering pattern</label>
                        <input id="w-pattern" wire:model="unitPattern" class="min-h-[40px] w-full rounded-lg border border-line px-3 font-mono text-[13px]">
                        <p class="mt-1 text-[11px] text-muted">Tokens: {tower}, {floor}, {unit} — e.g. {tower}-{floor}{unit} → A-101</p>
                    </div>
                    <div class="col-span-2">
                        <label class="mb-1 block text-[13px] font-medium" for="w-rate">Base rate ₹/sq.ft (optional)</label>
                        <input id="w-rate" wire:model="baseRate" inputmode="decimal" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                </div>
                <div class="mt-3 flex gap-2">
                    <button type="button" wire:click="previewWizard" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] font-medium cursor-pointer">Preview</button>
                    @if($previewReady)
                        <button type="button" wire:click="generateUnits" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">
                            Generate {{ count($wizardPreview) - $wizardPreviewCollisions }} units
                        </button>
                    @endif
                </div>
                @if($previewReady)
                    <p class="mt-3 text-[13px] {{ $wizardPreviewCollisions ? 'text-amber-700' : 'text-green-700' }}">
                        {{ count($wizardPreview) - $wizardPreviewCollisions }} new units, {{ $wizardPreviewCollisions }} skipped (unit number already exists).
                    </p>
                    <div class="mt-2 max-h-40 overflow-y-auto rounded-lg border border-line p-2">
                        <div class="flex flex-wrap gap-1">
                            @foreach($wizardPreview as $row)
                                <span class="rounded px-1.5 py-0.5 font-mono text-[11px] {{ $row['collision'] ? 'bg-red-50 text-red-600 line-through' : 'bg-canvas' }}">{{ $row['number'] }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Price modal --}}
    @if($showPriceModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Set price" @keydown.escape.window="$wire.set('showPriceModal', false)">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showPriceModal', false)"></div>
            <form wire:submit="savePrice" class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">New price version</h2>
                <p class="mt-1 text-[12px] text-muted">Versioned — history is preserved, never overwritten.</p>
                <div class="mt-3">
                    <label class="mb-1 block text-[13px] font-medium" for="price-amt">Total price (₹)</label>
                    <input id="price-amt" wire:model="priceAmount" inputmode="decimal" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('priceAmount') border-red-400 @enderror">
                    @error('priceAmount')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showPriceModal', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="submit" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Save version</button>
                </div>
            </form>
        </div>
    @endif
</div>
