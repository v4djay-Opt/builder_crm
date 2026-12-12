<div>
    <x-page-header :title="'Payments — '.($booking->booking_number ?? 'Draft')" :subtitle="$booking->customer->contact->name.' · Unit '.$booking->unit->unit_number.' · '.$booking->project->name">
        <a href="{{ route('bookings.show', $booking->id) }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] cursor-pointer flex items-center">Booking</a>
        @if($canPost && in_array($booking->status, ['booked', 'completed']))
            <button type="button" wire:click="$set('showDemand', true)" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium cursor-pointer">Issue demand</button>
            <button type="button" wire:click="openPost" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white cursor-pointer">+ Post payment</button>
        @endif
    </x-page-header>

    @if($errorMessage)<div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-700" role="alert">{{ $errorMessage }} <button type="button" wire:click="$set('errorMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>@endif
    @if($flashMessage)<div class="mt-3 rounded-lg bg-pastel-mint px-3 py-2 text-[13px] text-green-800" role="status">{{ $flashMessage }} <button type="button" wire:click="$set('flashMessage', null)" class="ml-2 underline cursor-pointer">Dismiss</button></div>@endif

    {{-- Financial position --}}
    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-kpi-card label="Agreed Value" :value="\App\Support\Money::compact($position['agreed_paise'])" icon="rupee" tint="blue" />
        <x-kpi-card label="Net Received" :value="\App\Support\Money::compact($position['net_received_paise'])" icon="check" tint="green" />
        <x-kpi-card label="Due Outstanding" :value="\App\Support\Money::compact($position['due_outstanding_paise'])" icon="alert" tint="amber" />
        <x-kpi-card label="Contract Balance" :value="\App\Support\Money::compact($position['contract_balance_paise'])" icon="payments" tint="violet" :note="$position['unallocated_credit_paise'] ? 'Credit: '.\App\Support\Money::compact($position['unallocated_credit_paise']) : null" />
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        {{-- Schedule with per-instalment allocation state --}}
        <div class="rounded-xl border border-line bg-white p-5">
            <h2 class="text-[15px] font-semibold">Instalment schedule</h2>
            <div class="scroll-x mt-2" tabindex="0">
                <table class="w-full min-w-[460px] text-[13px]">
                    <thead><tr class="border-b border-line text-left text-muted">
                        <th class="py-2 pr-3 font-medium">Milestone</th><th class="py-2 pr-3 font-medium">Due</th><th class="py-2 pr-3 font-medium text-right">Amount</th><th class="py-2 pr-3 font-medium text-right">Received</th><th class="py-2 font-medium text-right">Outstanding</th>
                    </tr></thead>
                    <tbody>
                    @foreach($position['instalments'] as $row)
                        <tr class="border-b border-line/60">
                            <td class="py-2 pr-3 font-medium">
                                {{ $row['label'] }}
                                @if($row['is_overdue'])<span class="ml-1 rounded bg-red-100 px-1.5 text-[10px] font-semibold text-red-700">OVERDUE</span>@endif
                            </td>
                            <td class="py-2 pr-3">{{ $row['due_date'] ? \Carbon\Carbon::parse($row['due_date'])->format('d M Y') : 'Milestone' }}</td>
                            <td class="py-2 pr-3 text-right">{{ \App\Support\Money::format($row['amount_paise']) }}</td>
                            <td class="py-2 pr-3 text-right text-green-700">{{ \App\Support\Money::format($row['allocated_paise']) }}</td>
                            <td class="py-2 text-right font-medium {{ $row['outstanding_paise'] > 0 ? 'text-amber-700' : 'text-green-700' }}">{{ \App\Support\Money::format($row['outstanding_paise']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Ledger --}}
        <div class="rounded-xl border border-line bg-white p-5">
            <h2 class="text-[15px] font-semibold">Ledger</h2>
            <ul class="mt-2 space-y-2 text-[13px]">
                @forelse($payments as $payment)
                    <li class="rounded-lg border border-line px-3 py-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold {{ $payment->amount_paise < 0 ? 'text-red-600' : 'text-green-700' }}">{{ \App\Support\Money::format((int) $payment->amount_paise) }}</span>
                                <span class="text-muted"> · {{ str_replace('_', ' ', ucfirst($payment->method)) }} · {{ $payment->payment_date->format('d M Y') }}</span>
                                @if($payment->kind !== 'payment')<span class="ml-1 rounded bg-red-100 px-1.5 text-[10px] font-semibold uppercase text-red-700">{{ $payment->kind }}</span>@endif
                                @if($payment->status === 'reversed')<span class="ml-1 rounded bg-slate-200 px-1.5 text-[10px] font-semibold text-slate-600">REVERSED</span>@endif
                                @if($payment->reversal_status === 'pending')<span class="ml-1 rounded bg-amber-100 px-1.5 text-[10px] font-semibold text-amber-700">REVERSAL PENDING</span>@endif
                            </div>
                            <div class="flex items-center gap-2">
                                @if($payment->receipt)
                                    <a href="{{ route('receipts.pdf', $payment->receipt->id) }}" class="text-[12px] font-medium text-primary hover:underline" title="Download receipt PDF">{{ $payment->receipt->receipt_number }} ⭳</a>
                                @endif
                                @if($payment->kind === 'payment' && $payment->status === 'posted' && ! $payment->reversal_status && $canReverse)
                                    <button type="button" wire:click="startReverse('{{ $payment->id }}')" class="min-h-[32px] rounded-lg px-2 text-[12px] font-medium text-red-600 hover:underline cursor-pointer">Reverse</button>
                                @endif
                                @if($payment->reversal_status === 'pending' && $canApprove)
                                    <button type="button" wire:click="approveReversal('{{ $payment->id }}')" wire:confirm="Approve reversal? A negative compensating entry will be posted." class="min-h-[32px] rounded-lg px-2 text-[12px] font-semibold text-amber-700 hover:underline cursor-pointer">Approve reversal</button>
                                @endif
                            </div>
                        </div>
                        @if($payment->reference)<p class="text-[12px] text-muted">Ref: {{ $payment->reference }}</p>@endif
                        @if($payment->remarks)<p class="text-[12px] text-muted">{{ $payment->remarks }}</p>@endif
                    </li>
                @empty
                    <li class="py-6 text-center text-muted">No payments posted yet.</li>
                @endforelse
            </ul>

            @if($demands->isNotEmpty())
                <h3 class="mt-4 text-[13px] font-semibold">Demands</h3>
                <ul class="mt-1 space-y-1 text-[12px]">
                    @foreach($demands as $demand)
                        <li class="flex justify-between rounded-lg bg-canvas px-3 py-1.5">
                            <span>{{ $demand->demand_number }} · due {{ $demand->due_date->format('d M Y') }}</span>
                            <span class="font-medium">{{ \App\Support\Money::format((int) $demand->amount_paise) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Post payment modal --}}
    @if($showPost)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Post payment" @keydown.escape.window="$wire.set('showPost', false)">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showPost', false)"></div>
            <form wire:submit="postPayment" class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Post payment</h2>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="pp-amount">Amount (₹)</label>
                        <input id="pp-amount" wire:model.live.debounce.400ms="amount" inputmode="decimal" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('amount') border-red-400 @enderror">
                        @error('amount')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="pp-method">Method</label>
                        <select id="pp-method" wire:model="method" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                            <option value="bank_transfer">Bank transfer</option><option value="cheque">Cheque</option><option value="cash">Cash</option><option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="pp-date">Payment date</label>
                        <input id="pp-date" type="date" wire:model="paymentDate" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="pp-ref">Reference (UTR/cheque no.)</label>
                        <input id="pp-ref" wire:model="reference" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                    <div class="col-span-2">
                        <label class="mb-1 block text-[13px] font-medium" for="pp-remarks">Remarks</label>
                        <input id="pp-remarks" wire:model="remarks" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                </div>

                <div class="mt-3">
                    <div class="flex items-center gap-3 text-[13px]">
                        <span class="font-medium">Allocation</span>
                        <label class="flex items-center gap-1 cursor-pointer"><input type="radio" wire:model.live="allocMode" value="auto" class="accent-primary"> Auto (oldest first)</label>
                        <label class="flex items-center gap-1 cursor-pointer"><input type="radio" wire:model.live="allocMode" value="manual" class="accent-primary"> Manual</label>
                    </div>
                    @if($allocMode === 'auto' && $preview)
                        <ul class="mt-2 space-y-1 rounded-lg bg-canvas p-3 text-[12px]">
                            @foreach($preview as $row)
                                <li class="flex justify-between">
                                    <span>{{ $row['instalment_id'] ? ($booking->instalments->firstWhere('id', $row['instalment_id'])?->label ?? 'Instalment') : 'Unallocated credit' }}</span>
                                    <span class="font-medium">{{ \App\Support\Money::format($row['amount_paise']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @elseif($allocMode === 'manual')
                        <div class="mt-2 space-y-2 rounded-lg bg-canvas p-3">
                            @foreach($position['instalments'] as $row)
                                @if($row['outstanding_paise'] > 0)
                                    <div class="flex items-center justify-between gap-2 text-[12px]">
                                        <label class="flex-1" for="alloc-{{ $row['id'] }}">{{ $row['label'] }} <span class="text-muted">(due {{ \App\Support\Money::compact($row['outstanding_paise']) }})</span></label>
                                        <input id="alloc-{{ $row['id'] }}" wire:model="allocations.{{ $row['id'] }}" inputmode="decimal" placeholder="0" class="min-h-[36px] w-28 rounded-lg border border-line px-2 text-right text-[12px]">
                                    </div>
                                @endif
                            @endforeach
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <label class="flex-1" for="alloc-credit">Unallocated credit</label>
                                <input id="alloc-credit" wire:model="allocations.credit" inputmode="decimal" placeholder="0" class="min-h-[36px] w-28 rounded-lg border border-line px-2 text-right text-[12px]">
                            </div>
                            <p class="text-[11px] text-muted">Allocations must add up exactly to the payment amount.</p>
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showPost', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Post & issue receipt</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Reversal modal --}}
    @if($showReverse)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="alertdialog" aria-modal="true" aria-label="Request reversal">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showReverse', false)"></div>
            <form wire:submit="requestReversal" class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Request reversal</h2>
                <p class="mt-1 text-[12px] text-muted">A compensating negative entry is posted after approval. The original payment and receipt are never deleted.</p>
                <label class="mt-3 mb-1 block text-[13px] font-medium" for="rv-reason">Reason (required)</label>
                <textarea id="rv-reason" wire:model="reverseReason" rows="2" class="w-full rounded-lg border border-line px-3 py-2 text-[13px]"></textarea>
                @error('reverseReason')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showReverse', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="submit" class="min-h-[40px] rounded-lg bg-red-600 px-4 text-[13px] font-semibold text-white cursor-pointer">Request reversal</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Demand modal --}}
    @if($showDemand)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="Issue demand">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showDemand', false)"></div>
            <form wire:submit="issueDemand" class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">Issue demand</h2>
                <div class="mt-3 space-y-2">
                    <label class="mb-1 block text-[13px] font-medium" for="dm-inst">Instalment (optional)</label>
                    <select id="dm-inst" wire:model="demandInstalmentId" class="min-h-[40px] w-full rounded-lg border border-line px-2 text-[13px] cursor-pointer">
                        <option value="">General demand</option>
                        @foreach($position['instalments'] as $row)
                            @if($row['outstanding_paise'] > 0)<option value="{{ $row['id'] }}">{{ $row['label'] }}</option>@endif
                        @endforeach
                    </select>
                    <label class="mb-1 block text-[13px] font-medium" for="dm-amount">Amount (₹)</label>
                    <input id="dm-amount" wire:model="demandAmount" inputmode="decimal" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    @error('demandAmount')<p class="text-[12px] text-red-600">{{ $message }}</p>@enderror
                    <label class="mb-1 block text-[13px] font-medium" for="dm-due">Due date</label>
                    <input id="dm-due" type="date" wire:model="demandDueDate" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    @error('demandDueDate')<p class="text-[12px] text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showDemand', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                    <button type="submit" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Issue</button>
                </div>
            </form>
        </div>
    @endif
</div>
