<div>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[28px] font-semibold tracking-tight">{{ now('Asia/Kolkata')->hour < 12 ? 'Good morning' : (now('Asia/Kolkata')->hour < 17 ? 'Good afternoon' : 'Good evening') }}, {{ explode(' ', $username)[0] }}</h1>
            <p class="mt-0.5 text-[13px] text-muted">Here's your business overview across all projects.</p>
        </div>
        <div class="flex items-center gap-2 rounded-lg border border-line bg-white px-3 py-2">
            <x-icon name="calendar" :size="15" class="text-muted" />
            <label class="sr-only" for="date-from">From date</label>
            <input id="date-from" type="date" wire:model.live="dateFrom" class="text-[13px] outline-none">
            <span class="text-muted">–</span>
            <label class="sr-only" for="date-to">To date</label>
            <input id="date-to" type="date" wire:model.live="dateTo" class="text-[13px] outline-none">
        </div>
    </div>

    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        <x-kpi-card label="Total Leads" :value="$kpis['leads']" icon="leads" tint="blue" />
        <x-kpi-card label="Site Visits" :value="$kpis['visits']" icon="visits" tint="mint" />
        <x-kpi-card label="Bookings" :value="$kpis['bookings']" icon="bookings" tint="amber" />
        <x-kpi-card label="Collections" :value="\App\Support\Money::compact($kpis['collections'])" icon="rupee" tint="violet" :raw="true" />
        <x-kpi-card label="Overdue" :value="\App\Support\Money::compact($kpis['overdue'])" icon="payments" tint="pink" :raw="true" />
        <x-kpi-card label="Available Units" :value="$kpis['availableUnits']" icon="inventory" tint="green" note="as of now" />
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        {{-- pipeline funnel --}}
        <div class="card">
            <h3 class="text-sm font-semibold text-gray-800">Open pipeline by stage</h3>
            @if($funnel->count())
                <div class="mt-4 space-y-2.5">
                    @php $max = max(1, $funnel->max('total')); @endphp
                    @foreach($funnel as $row)
                        <div>
                            <div class="flex justify-between text-xs"><span class="text-gray-600">{{ $row->stage }}</span><span class="font-medium">{{ $row->total }}</span></div>
                            <div class="mt-1 h-2.5 rounded-full bg-gray-100"><div class="h-2.5 rounded-full bg-navy-600" style="width: {{ round($row->total / $max * 100) }}%"></div></div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-sm text-gray-400">No open leads in range.</p>
            @endif
        </div>

        {{-- monthly collections --}}
        <div class="card">
            <h3 class="text-sm font-semibold text-gray-800">Collections — last 6 months</h3>
            @if($collections->count())
                <div class="mt-4 flex h-36 items-end gap-2">
                    @php $max = max(1, $collections->max('total')); @endphp
                    @foreach($collections as $row)
                        <div class="flex flex-1 flex-col items-center gap-1">
                            <span class="text-[10px] text-gray-500">{{ \App\Support\Money::compact($row->total) }}</span>
                            <div class="w-full rounded-t bg-emerald-500" style="height: {{ max(2, round($row->total / $max * 100)) }}px"></div>
                            <span class="text-[10px] text-gray-400">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $row->month)->format('M') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-sm text-gray-400">No payments posted yet.</p>
            @endif
        </div>

        {{-- lead sources --}}
        <div class="card">
            <h3 class="text-sm font-semibold text-gray-800">Leads by source</h3>
            @if($sources->count())
                <ul class="mt-4 space-y-2">
                    @foreach($sources as $row)
                        <li class="flex items-center justify-between text-sm">
                            <span class="capitalize text-gray-600">{{ str_replace('_', ' ', $row->source) }}</span>
                            <span class="rounded-full bg-navy-50 px-2 py-0.5 text-xs font-medium text-navy-700">{{ $row->total }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 text-sm text-gray-400">No leads in range.</p>
            @endif
        </div>
    </div>
</div>
