<div>
    <x-page-header title="Audit log" subtitle="Append-only record of sensitive actions. Entries cannot be edited or deleted.">
        <a href="{{ route('settings.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium hover:bg-canvas">← Settings</a>
    </x-page-header>

    <div class="mt-4 flex flex-wrap gap-2">
        <div>
            <label class="sr-only" for="af-action">Action filter</label>
            <input id="af-action" wire:model.live.debounce.300ms="actionFilter" placeholder="Filter action e.g. user." class="min-h-[38px] rounded-lg border border-line px-3 text-[13px]">
        </div>
        <div class="flex items-center gap-1">
            <label class="sr-only" for="af-from">From</label>
            <input id="af-from" type="date" wire:model.live="dateFrom" class="min-h-[38px] rounded-lg border border-line px-3 text-[13px]">
            <span class="text-muted">–</span>
            <label class="sr-only" for="af-to">To</label>
            <input id="af-to" type="date" wire:model.live="dateTo" class="min-h-[38px] rounded-lg border border-line px-3 text-[13px]">
        </div>
    </div>

    <div class="mt-4 scroll-x rounded-xl border border-line bg-white">
        <table class="w-full min-w-[720px] text-left text-[13px]">
            <thead>
                <tr class="border-b border-line text-[11px] uppercase tracking-wide text-muted">
                    <th class="px-4 py-3 font-semibold">Time (IST)</th>
                    <th class="px-4 py-3 font-semibold">Action</th>
                    <th class="px-4 py-3 font-semibold">Entity</th>
                    <th class="px-4 py-3 font-semibold">Actor</th>
                    <th class="px-4 py-3 font-semibold">Outcome</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr class="border-b border-line/60 last:border-0">
                        <td class="px-4 py-2.5 whitespace-nowrap text-muted">{{ \Carbon\Carbon::parse($row->created_at)->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A') }}</td>
                        <td class="px-4 py-2.5 font-mono text-[12px]">{{ $row->action }}</td>
                        <td class="px-4 py-2.5 text-muted">{{ $row->entity_type }} {{ $row->entity_id ? '#'.substr($row->entity_id, 0, 8) : '' }}</td>
                        <td class="px-4 py-2.5 text-muted">{{ $row->actor_user_id ? substr($row->actor_user_id, 0, 8) : 'system' }}</td>
                        <td class="px-4 py-2.5">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $row->outcome === 'ok' ? 'bg-pastel-mint text-green-700' : ($row->outcome === 'denied' ? 'bg-pastel-amber text-amber-700' : 'bg-red-50 text-red-600') }}">{{ $row->outcome }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No audit entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $rows->links() }}</div>
</div>
