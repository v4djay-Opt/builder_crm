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

    {{-- KPI cards: real queries, module values fill in as phases complete --}}
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        <x-kpi-card label="Total Leads" :value="$kpis['leads']" icon="leads" tint="blue" />
        <x-kpi-card label="Site Visits" :value="$kpis['visits']" icon="visits" tint="mint" />
        <x-kpi-card label="Bookings" :value="$kpis['bookings']" icon="bookings" tint="amber" />
        <x-kpi-card label="Booking Value" :value="\App\Support\Money::compact($kpis['bookingValue'])" icon="rupee" tint="violet" :raw="true" />
        <x-kpi-card label="Outstanding" :value="\App\Support\Money::compact($kpis['outstanding'])" icon="payments" tint="pink" :raw="true" />
        <x-kpi-card label="Available Units" :value="$kpis['availableUnits']" icon="inventory" tint="green" note="as of now" />
    </div>

    <x-empty-state class="mt-8" icon="reports" title="Analytics arrive with your first data"
        message="Seed the demo dataset or create leads, bookings and payments — every chart and KPI on this dashboard is computed live from the database. No placeholder numbers are ever shown." />
</div>
