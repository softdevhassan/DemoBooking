<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Print') - {{ $brand['name'] }}</title>
    @php
        $accentHex = $appearance['accent'] ?? ($brand['default_accent'] ?? '#3b82f6');
    @endphp
    <style>
        :root {
            --accent: {{ $accentHex }};
            --accent-400: color-mix(in oklab, var(--accent), white 20%);
            --accent-500: var(--accent);
            --accent-600: color-mix(in oklab, var(--accent), black 15%);
            --accent-700: color-mix(in oklab, var(--accent), black 30%);
            --accent-soft: color-mix(in oklab, var(--accent) 14%, transparent);
        }
        @page { size: A4; margin: 12mm; }
        tr { break-inside: avoid; }
        thead { display: table-header-group; }
    </style>
    @vite(['resources/css/app.css'])
    @stack('styles')
</head>
<body class="bg-white text-slate-900 antialiased p-4 md:p-6 text-sm">
    <div class="max-w-5xl mx-auto">
        @yield('content')

        <div class="mt-8 pt-3 border-t border-slate-300 flex items-center justify-between text-[11px] text-slate-600">
            <span>Printed {{ now()->format('d M Y, h:i A') }} by {{ auth()->user()?->name ?? 'System' }}</span>
            <span><x-brand.credit /> &middot; <x-brand.copyright /></span>
        </div>
    </div>
</body>
</html>
