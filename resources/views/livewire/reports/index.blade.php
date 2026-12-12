<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-navy-900">Reports</h1>
            <p class="mt-1 text-sm text-gray-500">Live database reports — no cached or fabricated numbers.</p>
        </div>
        <div class="flex items-center gap-2">
            <input type="date" wire:model.live="dateFrom" class="input text-sm">
            <span class="text-gray-400">–</span>
            <input type="date" wire:model.live="dateTo" class="input text-sm">
            <button wire:click="exportCsv" class="btn-primary text-sm">Export CSV</button>
        </div>
    </div>

    <div class="flex gap-1 rounded-xl bg-gray-100 p-1 w-fit flex-wrap">
        @foreach(['collections' => 'Collections', 'ageing' => 'Receivables Ageing', 'source_performance' => 'Source Performance', 'partner_commissions' => 'Partner Commissions'] as $key => $label)
            <button wire:click="$set('report', '{{ $key }}')" class="rounded-lg px-3 py-2 text-sm font-medium {{ $report === $key ? 'bg-white text-navy-800 shadow-sm' : 'text-gray-500' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="card p-0 overflow-hidden overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs text-gray-500">
                <tr>@foreach($data['headers'] as $h)<th class="px-4 py-2 whitespace-nowrap">{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($data['rows'] as $row)
                    <tr>@foreach($row as $cell)<td class="px-4 py-2 whitespace-nowrap">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($data['headers']) }}" class="px-4 py-8 text-center text-gray-400">No data for this report in the selected range.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if(count($data['rows']))
            <div class="border-t border-gray-100 px-4 py-2 text-xs text-gray-400">{{ count($data['rows']) }} row(s)</div>
        @endif
    </div>
</div>
