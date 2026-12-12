<div role="menu">
    @forelse($items as $item)
        <a href="{{ route($item['route']) }}" class="flex min-h-[40px] items-center gap-2 px-4 text-[13px] text-ink hover:bg-canvas" role="menuitem">
            <x-icon :name="$item['icon']" :size="15" /> {{ $item['label'] }}
        </a>
    @empty
        <p class="px-4 py-2 text-[12px] text-muted">No quick actions available for your role.</p>
    @endforelse
</div>
