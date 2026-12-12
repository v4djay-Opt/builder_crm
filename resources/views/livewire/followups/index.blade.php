<div>
    <x-page-header title="Follow-ups" subtitle="Your scheduled tasks — overdue items highlighted.">
        <div class="flex rounded-lg border border-line bg-white p-0.5" role="tablist" aria-label="Follow-up views">
            @foreach(['upcoming' => 'Upcoming', 'overdue' => 'Overdue ('.$counts['overdue'].')', 'completed' => 'Completed'] as $key => $label)
                <button type="button" wire:click="$set('view', '{{ $key }}')" role="tab" aria-selected="{{ $view === $key ? 'true' : 'false' }}"
                        class="min-h-[36px] rounded-md px-3 text-[12px] font-medium cursor-pointer {{ $view === $key ? 'bg-primary text-white' : 'text-muted hover:text-ink' }}">{{ $label }}</button>
            @endforeach
        </div>
    </x-page-header>

    @if($errorMessage)
        <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }} <button type="button" wire:click="$set('errorMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>
    @endif

    <div class="mt-4 space-y-2">
        @forelse($items as $fu)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-white px-4 py-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-pastel-blue px-2 py-0.5 text-[11px] font-semibold capitalize text-blue-800">{{ $fu->type }}</span>
                        <a href="{{ route('leads.show', $fu->lead_id) }}" class="text-[13px] font-medium text-primary hover:underline">{{ $fu->lead?->contact?->name ?? 'Customer task' }}</a>
                        @if($fu->status === 'pending' && $fu->due_at->isPast())<span class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-700">OVERDUE</span>@endif
                    </div>
                    <p class="mt-0.5 text-[12px] text-muted">
                        {{ $fu->due_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}
                        · {{ $fu->assignee->user->name }}
                        @if($fu->reschedule_count)> · rescheduled {{ $fu->reschedule_count }}×@endif
                        @if($fu->note) — {{ $fu->note }}@endif
                    </p>
                </div>
                @if($fu->status === 'pending')
                    <div class="flex gap-2">
                        <button type="button" wire:click="startReschedule('{{ $fu->id }}')" class="min-h-[36px] rounded-lg border border-line px-3 text-[12px] font-medium cursor-pointer">Reschedule</button>
                        <button type="button" wire:click="startComplete('{{ $fu->id }}')" class="min-h-[36px] rounded-lg bg-primary px-3 text-[12px] font-semibold text-white cursor-pointer">Complete</button>
                    </div>
                @else
                    <span class="text-[12px] text-muted">{{ $fu->outcome ? ucfirst(str_replace('_', ' ', $fu->outcome)) : ucfirst($fu->status) }}</span>
                @endif
            </div>
        @empty
            <x-empty-state icon="followups" title="Nothing here" message="No {{ $view }} follow-ups right now." />
        @endforelse
    </div>

    @if($fuShowComplete)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Complete follow-up">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('fuShowComplete', false)"></div>
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Complete follow-up</h2>
                <div class="mt-3 space-y-2">
                    <label class="mb-1 block text-[13px] font-medium" for="ff-outcome">Outcome</label>
                    <select id="ff-outcome" wire:model="fuOutcome" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                        @foreach(['contacted'=>'Contacted','not_reached'=>'Not reached','interested'=>'Interested','not_interested'=>'Not interested','callback'=>'Callback requested','other'=>'Other'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <label class="mb-1 block text-[13px] font-medium" for="ff-remarks">Remarks</label>
                    <textarea id="ff-remarks" wire:model="fuRemarks" rows="2" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('fuShowComplete', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="button" wire:click="complete" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Complete</button>
                </div>
            </div>
        </div>
    @endif

    @if($showReschedule)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Reschedule follow-up">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showReschedule', false)"></div>
            <form wire:submit="reschedule" class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Reschedule</h2>
                <label class="mt-3 mb-1 block text-[13px] font-medium" for="rs-at">New date/time</label>
                <input id="rs-at" type="datetime-local" wire:model="rescheduleAt" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                @error('rescheduleAt')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showReschedule', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="submit" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Reschedule</button>
                </div>
            </form>
        </div>
    @endif
</div>
