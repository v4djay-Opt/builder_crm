<div>
    <x-page-header :title="$lead->contact->name" :subtitle="($lead->source_label ?? ucfirst($lead->source)).' · Created '.$lead->created_at->setTimezone('Asia/Kolkata')->format('d M Y')">
        <a href="{{ route('leads.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium cursor-pointer flex items-center">All leads</a>
        <a href="{{ route('pipeline.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium cursor-pointer flex items-center">Pipeline</a>
    </x-page-header>

    @if($errorMessage)
        <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }} <button type="button" wire:click="$set('errorMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>
    @endif

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-1">
            {{-- Contact / facts --}}
            <div class="rounded-xl border border-line bg-white p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-semibold">Lead details</h2>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase {{ $lead->priority === 'hot' ? 'bg-rose-100 text-rose-700' : ($lead->priority === 'warm' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ $lead->priority }} · {{ $lead->score }}</span>
                </div>
                <dl class="mt-3 space-y-2 text-[13px]">
                    <div class="flex justify-between"><dt class="text-muted">Phone</dt><dd class="font-medium">{{ $lead->contact->phone_e164 ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Email</dt><dd>{{ $lead->contact->email ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Project</dt><dd>{{ $lead->project?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Owner</dt><dd>{{ $lead->owner?->user?->name ?? 'Unassigned' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Stage</dt><dd><span class="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium">{{ $lead->stage?->name ?? '—' }}</span></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Budget</dt><dd>{{ $lead->budget_min_paise ? \App\Support\Money::compact((int) $lead->budget_min_paise).' – '.\App\Support\Money::compact((int) $lead->budget_max_paise) : '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Timeline</dt><dd>{{ $lead->purchase_timeline ?? '—' }}</dd></div>
                    @if($lead->lost_reason)<div class="flex justify-between"><dt class="text-muted">Lost reason</dt><dd class="text-red-600">{{ $lead->lost_reason }}</dd></div>@endif
                </dl>
                @if($lead->score_reasons)
                    <div class="mt-3 border-t border-line pt-2">
                        <p class="text-[12px] font-medium text-muted">Score breakdown</p>
                        <ul class="mt-1 space-y-0.5 text-[12px]">
                            @foreach($lead->score_reasons as $reason)
                                <li class="flex justify-between"><span>{{ $reason['label'] }}</span><span class="font-medium text-green-700">+{{ $reason['points'] }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="mt-3 flex gap-2">
                    @if($lead->contact->phone_e164)
                        <a href="tel:{{ $lead->contact->phone_e164 }}" class="flex min-h-[40px] items-center gap-1.5 rounded-lg bg-pastel-mint px-3 text-[12px] font-semibold text-green-800 cursor-pointer"><x-icon name="phone" :size="14" /> Call</a>
                        <a href="https://wa.me/{{ ltrim($lead->contact->phone_e164, '+') }}" target="_blank" rel="noopener" class="flex min-h-[40px] items-center gap-1.5 rounded-lg bg-pastel-blue px-3 text-[12px] font-semibold text-blue-800 cursor-pointer"><x-icon name="whatsapp" :size="14" /> WhatsApp</a>
                    @endif
                </div>
                <p class="mt-1.5 text-[10px] text-muted">Manual actions — calls are never auto-logged as connected.</p>
            </div>

            {{-- Stage actions --}}
            @if($canWrite)
                <div class="rounded-xl border border-line bg-white p-4">
                    <h2 class="text-[15px] font-semibold">Move stage</h2>
                    @if($lead->status === 'lost')
                        <button type="button" wire:click="$set('showReopen', true)" class="mt-2 min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] font-medium cursor-pointer">Reopen lead…</button>
                    @elseif($lead->stage?->system_key !== 'won')
                        <div class="mt-2 space-y-2">
                            <label class="sr-only" for="ms-target">Target stage</label>
                            <select id="ms-target" wire:model="moveStageId" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                                <option value="">Choose stage…</option>
                                @foreach($stages as $s)
                                    @if($s->system_key !== 'won' && $s->id !== $lead->stage_id)<option value="{{ $s->id }}">{{ $s->name }}</option>@endif
                                @endforeach
                            </select>
                            @if($moveStageId && $stages->firstWhere('id', $moveStageId)?->system_key === 'lost')
                                <label class="mb-1 block text-[13px] font-medium" for="ms-reason">Lost reason (required)</label>
                                <input id="ms-reason" wire:model="lostReason" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                            @endif
                            <button type="button" wire:click="moveStage" @disabled(! $moveStageId) class="min-h-[40px] w-full rounded-lg bg-primary px-3 text-[13px] font-semibold text-white disabled:opacity-50 cursor-pointer">Move</button>
                        </div>
                    @else
                        <p class="mt-2 text-[13px] text-green-700">Won — linked to approved booking.</p>
                    @endif
                </div>

                @if($canAssign)
                    <div class="rounded-xl border border-line bg-white p-4">
                        <h2 class="text-[15px] font-semibold">Reassign owner</h2>
                        <div class="mt-2 space-y-2">
                            <label class="sr-only" for="ra-owner">New owner</label>
                            <select id="ra-owner" wire:model="newOwnerId" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                                <option value="">Choose owner…</option>
                                @foreach($owners as $o)<option value="{{ $o->id }}">{{ $o->user->name }}</option>@endforeach
                            </select>
                            <label class="sr-only" for="ra-reason">Reason</label>
                            <input id="ra-reason" wire:model="reassignReason" placeholder="Reason (required)" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                            @error('reassignReason')<p class="text-[12px] text-red-600">{{ $message }}</p>@enderror
                            <button type="button" wire:click="reassign" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] font-medium cursor-pointer">Reassign</button>
                        </div>
                    </div>
                @endif

                {{-- Follow-up + visit quick forms --}}
                <div class="rounded-xl border border-line bg-white p-4">
                    <h2 class="text-[15px] font-semibold">Schedule follow-up</h2>
                    <form wire:submit="createFollowUp" class="mt-2 space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="sr-only" for="fu-type">Type</label>
                                <select id="fu-type" wire:model="fuType" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                                    @foreach(['call'=>'Call','whatsapp'=>'WhatsApp','email'=>'Email','meeting'=>'Meeting','other'=>'Other'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="sr-only" for="fu-due">Due at</label>
                                <input id="fu-due" type="datetime-local" wire:model="fuDueAt" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px]">
                            </div>
                        </div>
                        @error('fuDueAt')<p class="text-[12px] text-red-600">{{ $message }}</p>@enderror
                        <label class="sr-only" for="fu-note">Note</label>
                        <input id="fu-note" wire:model="fuNote" placeholder="Note (optional)" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        <button type="submit" class="min-h-[40px] w-full rounded-lg bg-primary px-3 text-[13px] font-semibold text-white cursor-pointer">Schedule</button>
                    </form>
                </div>
                <div class="rounded-xl border border-line bg-white p-4">
                    <h2 class="text-[15px] font-semibold">Schedule site visit</h2>
                    <form wire:submit="scheduleVisit" class="mt-2 space-y-2">
                        <label class="sr-only" for="sv-project">Project</label>
                        <select id="sv-project" wire:model="visitProject" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                            <option value="">Choose project…</option>
                            @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                        <label class="sr-only" for="sv-at">Visit date/time</label>
                        <input id="sv-at" type="datetime-local" wire:model="visitAt" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px]">
                        @error('visitAt')<p class="text-[12px] text-red-600">{{ $message }}</p>@enderror
                        <label class="sr-only" for="sv-point">Meeting point</label>
                        <input id="sv-point" wire:model="visitPoint" placeholder="Meeting point (optional)" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        <button type="submit" class="min-h-[40px] w-full rounded-lg bg-primary px-3 text-[13px] font-semibold text-white cursor-pointer">Schedule visit</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Timeline + tasks + visits --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-xl border border-line bg-white p-4">
                <h2 class="text-[15px] font-semibold">Follow-ups</h2>
                <ul class="mt-2 space-y-2 text-[13px]">
                    @forelse($followUps as $fu)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-canvas px-3 py-2">
                            <div>
                                <span class="font-medium capitalize">{{ $fu->type }}</span>
                                <span class="text-muted"> · {{ $fu->due_at->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
                                @if($fu->status === 'pending' && $fu->due_at->isPast())<span class="ml-1 rounded bg-red-100 px-1.5 text-[10px] font-semibold text-red-700">OVERDUE</span>@endif
                                @if($fu->note)<p class="text-[12px] text-muted">{{ $fu->note }}</p>@endif
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $fu->status === 'completed' ? 'bg-pastel-mint text-green-700' : ($fu->status === 'pending' ? 'bg-white text-ink' : 'bg-slate-200 text-slate-600') }}">{{ $fu->status === 'completed' ? $fu->outcome : ucfirst($fu->status) }}</span>
                                @if($fu->status === 'pending' && $canWrite)
                                    <button type="button" wire:click="startCompleteFu('{{ $fu->id }}')" class="min-h-[36px] rounded-lg px-2 text-[12px] font-medium text-primary hover:underline cursor-pointer">Complete</button>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-muted">No follow-ups yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-line bg-white p-4">
                <h2 class="text-[15px] font-semibold">Site visits</h2>
                <ul class="mt-2 space-y-2 text-[13px]">
                    @forelse($visits as $visit)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-canvas px-3 py-2">
                            <div>
                                <span class="font-medium">{{ $visit->scheduled_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') ?? 'TBD' }}</span>
                                @if($visit->meeting_point)<span class="text-muted"> · {{ $visit->meeting_point }}</span>@endif
                                @if($visit->feedback)<p class="text-[12px] text-muted">{{ $visit->feedback }}</p>@endif
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium bg-white">{{ str_replace('_', ' ', ucfirst($visit->status)) }}</span>
                                @if(in_array($visit->status, ['proposed','scheduled']) && $canWrite)
                                    <button type="button" wire:click="startCompleteVisit('{{ $visit->id }}')" class="min-h-[36px] rounded-lg px-2 text-[12px] font-medium text-primary hover:underline cursor-pointer">Complete</button>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-muted">No visits yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-line bg-white p-4">
                <h2 class="text-[15px] font-semibold">Timeline</h2>
                @if($canWrite)
                    <form wire:submit="addNote" class="mt-2 flex gap-2">
                        <label class="sr-only" for="note-text">Add note</label>
                        <input id="note-text" wire:model="noteText" placeholder="Add a note…" class="min-h-[40px] flex-1 rounded-lg border border-line px-3 text-[13px]">
                        <button type="submit" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] font-medium cursor-pointer">Add</button>
                    </form>
                @endif
                <ol class="mt-3 space-y-3">
                    @forelse($activities->reverse() as $activity)
                        <li class="flex gap-3 text-[13px]">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary/60"></span>
                            <div>
                                <p>
                                    <span class="font-medium capitalize">{{ str_replace('_', ' ', $activity->type) }}</span>
                                    @if($activity->type === 'stage_change')<span class="text-muted"> — {{ $activity->data['from'] ?? '—' }} → {{ $activity->data['to'] ?? '—' }}@if(!empty($activity->data['lost_reason'])) ({{ $activity->data['lost_reason'] }})@endif</span>@endif
                                    @if($activity->type === 'note')<span class="text-muted"> — {{ $activity->data['text'] ?? '' }}</span>@endif
                                    @if($activity->type === 'assignment')<span class="text-muted"> — reason: {{ $activity->data['reason'] ?? '—' }}</span>@endif
                                </p>
                                <p class="text-[11px] text-muted">{{ $activity->created_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-muted">No activity yet.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>

    {{-- Complete follow-up modal --}}
    @if($fuShowComplete)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Complete follow-up">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('fuShowComplete', false)"></div>
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Complete follow-up</h2>
                <div class="mt-3 space-y-2">
                    <label class="mb-1 block text-[13px] font-medium" for="cf-outcome">Outcome</label>
                    <select id="cf-outcome" wire:model="fuOutcome" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                        @foreach(['contacted'=>'Contacted','not_reached'=>'Not reached','interested'=>'Interested','not_interested'=>'Not interested','callback'=>'Callback requested','other'=>'Other'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <label class="mb-1 block text-[13px] font-medium" for="cf-remarks">Remarks</label>
                    <textarea id="cf-remarks" wire:model="fuRemarks" rows="2" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('fuShowComplete', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="button" wire:click="completeFollowUp" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Complete</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Complete visit modal --}}
    @if($visitShowComplete)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Complete visit">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('visitShowComplete', false)"></div>
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Complete site visit</h2>
                <div class="mt-3 space-y-2">
                    <label class="mb-1 block text-[13px] font-medium" for="cv-outcome">Outcome</label>
                    <select id="cv-outcome" wire:model="visitOutcome" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                        @foreach(['interested'=>'Interested','not_interested'=>'Not interested','undecided'=>'Undecided','reschedule_requested'=>'Reschedule requested'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <label class="mb-1 block text-[13px] font-medium" for="cv-feedback">Feedback (required)</label>
                    <textarea id="cv-feedback" wire:model="visitFeedback" rows="3" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('visitShowComplete', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="button" wire:click="completeVisitNow" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Complete visit</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Reopen modal --}}
    @if($showReopen)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Reopen lead">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showReopen', false)"></div>
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Reopen lost lead</h2>
                <label class="mt-3 mb-1 block text-[13px] font-medium" for="ro-reason">Reason (required)</label>
                <input id="ro-reason" wire:model="reopenReason" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showReopen', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="button" wire:click="reopen" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Reopen</button>
                </div>
            </div>
        </div>
    @endif
</div>
