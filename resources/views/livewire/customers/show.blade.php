<div>
    <x-page-header :title="$customer->contact->name" :subtitle="'Customer since '.$customer->created_at->format('d M Y')">
        <a href="{{ route('customers.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] cursor-pointer flex items-center">All customers</a>
    </x-page-header>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="space-y-4">
            <div class="rounded-xl border border-line bg-white p-4">
                <h2 class="text-[15px] font-semibold">Contact</h2>
                <dl class="mt-2 space-y-2 text-[13px]">
                    <div class="flex justify-between"><dt class="text-muted">Phone</dt><dd>{{ $customer->contact->phone_e164 ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Email</dt><dd>{{ $customer->contact->email ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Executive</dt><dd>{{ $customer->owner?->user?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Address</dt><dd class="max-w-[55%] text-right">{{ $customer->address ?? '—' }}</dd></div>
                </dl>
            </div>

            <div class="rounded-xl border border-line bg-white p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-[15px] font-semibold">KYC status</h2>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $customer->kyc_status === 'verified' ? 'bg-pastel-mint text-green-700' : 'bg-canvas text-muted' }}">{{ ucfirst($customer->kyc_status) }}</span>
                </div>
                <dl class="mt-2 space-y-1.5 text-[13px]">
                    <div class="flex justify-between"><dt class="text-muted">PAN</dt><dd>{{ isset($customer->kyc_meta['pan_last4']) ? '••••••'.$customer->kyc_meta['pan_last4'] : 'Not provided' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Aadhaar</dt><dd>{{ isset($customer->kyc_meta['aadhaar_last4']) ? '•••• •••• '.$customer->kyc_meta['aadhaar_last4'] : 'Not provided' }}</dd></div>
                </dl>
                <p class="mt-1 text-[11px] text-muted">Only last-4 references stored — never full document numbers.</p>
                @if($canWrite)
                    <form wire:submit="saveKyc" class="mt-3 space-y-2 border-t border-line pt-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-[12px] font-medium" for="kyc-pan">PAN last 4</label>
                                <input id="kyc-pan" wire:model="panLast4" maxlength="4" class="min-h-[38px] w-full rounded-lg border border-line px-2.5 text-[13px] uppercase">
                                @error('panLast4')<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-[12px] font-medium" for="kyc-aadhaar">Aadhaar last 4</label>
                                <input id="kyc-aadhaar" wire:model="aadhaarLast4" maxlength="4" inputmode="numeric" class="min-h-[38px] w-full rounded-lg border border-line px-2.5 text-[13px]">
                                @error('aadhaarLast4')<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <label class="mb-1 block text-[12px] font-medium" for="kyc-addr">Address</label>
                        <input id="kyc-addr" wire:model="address" placeholder="{{ $customer->address ?? 'Postal address' }}" class="min-h-[38px] w-full rounded-lg border border-line px-2.5 text-[13px]">
                        <button type="submit" class="min-h-[38px] rounded-lg bg-primary px-3 text-[12px] font-semibold text-white cursor-pointer">Save KYC</button>
                    </form>
                @endif
            </div>

            @if($customer->coApplicants->isNotEmpty())
                <div class="rounded-xl border border-line bg-white p-4">
                    <h2 class="text-[15px] font-semibold">Co-applicants</h2>
                    <ul class="mt-2 space-y-1.5 text-[13px]">
                        @foreach($customer->coApplicants as $co)
                            <li class="rounded-lg bg-canvas px-3 py-1.5">{{ $co->name }}@if($co->relation) <span class="text-muted">· {{ $co->relation }}</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="lg:col-span-2">
            <div class="rounded-xl border border-line bg-white p-4">
                <h2 class="text-[15px] font-semibold">Bookings</h2>
                <div class="mt-2 space-y-2">
                    @forelse($customer->bookings as $booking)
                        <a href="{{ route('bookings.show', $booking->id) }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line px-4 py-3 hover:border-primary/50 cursor-pointer">
                            <div>
                                <p class="text-[13px] font-medium text-primary">{{ $booking->booking_number ?? 'Draft' }} — Unit {{ $booking->unit->unit_number }}</p>
                                <p class="text-[12px] text-muted">{{ $booking->project->name }} · {{ str_replace('_', ' ', ucfirst($booking->status)) }}</p>
                            </div>
                            <p class="text-[13px] font-semibold">{{ \App\Support\Money::format((int) $booking->agreed_amount_paise) }}</p>
                        </a>
                    @empty
                        <p class="py-6 text-center text-[13px] text-muted">No bookings yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
