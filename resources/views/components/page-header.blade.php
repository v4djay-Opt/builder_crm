@props(['title', 'subtitle' => null])
<div class="flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-[28px] font-semibold tracking-tight">{{ $title }}</h1>
        @if($subtitle)<p class="mt-0.5 text-[13px] text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if(trim($slot ?? ''))<div class="flex items-center gap-2">{{ $slot }}</div>@endif
</div>
