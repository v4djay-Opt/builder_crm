<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-900">Post-Sales & Possession</h1>
            <p class="mt-1 text-sm text-gray-500">Service requests, construction milestones, agreements and possession.</p>
        </div>
        <button wire:click="$set('showCreateRequest', true)" class="btn-primary">+ New Service Request</button>
    </div>

    @if($flashMessage)<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flashMessage }}</div>@endif
    @if($errorMessage)<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errorMessage }}</div>@endif

    <div class="flex gap-1 rounded-xl bg-gray-100 p-1 w-fit">
        @foreach(['requests' => 'Service Requests', 'milestones' => 'Milestones', 'agreements' => 'Agreements', 'possession' => 'Possession'] as $key => $label)
            <button wire:click="$set('tab', '{{ $key }}')" class="rounded-lg px-4 py-2 text-sm font-medium {{ $tab === $key ? 'bg-white text-navy-800 shadow-sm' : 'text-gray-500' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($tab === 'requests')
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-500">
                    <tr><th class="px-4 py-2">Subject</th><th class="px-4 py-2">Customer</th><th class="px-4 py-2">Type</th><th class="px-4 py-2">Priority</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($requests as $request)
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800">{{ $request->subject }}</td>
                            <td class="px-4 py-2">{{ $request->customer?->contact?->full_name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ ucfirst($request->type) }}</td>
                            <td class="px-4 py-2"><span class="text-xs {{ $request->priority === 'high' ? 'text-red-600 font-medium' : 'text-gray-500' }}">{{ ucfirst($request->priority) }}</span></td>
                            <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $request->status === 'closed' ? 'bg-gray-100 text-gray-500' : ($request->status === 'resolved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700') }}">{{ str_replace('_', ' ', $request->status) }}</span></td>
                            <td class="px-4 py-2 text-right space-x-2">
                                @if($request->status === 'open')<button wire:click="transitionRequest('{{ $request->id }}', 'in_progress')" class="text-xs font-medium text-navy-700">Start</button>@endif
                                @if($request->status === 'in_progress')<button wire:click="transitionRequest('{{ $request->id }}', 'resolved')" class="text-xs font-medium text-emerald-700">Resolve</button>@endif
                                @if(in_array($request->status, ['resolved', 'reopened']))<button wire:click="transitionRequest('{{ $request->id }}', 'closed')" class="text-xs font-medium text-gray-500">Close</button>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No service requests.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($tab === 'milestones')
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-500">
                    <tr><th class="px-4 py-2">Milestone</th><th class="px-4 py-2">Project</th><th class="px-4 py-2">Planned</th><th class="px-4 py-2">Progress</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($milestones as $milestone)
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800">{{ $milestone->label }}</td>
                            <td class="px-4 py-2">{{ $milestone->project->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-gray-500">{{ $milestone->planned_date?->format('d M Y') }}</td>
                            <td class="px-4 py-2">
                                <div class="h-2 w-24 rounded-full bg-gray-100"><div class="h-2 rounded-full bg-navy-600" style="width: {{ $milestone->progress_percent }}%"></div></div>
                            </td>
                            <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $milestone->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($milestone->status === 'delayed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">{{ str_replace('_', ' ', $milestone->status) }}</span></td>
                            <td class="px-4 py-2 text-right space-x-2">
                                @if(! in_array($milestone->status, ['approved']))
                                    <button wire:click="updateMilestone('{{ $milestone->id }}', {{ min(100, $milestone->progress_percent + 25) }}, 'in_progress')" class="text-xs font-medium text-navy-700">+25%</button>
                                    <button wire:click="approveMilestone('{{ $milestone->id }}')" class="text-xs font-medium text-emerald-700">Approve</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No milestones — add via demo seeder or engineer updates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($tab === 'agreements')
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-500">
                    <tr><th class="px-4 py-2">Customer</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Signed at</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($agreements as $agreement)
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800">{{ $agreement->booking->customer->contact->full_name ?? '—' }}</td>
                            <td class="px-4 py-2"><span class="rounded-full bg-navy-50 px-2 py-0.5 text-xs text-navy-700">{{ str_replace('_', ' ', $agreement->status) }}</span></td>
                            <td class="px-4 py-2 text-gray-500">{{ $agreement->signed_at ? \Illuminate\Support\Carbon::parse($agreement->signed_at)->format('d M Y') : '—' }}</td>
                            <td class="px-4 py-2 text-right">
                                @if($agreement->status !== 'verified')<button wire:click="advanceAgreement('{{ $agreement->id }}')" class="text-xs font-medium text-navy-700">Advance →</button>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">No agreements tracked.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="space-y-4">
            @forelse($checklists as $checklist)
                <div class="card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="font-semibold text-gray-800">{{ $checklist->booking->customer->contact->full_name ?? '—' }}</span>
                            <span class="text-xs text-gray-400"> · Unit {{ $checklist->booking->unit->unit_number ?? '—' }}</span>
                            <span class="ml-2 rounded-full px-2 py-0.5 text-xs {{ $checklist->status === 'handed_over' ? 'bg-emerald-100 text-emerald-700' : ($checklist->status === 'ready' ? 'bg-navy-100 text-navy-700' : 'bg-gray-100 text-gray-500') }}">{{ str_replace('_', ' ', $checklist->status) }}</span>
                        </div>
                        @if($checklist->status !== 'handed_over')
                            <button wire:click="confirmHandover('{{ $checklist->id }}')" class="btn-primary text-xs">Handover</button>
                        @else
                            <span class="text-xs text-gray-400">{{ \Illuminate\Support\Carbon::parse($checklist->handover_date)->format('d M Y') }}{{ $checklist->exception_reason ? ' (exception)' : '' }}</span>
                        @endif
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full px-2 py-1 {{ $checklist->final_dues_cleared ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $checklist->final_dues_cleared ? '✓' : '✗' }} Final dues</span>
                        <span class="rounded-full px-2 py-1 {{ $checklist->kyc_complete ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $checklist->kyc_complete ? '✓' : '✗' }} KYC</span>
                        <span class="rounded-full px-2 py-1 {{ $checklist->agreement_signed ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $checklist->agreement_signed ? '✓' : '✗' }} Agreement signed</span>
                        <button wire:click="toggleChecklistItem('{{ $checklist->id }}', 'inspection_done')" class="rounded-full px-2 py-1 {{ $checklist->inspection_done ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $checklist->inspection_done ? '✓' : '✗' }} Inspection</button>
                        <button wire:click="toggleChecklistItem('{{ $checklist->id }}', 'documents_complete')" class="rounded-full px-2 py-1 {{ $checklist->documents_complete ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $checklist->documents_complete ? '✓' : '✗' }} Documents</button>
                    </div>
                </div>
            @empty
                <div class="card text-center text-sm text-gray-400">No possession checklists yet — they are created per booking via demo seeding.</div>
            @endforelse
        </div>
    @endif

    {{-- new request modal --}}
    @if($showCreateRequest)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-navy-950/50 p-4" wire:click.self="$set('showCreateRequest', false)">
            <div class="w-full max-w-md card">
                <h2 class="font-semibold text-gray-800">New service request</h2>
                <div class="mt-4 space-y-3">
                    <select wire:model="requestBookingId" class="input">
                        <option value="">Select booking…</option>
                        @foreach($bookings as $booking)
                            <option value="{{ $booking->id }}">{{ $booking->customer->contact->full_name ?? 'Customer' }} — {{ $booking->unit->unit_number ?? '' }}</option>
                        @endforeach
                    </select>
                    <select wire:model="requestType" class="input">
                        <option value="complaint">Complaint</option>
                        <option value="transfer">Transfer request</option>
                        <option value="modification">Unit modification</option>
                        <option value="document">Document request</option>
                        <option value="other">Other</option>
                    </select>
                    <select wire:model="requestPriority" class="input">
                        <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option>
                    </select>
                    <input wire:model="requestSubject" placeholder="Subject *" class="input">
                    @error('requestSubject')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button wire:click="$set('showCreateRequest', false)" class="btn-ghost">Cancel</button>
                    <button wire:click="createRequest" class="btn-primary">Create</button>
                </div>
            </div>
        </div>
    @endif

    {{-- handover modal --}}
    @if($handoverChecklistId)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-navy-950/50 p-4">
            <div class="w-full max-w-md card">
                <h2 class="font-semibold text-gray-800">Confirm possession handover</h2>
                <p class="mt-1 text-xs text-gray-500">If the checklist is incomplete an exception reason is mandatory and will be audited.</p>
                <div class="mt-4 space-y-3">
                    <textarea wire:model="handoverNote" placeholder="Handover note" class="input" rows="2"></textarea>
                    <textarea wire:model="handoverException" placeholder="Exception reason (required if checklist incomplete)" class="input" rows="2"></textarea>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button wire:click="$set('handoverChecklistId', null)" class="btn-ghost">Cancel</button>
                    <button wire:click="handover" class="btn-primary">Confirm handover</button>
                </div>
            </div>
        </div>
    @endif
</div>
