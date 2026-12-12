<div>
    <x-page-header title="Sales Pipeline" subtitle="Drag cards between stages — transitions are validated server-side.">
        <label class="sr-only" for="pp-project">Project</label>
        <select id="pp-project" wire:model.live="projectFilter" class="min-h-[40px] rounded-lg border border-line bg-white px-3 text-[13px] cursor-pointer">
            <option value="">All projects</option>
            @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
        </select>
    </x-page-header>

    @if($dragError)
        <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $dragError }} <button type="button" wire:click="$set('dragError', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>
    @endif

    <div class="scroll-x mt-4" tabindex="0" role="region" aria-label="Pipeline board, horizontally scrollable">
        <div class="flex min-w-max gap-3 pb-4"
             x-data="{
                 dragging: null,
                 start(lead, version) { this.dragging = { lead, version }; },
                 drop(stageId) {
                     if (!this.dragging) return;
                     $wire.moveCard(this.dragging.lead, stageId, this.dragging.version);
                     this.dragging = null;
                 }
             }">
            @foreach($columns as $column)
                <section class="w-72 shrink-0 rounded-xl border border-line bg-canvas/60 p-2.5"
                         aria-label="{{ $column['stage']->name }} column, {{ $column['count'] }} leads"
                         @dragover.prevent @drop="drop('{{ $column['stage']->id }}')">
                    <header class="flex items-center justify-between px-1.5 pb-2">
                        <h2 class="flex items-center gap-2 text-[13px] font-semibold">
                            <span class="h-2.5 w-2.5 rounded-full" style="background:{{ $column['stage']->color ?? '#64748B' }}"></span>
                            {{ $column['stage']->name }}
                        </h2>
                        <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-muted">{{ $column['count'] }}</span>
                    </header>
                    <div class="space-y-2">
                        @foreach($column['leads'] as $lead)
                            <article class="rounded-lg border border-line bg-white p-3 shadow-sm {{ $canWrite ? 'cursor-grab' : '' }}"
                                     @if($canWrite) draggable="true" @dragstart="start('{{ $lead->id }}', {{ $lead->version }})" @endif
                                     aria-label="Lead {{ $lead->contact->name }}, score {{ $lead->score }}">
                                <a href="{{ route('leads.show', $lead->id) }}" class="text-[13px] font-medium text-primary hover:underline">{{ $lead->contact->name }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-muted">
                                    <span>{{ $lead->project?->name ?? 'No project' }}</span>
                                    <span>·</span>
                                    <span class="{{ $lead->priority === 'hot' ? 'font-semibold text-rose-600' : ($lead->priority === 'warm' ? 'text-amber-600' : '') }}">{{ $lead->score }} pts</span>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between text-[11px]">
                                    <span class="text-muted">{{ $lead->owner?->user?->name ?? 'Unassigned' }}</span>
                                    @if($lead->next_followup_at)
                                        <span class="{{ $lead->next_followup_at->isPast() ? 'font-semibold text-red-600' : 'text-muted' }}">{{ $lead->next_followup_at->setTimezone('Asia/Kolkata')->format('d M') }}</span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                        @if($column['count'] > 30)
                            <p class="px-1.5 text-[11px] text-muted">+ {{ $column['count'] - 30 }} more — use the leads table filters</p>
                        @endif
                        @if($column['count'] === 0)
                            <p class="rounded-lg border border-dashed border-line px-3 py-4 text-center text-[12px] text-muted">No leads</p>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
    <p class="text-[11px] text-muted">Booked/Won is set by approved bookings only. Lost leads exit the board and require a mandatory reason.</p>
</div>
