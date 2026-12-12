<div x-data="{ toasts: [] }"
     @crm:toast.window="toasts.push({id: Date.now(), message: $event.detail.message ?? '', kind: $event.detail.kind ?? 'success'}); setTimeout(() => toasts.shift(), 4500)"
     class="pointer-events-none fixed bottom-20 right-3 z-50 flex w-80 max-w-[calc(100vw-1.5rem)] flex-col gap-2 lg:bottom-6"
     aria-live="polite" aria-atomic="false" role="status">
    <template x-for="toast in toasts" :key="toast.id">
        <div class="pointer-events-auto flex items-start gap-2 rounded-xl border border-line bg-white px-4 py-3 shadow-lg"
             :class="{ 'border-l-4 border-l-green-500': toast.kind === 'success', 'border-l-4 border-l-red-500': toast.kind === 'error', 'border-l-4 border-l-amber-500': toast.kind === 'warning' }">
            <span class="text-[13px] text-ink" x-text="toast.message"></span>
        </div>
    </template>
    @if(session('toast'))
        <div class="pointer-events-auto flex items-start gap-2 rounded-xl border border-l-4 border-l-green-500 border-line bg-white px-4 py-3 shadow-lg">
            <span class="text-[13px] text-ink">{{ session('toast') }}</span>
        </div>
    @endif
</div>
<script>
window.crmToast = (message, kind = 'success') => window.dispatchEvent(new CustomEvent('crm:toast', { detail: { message, kind } }));
</script>
