<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Sign in' }} — BuilderCRM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-navy-950 px-4 py-10 font-sans">
    <div class="w-full max-w-sm">
        <div class="mb-6 flex items-center justify-center gap-2.5">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" class="text-gold-400" aria-hidden="true"><rect x="4" y="8" width="6" height="13" rx="1" fill="currentColor" opacity=".9"/><rect x="12" y="3" width="8" height="18" rx="1" fill="currentColor"/></svg>
            <div class="leading-tight text-white">
                <span class="block text-xl font-semibold tracking-tight">Builder<span class="text-gold-400">CRM</span></span>
                <span class="block text-[11px] text-white/50">Real Estate Builder CRM</span>
            </div>
        </div>
        <div class="rounded-2xl bg-white p-6 shadow-xl sm:p-8">
            {{ $slot }}
        </div>
        <p class="mt-5 text-center text-[11px] text-white/40">Optimax Studio · Demo environment — synthetic data only</p>
    </div>
</body>
</html>
