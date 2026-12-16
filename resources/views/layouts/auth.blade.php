<!DOCTYPE html>
<html lang="en" data-theme-mode="{{ $appearance['mode'] ?? 'system' }}" data-user-key="{{ $appearance['userKey'] ?? 'guest' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') - {{ $brand['name'] }}</title>
    <link rel="icon" href="{{ route('brand.favicon') }}">
    @include('partials.appearance-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 flex flex-col justify-between antialiased">
    <main class="flex-1 flex items-center justify-center p-4">
        @yield('content')
    </main>

    <footer class="py-4 px-4 text-center text-xs text-slate-500 dark:text-slate-400 space-y-1">
        <div>
            <x-brand.copyright /> &middot; <x-brand.credit />
        </div>
    </footer>

    @include('partials.toasts')
</body>
</html>
