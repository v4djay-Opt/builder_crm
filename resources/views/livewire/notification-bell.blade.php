<div class="relative" x-data @click.outside="$wire.set('open', false)">
    <button type="button" wire:click="$toggle('open')" class="relative flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg text-muted hover:bg-canvas cursor-pointer" aria-label="Notifications, {{ $unread }} unread" aria-haspopup="true" aria-expanded="{{ $open ? 'true' : 'false' }}">
        <x-icon name="bell" :size="19" />
        @if($unread > 0)
            <span class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </button>
    @if($open)
        <div class="absolute right-0 z-40 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-line bg-white shadow-lg">
            <div class="flex items-center justify-between border-b border-line px-4 py-2.5">
                <span class="text-[13px] font-semibold">Notifications</span>
                @if($unread > 0)
                    <button type="button" wire:click="markAllRead" class="text-[12px] font-medium text-primary hover:underline cursor-pointer">Mark all read</button>
                @endif
            </div>
            <ul class="max-h-80 overflow-y-auto">
                @forelse($items as $item)
                    <li class="border-b border-line/60 last:border-0">
                        <button type="button" wire:click="markRead('{{ $item->id }}')" class="flex w-full min-h-[44px] flex-col gap-0.5 px-4 py-2.5 text-left hover:bg-canvas cursor-pointer">
                            <span class="flex items-center gap-2 text-[13px] font-medium text-ink">
                                @if(! $item->read_at)<span class="h-1.5 w-1.5 rounded-full bg-primary" aria-label="Unread"></span>@endif
                                {{ $item->title }}
                            </span>
                            @if($item->body)<span class="text-[12px] text-muted line-clamp-2">{{ $item->body }}</span>@endif
                            <span class="text-[11px] text-muted">{{ $item->created_at->setTimezone('Asia/Kolkata')->diffForHumans() }}</span>
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-[13px] text-muted">No notifications yet.</li>
                @endforelse
            </ul>
        </div>
    @endif
</div>
