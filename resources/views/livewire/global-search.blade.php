<div x-data @crm:open-search.window="$wire.openSearch()">
    @if($open)
        <div class="fixed inset-0 z-50 flex items-start justify-center px-3 pt-24" role="dialog" aria-modal="true" aria-label="Global search" @keydown.escape.window="$wire.close()">
            <div class="fixed inset-0 bg-ink/50" wire:click="close"></div>
            <div class="relative w-full max-w-lg rounded-2xl border border-line bg-white shadow-2xl">
                <div class="flex items-center gap-2 border-b border-line px-4">
                    <x-icon name="search" :size="17" class="text-muted" />
                    <label class="sr-only" for="global-search-input">Search</label>
                    <input id="global-search-input" wire:model.live.debounce.300ms="query" type="search" autocomplete="off"
                           class="h-12 flex-1 bg-transparent text-[14px] outline-none" placeholder="Search leads, customers, units, bookings…" x-init="$el.focus()">
                    <button type="button" wire:click="close" class="text-[11px] text-muted hover:text-ink cursor-pointer">ESC</button>
                </div>
                <div class="max-h-96 overflow-y-auto p-2" id="{{ $resultsId }}">
                    @if(strlen(trim($query)) < 2)
                        <p class="px-3 py-6 text-center text-[13px] text-muted">Type at least 2 characters to search.</p>
                    @elseif(empty($groups))
                        <p class="px-3 py-6 text-center text-[13px] text-muted">No results for “{{ $query }}”.</p>
                    @else
                        @foreach($groups as $group)
                            <p class="px-3 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-muted">{{ $group['label'] }}</p>
                            <ul>
                                @foreach($group['items'] as $item)
                                    <li>
                                        <a href="{{ $item['url'] }}" class="flex min-h-[40px] items-center justify-between rounded-lg px-3 py-2 hover:bg-canvas">
                                            <span class="text-[13px] font-medium text-ink">{{ $item['title'] }}</span>
                                            @if($item['subtitle'])<span class="text-[12px] text-muted">{{ $item['subtitle'] }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
