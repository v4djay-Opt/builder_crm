@props(['icon' => 'file', 'title', 'message' => '', 'action' => null])
<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-line bg-white/60 px-6 py-10 text-center']) }}>
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-muted"><x-icon :name="$icon" :size="22" /></span>
    <h3 class="mt-3 text-[15px] font-semibold">{{ $title }}</h3>
    @if($message)<p class="mx-auto mt-1 max-w-md text-[13px] text-muted">{{ $message }}</p>@endif
    {{ $slot }}
</div>
