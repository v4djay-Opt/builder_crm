<div>
    <x-page-header title="Bookings" subtitle="All bookings across lifecycle states.">
        @if($canCreate)
            <a href="{{ route('bookings.create') }}" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white cursor-pointer flex items-center">+ New booking</a>
        @endif
    </x-page-header>

    <div class="mt-4 flex flex-wrap gap-2">
        <label class="sr-only" for="b-search">Search</label>
        <input id="b-search" wire:model.live.debounce.300ms="search" placeholder="Search number or customer…" class="min-h-[40px] w-64 rounded-lg border border-line px-3 text-[13px]">
        <label class="sr-only" for="b-status">Status</label>
        <select id="b-status" wire:model.live="statusFilter" class="min-h-[40px] rounded-lg border border-line px-2 text-[12px] cursor-pointer">
            <option value="">All statuses</option>
            @foreach(['draft'=>'Draft','pending_approval'=>'Pending approval','booked'=>'Booked','completed'=>'Completed','rejected'=>'Rejected','cancellation_requested'=>'Cancellation requested','cancelled'=>'Cancelled'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
    </div>

    <div class="scroll-x mt-3 rounded-xl border border-line bg-white" tabindex="0">
        <table class="w-full min-w-[760px] text-[13px]">
            <thead><tr class="border-b border-line text-left text-muted">
                <th class="px-4 py-2.5 font-medium">Booking</th><th class="py-2.5 pr-4 font-medium">Customer</th><th class="py-2.5 pr-4 font-medium">Unit</th><th class="py-2.5 pr-4 font-medium">Project</th><th class="py-2.5 pr-4 font-medium">Value</th><th class="py-2.5 pr-4 font-medium">Status</th><th class="py-2.5 pr-4 font-medium">Created</th>
            </tr></thead>
            <tbody>
            @forelse($bookings as $booking)
                <tr class="border-b border-line/60 hover:bg-canvas/50 cursor-pointer" onclick="window.location='{{ route('bookings.show', $booking->id) }}'">
                    <td class="px-4 py-2.5 font-medium text-primary">{{ $booking->booking_number ?? 'Draft' }}</td>
                    <td class="py-2.5 pr-4">{{ $booking->customer->contact->name }}</td>
                    <td class="py-2.5 pr-4">{{ $booking->unit->unit_number }}</td>
                    <td class="py-2.5 pr-4">{{ $booking->project->name }}</td>
                    <td class="py-2.5 pr-4 font-medium">{{ \App\Support\Money::format((int) $booking->agreed_amount_paise) }}</td>
                    <td class="py-2.5 pr-4"><span class="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium">{{ str_replace('_', ' ', ucfirst($booking->status)) }}</span></td>
                    <td class="py-2.5 pr-4 text-muted">{{ $booking->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-muted">No bookings yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $bookings->links() }}</div>
</div>
