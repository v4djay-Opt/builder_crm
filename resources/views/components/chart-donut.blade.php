@props(['id', 'labels' => [], 'values' => [], 'colors' => [], 'center' => ''])
<div class="relative" x-data x-init="
    const el = $el.querySelector('canvas');
    const chart = new window.CrmChart(el, {
        type: 'doughnut',
        data: {
            labels: {{ \Illuminate\Support\Js::from($labels) }},
            datasets: [{ data: {{ \Illuminate\Support\Js::from($values) }}, backgroundColor: {{ \Illuminate\Support\Js::from($colors) }}, borderWidth: 2, borderColor: '#fff' }]
        },
        options: {
            cutout: '68%',
            plugins: { legend: { display: false }, tooltip: { enabled: true } },
            animation: { duration: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 400 },
            maintainAspectRatio: true,
        }
    });
    $el.closest('[wire\\\\:id]')?.addEventListener('livewire:navigating', () => chart.destroy(), { once: true });
">
    <canvas role="img" aria-label="{{ implode(', ', array_map(fn($l, $v) => $l.': '.$v, $labels, $values)) }}"></canvas>
    @if($center)
        <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
            <span class="text-center text-[13px] font-semibold leading-tight">{{ $center }}</span>
        </div>
    @endif
    {{-- accessible text fallback --}}
    <table class="sr-only">
        <caption>Chart data</caption>
        @foreach($labels as $i => $label)<tr><th>{{ $label }}</th><td>{{ $values[$i] ?? 0 }}</td></tr>@endforeach
    </table>
</div>
