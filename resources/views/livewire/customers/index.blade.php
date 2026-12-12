<div>
    <x-page-header title="Customers" subtitle="Booking customers and KYC status." />
    <div class="mt-4">
        <label class="sr-only" for="c-search">Search customers</label>
        <input id="c-search" wire:model.live.debounce.300ms="search" placeholder="Search name or phone…" class="min-h-[40px] w-64 rounded-lg border border-line px-3 text-[13px]">
    </div>
    <div class="scroll-x mt-3 rounded-xl border border-line bg-white" tabindex="0">
        <table class="w-full min-w-[640px] text-[13px]">
            <thead><tr class="border-b border-line text-left text-muted">
                <th class="px-4 py-2.5 font-medium">Customer</th><th class="py-2.5 pr-4 font-medium">Contact</th><th class="py-2.5 pr-4 font-medium">KYC</th><th class="py-2.5 pr-4 font-medium">Bookings</th><th class="py-2.5 pr-4 font-medium">Since</th>
            </tr></thead>
            <tbody>
            @forelse($customers as $customer)
                <tr class="border-b border-line/60 hover:bg-canvas/50 cursor-pointer" onclick="window.location='{{ route('customers.show', $customer->id) }}'">
                    <td class="px-4 py-2.5 font-medium text-primary">{{ $customer->contact->name }}</td>
                    <td class="py-2.5 pr-4 text-muted">{{ $customer->contact->phone_e164 ?? $customer->contact->email }}</td>
                    <td class="py-2.5 pr-4"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $customer->kyc_status === 'verified' ? 'bg-pastel-mint text-green-700' : 'bg-canvas text-muted' }}">{{ ucfirst($customer->kyc_status) }}</span></td>
                    <td class="py-2.5 pr-4">{{ $customer->bookings_count }}</td>
                    <td class="py-2.5 pr-4 text-muted">{{ $customer->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-muted">No customers yet — they appear when bookings are created.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $customers->links() }}</div>
</div>
