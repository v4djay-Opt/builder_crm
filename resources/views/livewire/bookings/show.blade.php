<div>
    <x-page-header :title="$booking->booking_number ?? 'Draft booking'" :subtitle="$booking->project->name.' · Unit '.$booking->unit->unit_number">
        <a href="{{ route('bookings.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] cursor-pointer flex items-center">All bookings</a>
        @if(in_array($booking->status, ['booked', 'completed', 'cancellation_requested', 'cancelled']))
            <a href="{{ route('bookings.payments', $booking->id) }}" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white cursor-pointer flex items-center">Payments</a>
        @endif
    </x-page-header>

    @if($errorMessage)
        <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }}</div>
    @endif
    @if($flashMessage)
        <div class="mt-3 rounded-lg bg-pastel-mint px-3 py-2 text-[13px] text-green-800" role="status">{{ $flashMessage }} <button type="button" wire:click="$set('flashMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>
    @endif

    @php
        $statusColors = ['draft'=>'bg-slate-100 text-slate-700','pending_approval'=>'bg-amber-100 text-amber-800','booked'=>'bg-blue-100 text-blue-800','completed'=>'bg-green-100 text-green-800','rejected'=>'bg-red-100 text-red-700','cancellation_requested'=>'bg-orange-100 text-orange-800','cancelled'=>'bg-slate-200 text-slate-600'];
    @endphp

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            {{-- Summary --}}
            <div class="rounded-xl border border-line bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-[15px] font-semibold">Booking summary</h2>
                    <span class="rounded-full px-3 py-1 text-[12px] font-semibold {{ $statusColors[$booking->status] ?? 'bg-canvas' }}">{{ str_replace('_', ' ', ucfirst($booking->status)) }}</span>
                </div>
                <dl class="mt-3 grid gap-x-6 gap-y-2 text-[13px] sm:grid-cols-2">
                    <div class="flex justify-between"><dt class="text-muted">Customer</dt><dd class="font-medium">{{ $booking->customer->contact->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Phone</dt><dd>{{ $booking->customer->contact->phone_e164 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Unit</dt><dd>{{ $booking->unit->unit_number }} · {{ $booking->unit->tower->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Type</dt><dd>{{ $booking->unit->configuration?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Base price</dt><dd>{{ \App\Support\Money::format((int) $booking->base_price_paise) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Discount</dt><dd class="{{ $booking->discount_paise ? 'text-red-600' : '' }}">{{ $booking->discount_paise ? '− '.\App\Support\Money::format((int) $booking->discount_paise) : '—' }}</dd></div>
                    <div class="flex justify-between sm:col-span-2 border-t border-line pt-2"><dt class="font-semibold">Agreed collectible</dt><dd class="font-semibold">{{ \App\Support\Money::format((int) $booking->agreed_amount_paise) }}</dd></div>
                </dl>
                <p class="mt-1 text-[11px] text-muted">{{ \App\Support\Money::words((int) $booking->agreed_amount_paise) }}</p>
                @if($booking->discount_reason)<p class="mt-1 text-[12px] text-muted">Discount reason: {{ $booking->discount_reason }}</p>@endif

                {{-- Workflow actions --}}
                <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                    @if($booking->status === 'draft' && $canCreate)
                        <button type="button" wire:click="submitDraft" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Submit for approval</button>
                    @endif
                    @if($booking->status === 'pending_approval' && $canApprove)
                        <button type="button" wire:click="approve" wire:confirm="Approve this booking? The unit will be blocked for this customer." class="min-h-[40px] rounded-lg bg-green-600 px-4 text-[13px] font-semibold text-white cursor-pointer">Approve booking</button>
                        <button type="button" wire:click="$set('showReject', true)" class="min-h-[40px] rounded-lg border border-red-200 px-4 text-[13px] font-medium text-red-600 cursor-pointer">Reject</button>
                    @endif
                    @if($booking->status === 'booked' && $canCreate)
                        <button type="button" wire:click="$set('showCancelRequest', true)" class="min-h-[40px] rounded-lg border border-red-200 px-4 text-[13px] font-medium text-red-600 cursor-pointer">Request cancellation</button>
                    @endif
                    @if($booking->status === 'cancellation_requested' && $canApprove)
                        <button type="button" wire:click="approveCancellation" wire:confirm="Approve cancellation? The unit will be released back to inventory." class="min-h-[40px] rounded-lg bg-red-600 px-4 text-[13px] font-semibold text-white cursor-pointer">Approve cancellation & release unit</button>
                    @endif
                </div>
                @if($booking->status === 'pending_approval')
                    <p class="mt-2 text-[11px] text-muted">Self-approval is not permitted — the approver must differ from the creator.</p>
                @endif
            </div>

            {{-- Payment schedule --}}
            <div class="rounded-xl border border-line bg-white p-5">
                <h2 class="text-[15px] font-semibold">Payment schedule</h2>
                @if($booking->instalments->isNotEmpty())
                    <div class="scroll-x mt-2" tabindex="0">
                        <table class="w-full min-w-[480px] text-[13px]">
                            <thead><tr class="border-b border-line text-left text-muted">
                                <th class="py-2 pr-4 font-medium">Milestone</th><th class="py-2 pr-4 font-medium">Due</th><th class="py-2 pr-4 font-medium text-right">Amount</th>
                            </tr></thead>
                            <tbody>
                            @foreach($booking->instalments as $inst)
                                <tr class="border-b border-line/60">
                                    <td class="py-2 pr-4 font-medium">{{ $inst->label }}</td>
                                    <td class="py-2 pr-4">{{ $inst->due_date?->format('d M Y') ?? 'On milestone: '.($inst->milestone_key ?? '—') }}</td>
                                    <td class="py-2 pr-4 text-right font-medium">{{ \App\Support\Money::format((int) $inst->amount_paise) }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold"><td class="py-2">Total</td><td></td><td class="py-2 text-right">{{ \App\Support\Money::format((int) $booking->instalments->sum('amount_paise')) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="mt-2 text-[13px] text-muted">No payment plan attached — collections tracked manually.</p>
                @endif
            </div>
        </div>

        {{-- Approval history --}}
        <div class="rounded-xl border border-line bg-white p-5">
            <h2 class="text-[15px] font-semibold">Workflow history</h2>
            <ol class="mt-3 space-y-3">
                @foreach($booking->approvals as $entry)
                    <li class="flex gap-3 text-[13px]">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary/60"></span>
                        <div>
                            <p class="font-medium capitalize">{{ str_replace('_', ' ', $entry->action) }}</p>
                            @if($entry->note)<p class="text-[12px] text-muted">{{ $entry->note }}</p>@endif
                            <p class="text-[11px] text-muted">{{ $entry->created_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="mt-4 rounded-lg bg-canvas p-3 text-[12px] text-muted">
                <p>Price snapshot frozen at draft time (v immutable). Approved {{ $booking->approved_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') ?? '—' }}.</p>
            </div>
        </div>
    </div>

    {{-- Reject modal --}}
    @if($showReject)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="alertdialog" aria-modal="true" aria-label="Reject booking">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showReject', false)"></div>
            <form wire:submit="reject" class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Reject booking</h2>
                <label class="mt-3 mb-1 block text-[13px] font-medium" for="rj-reason">Reason (required)</label>
                <textarea id="rj-reason" wire:model="rejectReason" rows="2" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                @error('rejectReason')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showReject', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="submit" class="min-h-[40px] rounded-lg bg-red-600 px-4 text-[13px] font-semibold text-white cursor-pointer">Reject</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Cancellation request modal --}}
    @if($showCancelRequest)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="alertdialog" aria-modal="true" aria-label="Request cancellation">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showCancelRequest', false)"></div>
            <form wire:submit="requestCancellation" class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Request cancellation</h2>
                <p class="mt-1 text-[12px] text-muted">The unit stays blocked until an approver confirms. Refund adjustments are handled in payments.</p>
                <label class="mt-3 mb-1 block text-[13px] font-medium" for="cr-reason">Reason (required)</label>
                <textarea id="cr-reason" wire:model="cancelReason" rows="2" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                @error('cancelReason')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showCancelRequest', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Back</button>
                    <button type="submit" class="min-h-[40px] rounded-lg bg-red-600 px-4 text-[13px] font-semibold text-white cursor-pointer">Request cancellation</button>
                </div>
            </form>
        </div>
    @endif
</div>
