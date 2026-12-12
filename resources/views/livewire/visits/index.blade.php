<div>
    <x-page-header title="Site Visits" subtitle="Scheduled and completed project visits.">
        <div class="flex rounded-lg border border-line bg-white p-0.5" role="tablist" aria-label="Visit views">
            <button type="button" wire:click="$set('view', 'upcoming')" role="tab" aria-selected="{{ $view === 'upcoming' ? 'true' : 'false' }}" class="min-h-[36px] rounded-md px-3 text-[12px] font-medium cursor-pointer {{ $view === 'upcoming' ? 'bg-primary text-white' : 'text-muted' }}">Upcoming ({{ $upcomingCount }})</button>
            <button type="button" wire:click="$set('view', 'completed')" role="tab" aria-selected="{{ $view === 'completed' ? 'true' : 'false' }}" class="min-h-[36px] rounded-md px-3 text-[12px] font-medium cursor-pointer {{ $view === 'completed' ? 'bg-primary text-white' : 'text-muted' }}">Completed ({{ $completedCount }})</button>
        </div>
    </x-page-header>

    @if($errorMessage)
        <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }} <button type="button" wire:click="$set('errorMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>
    @endif

    <div class="mt-4 space-y-2">
        @forelse($items as $visit)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-white px-4 py-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('leads.show', $visit->lead_id) }}" class="text-[13px] font-medium text-primary hover:underline">{{ $visit->lead->contact->name }}</a>
                        <span class="text-[12px] text-muted">{{ $visit->project->name }}</span>
                        <span class="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium">{{ str_replace('_', ' ', ucfirst($visit->status)) }}</span>
                    </div>
                    <p class="mt-0.5 text-[12px] text-muted">
                        {{ $visit->scheduled_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') ?? 'TBD' }}
                        · {{ $visit->assignee->user->name }}
                        @if($visit->meeting_point) · {{ $visit->meeting_point }}@endif
                        @if($visit->feedback) — {{ $visit->feedback }}@endif
                    </p>
                </div>
                @if(in_array($visit->status, ['proposed', 'scheduled']))
                    <div class="flex gap-2">
                        <button type="button" wire:click="noShow('{{ $visit->id }}')" class="min-h-[36px] rounded-lg border border-line px-3 text-[12px] font-medium cursor-pointer">No-show</button>
                        <button type="button" wire:click="startComplete('{{ $visit->id }}')" class="min-h-[36px] rounded-lg bg-primary px-3 text-[12px] font-semibold text-white cursor-pointer">Complete</button>
                    </div>
                @endif
            </div>
        @empty
            <x-empty-state icon="visits" title="No visits" message="Nothing scheduled here right now." />
        @endforelse
    </div>

    @if($showComplete)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Complete visit">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showComplete', false)"></div>
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Complete site visit</h2>
                <div class="mt-3 space-y-2">
                    <label class="mb-1 block text-[13px] font-medium" for="vx-outcome">Outcome</label>
                    <select id="vx-outcome" wire:model="visitOutcome" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                        @foreach(['interested'=>'Interested','not_interested'=>'Not interested','undecided'=>'Undecided','reschedule_requested'=>'Reschedule requested'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <label class="mb-1 block text-[13px] font-medium" for="vx-feedback">Feedback (required)</label>
                    <textarea id="vx-feedback" wire:model="visitFeedback" rows="3" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showComplete', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="button" wire:click="complete" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Complete visit</button>
                </div>
            </div>
        </div>
    @endif
</div>
