@props(['label', 'value', 'icon', 'tint' => 'blue', 'note' => null, 'raw' => false, 'delta' => null])
@php
$tints = [
    'blue' => 'bg-pastel-blue text-primary',
    'mint' => 'bg-pastel-mint text-green-700',
    'amber' => 'bg-pastel-amber text-amber-700',
    'violet' => 'bg-pastel-violet text-violet-700',
    'pink' => 'bg-pastel-pink text-pink-700',
    'green' => 'bg-pastel-green text-green-700',
];
@endphp
<div {{ $attributes->merge(['class' => 'rounded-xl border border-line bg-white p-4']) }}>
    <div class="flex items-center gap-2.5">
        <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $tints[$tint] }}"><x-icon :name="$icon" :size="17" /></span>
        <span class="text-[12px] font-medium text-muted">{{ $label }}</span>
    </div>
    <p class="mt-2.5 text-[22px] font-bold tracking-tight">{{ $raw ? $value : number_format((int) $value) }}</p>
    @if($note)<p class="mt-0.5 text-[11px] text-muted">{{ $note }}</p>@endif
    @if($delta !== null)
        <p class="mt-0.5 text-[11px] font-medium {{ $delta >= 0 ? 'text-green-600' : 'text-red-500' }}">
            {{ $delta >= 0 ? '↑' : '↓' }} {{ abs($delta) }}% vs previous period
        </p>
    @endif
</div>
