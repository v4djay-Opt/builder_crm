<div x-data="{ offline: !navigator.onLine }"
     @online.window="offline = false" @offline.window="offline = true"
     x-show="offline" x-cloak
     class="fixed inset-x-0 top-0 z-50 flex items-center justify-center gap-2 bg-amber-500 px-4 py-2 text-center text-[13px] font-medium text-white"
     role="alert">
    <x-icon name="alert" :size="15" /> You are offline. Data shown may be stale; actions will fail until you reconnect.
</div>
