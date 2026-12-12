<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0C1B34">
    <title>{{ $title ?? 'BuilderCRM' }} — BuilderCRM</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink font-sans">
@php
    $ctx = app(\App\Support\TenantContext::class);
    $membership = $ctx->membership();
    $navItems = $membership ? \App\Support\Navigation::items($membership) : [];
    $mobileItems = \App\Support\Navigation::mobileItems($navItems);
    $currentRoute = request()->route()?->getName() ?? '';
@endphp
<div x-data="{ sidebarOpen: false, userMenu: false, quickAdd: false }" class="min-h-screen">

    {{-- ===== Desktop sidebar ===== --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col bg-navy-950 text-white lg:flex" aria-label="Main navigation">
        <div class="flex h-16 items-center gap-2.5 px-5 border-b border-white/10">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" class="text-gold-400" aria-hidden="true"><rect x="4" y="8" width="6" height="13" rx="1" fill="currentColor" opacity=".9"/><rect x="12" y="3" width="8" height="18" rx="1" fill="currentColor"/><rect x="14" y="6" width="1.8" height="1.8" fill="#0C1B34"/><rect x="17" y="6" width="1.8" height="1.8" fill="#0C1B34"/><rect x="14" y="9.5" width="1.8" height="1.8" fill="#0C1B34"/><rect x="17" y="9.5" width="1.8" height="1.8" fill="#0C1B34"/><rect x="14" y="13" width="1.8" height="1.8" fill="#0C1B34"/><rect x="17" y="13" width="1.8" height="1.8" fill="#0C1B34"/><rect x="6" y="11" width="2" height="2" fill="#0C1B34"/><rect x="6" y="14.5" width="2" height="2" fill="#0C1B34"/></svg>
            <div class="leading-tight">
                <span class="block text-[17px] font-semibold tracking-tight">Builder<span class="text-gold-400">CRM</span></span>
                <span class="block text-[10px] text-white/50">Real Estate Builder CRM</span>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Modules">
            <ul class="space-y-1">
                @foreach($navItems as $item)
                    @php $active = str_starts_with($currentRoute, explode('.', $item['route'])[0]); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           class="group flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-[13.5px] font-medium transition-colors duration-200 cursor-pointer
                                  {{ $active ? 'bg-navy-600 text-white shadow-[inset_3px_0_0_0_#E8BB63]' : 'text-white/70 hover:bg-white/5 hover:text-white' }}"
                           @if($active) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" :size="18" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="border-t border-white/10 px-5 py-4 text-[11px] text-white/40">
            <p>{{ $ctx->tenant()?->name ?? 'BuilderCRM' }}</p>
            <p>Optimax Studio · v1.0.0</p>
        </div>
    </aside>

    {{-- ===== Mobile drawer ===== --}}
    <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigation menu" @keydown.escape.window="sidebarOpen = false">
        <div class="absolute inset-0 bg-ink/50" @click="sidebarOpen = false"></div>
        <div class="absolute inset-y-0 left-0 w-64 bg-navy-950 text-white shadow-xl" x-trap="sidebarOpen">
            <div class="flex h-16 items-center justify-between px-5 border-b border-white/10">
                <span class="text-[17px] font-semibold">Builder<span class="text-gold-400">CRM</span></span>
                <button type="button" class="flex min-h-[44px] min-w-[44px] items-center justify-center cursor-pointer" @click="sidebarOpen = false" aria-label="Close menu">
                    <x-icon name="x" :size="20" />
                </button>
            </div>
            <nav class="overflow-y-auto px-3 py-4" aria-label="Modules">
                <ul class="space-y-1">
                    @foreach($navItems as $item)
                        @php $active = str_starts_with($currentRoute, explode('.', $item['route'])[0]); @endphp
                        <li><a href="{{ route($item['route']) }}" class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ $active ? 'bg-navy-600 text-white shadow-[inset_3px_0_0_0_#E8BB63]' : 'text-white/70' }}" @if($active) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" :size="18" />{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>

    {{-- ===== Main column ===== --}}
    <div class="flex min-h-screen flex-col lg:pl-60">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-2 border-b border-line bg-white px-3 sm:px-5">
            <button type="button" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg text-muted hover:bg-canvas lg:hidden cursor-pointer" @click="sidebarOpen = true" aria-label="Open menu">
                <x-icon name="menu" :size="20" />
            </button>

            <livewire:project-selector />

            <button type="button" onclick="window.dispatchEvent(new CustomEvent('crm:open-search'))"
                    class="hidden min-h-[40px] flex-1 max-w-md items-center gap-2 rounded-lg border border-line bg-canvas px-3 text-left text-[13px] text-muted hover:border-primary/40 sm:flex cursor-pointer"
                    aria-label="Search (Ctrl+K)">
                <x-icon name="search" :size="16" />
                <span class="flex-1 truncate">Search by lead, customer, unit, booking or mobile…</span>
                <kbd class="rounded border border-line bg-white px-1.5 text-[10px] text-muted">Ctrl K</kbd>
            </button>
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('crm:open-search'))" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg text-muted hover:bg-canvas sm:hidden cursor-pointer" aria-label="Search">
                <x-icon name="search" :size="20" />
            </button>

            <div class="flex-1 sm:hidden"></div>

            <div class="relative">
                <button type="button" @click="quickAdd = !quickAdd" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg bg-navy-950 text-white hover:bg-navy-800 cursor-pointer" aria-label="Quick add" aria-haspopup="menu" :aria-expanded="quickAdd">
                    <x-icon name="plus" :size="18" />
                </button>
                <div x-show="quickAdd" x-cloak @click.outside="quickAdd = false" class="absolute right-0 mt-2 w-48 rounded-xl border border-line bg-white py-1.5 shadow-lg" role="menu">
                    <livewire:quick-add-menu />
                </div>
            </div>

            <livewire:notification-bell />

            <div class="relative">
                <button type="button" @click="userMenu = !userMenu" class="flex min-h-[44px] items-center gap-2 rounded-lg px-2 hover:bg-canvas cursor-pointer" aria-haspopup="menu" :aria-expanded="userMenu">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-navy-600 text-[13px] font-semibold text-white">
                        {{ strtoupper(substr($ctx->user()?->name ?? 'U', 0, 1)) }}{{ strtoupper(substr(strrchr(' '.($ctx->user()?->name ?? ''), ' ') ?: '', 1, 1)) }}
                    </span>
                    <span class="hidden text-left leading-tight md:block">
                        <span class="block max-w-[110px] truncate text-[13px] font-semibold">{{ $ctx->user()?->name }}</span>
                        <span class="block text-[11px] text-muted">{{ $membership ? ucfirst($membership->roles->first()?->name ?? 'Member') : '' }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="14" class="text-muted hidden md:block" />
                </button>
                <div x-show="userMenu" x-cloak @click.outside="userMenu = false" class="absolute right-0 mt-2 w-56 rounded-xl border border-line bg-white py-1.5 shadow-lg" role="menu">
                    <a href="{{ route('profile') }}" class="flex min-h-[40px] items-center gap-2 px-4 text-[13px] text-ink hover:bg-canvas" role="menuitem"><x-icon name="user" :size="15" /> Profile</a>
                    @if($ctx->user() && $ctx->user()->activeMemberships->count() > 1)
                        <form method="POST" action="{{ route('tenant.switch') }}">
                            @csrf
                            <label class="block px-4 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-muted" for="switch-tenant">Switch company</label>
                            <select id="switch-tenant" name="tenant_id" onchange="this.form.submit()" class="mx-4 mb-2 w-[calc(100%-2rem)] rounded-lg border border-line px-2 py-1.5 text-[13px]">
                                @foreach($ctx->user()->activeMemberships as $m)
                                    <option value="{{ $m->tenant_id }}" @selected($m->tenant_id === $ctx->tenantId())>{{ $m->tenant->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex min-h-[40px] w-full items-center gap-2 px-4 text-left text-[13px] text-red-600 hover:bg-canvas cursor-pointer" role="menuitem"><x-icon name="logout" :size="15" /> Logout</button>
                    </form>
                </div>
            </div>
        </header>

        <main id="main" class="flex-1 px-3 py-5 pb-24 sm:px-5 lg:pb-8">
            {{ $slot }}
        </main>

        {{-- Mobile bottom nav --}}
        <nav class="fixed inset-x-0 bottom-0 z-30 flex border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Quick navigation">
            @foreach($mobileItems as $item)
                @php $active = str_starts_with($currentRoute, explode('.', $item['route'])[0]); @endphp
                <a href="{{ route($item['route']) }}" class="flex min-h-[52px] flex-1 flex-col items-center justify-center gap-0.5 text-[10px] font-medium {{ $active ? 'text-primary' : 'text-muted' }}" @if($active) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" :size="19" />{{ $item['label'] }}
                </a>
            @endforeach
            <button type="button" @click="sidebarOpen = true" class="flex min-h-[52px] flex-1 flex-col items-center justify-center gap-0.5 text-[10px] font-medium text-muted cursor-pointer">
                <x-icon name="menu" :size="19" />More
            </button>
        </nav>
    </div>
</div>

<livewire:global-search />
<x-toast-region />
<x-offline-banner />

<script>
window.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        window.dispatchEvent(new CustomEvent('crm:open-search'));
    }
});
if ('serviceWorker' in navigator && location.protocol !== 'http:' || location.hostname === '127.0.0.1' || location.hostname === 'localhost') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
</script>
</body>
</html>
