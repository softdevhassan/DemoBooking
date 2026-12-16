<!DOCTYPE html>
<html lang="en" data-theme-mode="{{ $appearance['mode'] ?? 'system' }}" data-user-key="{{ $appearance['userKey'] ?? 'guest' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ $brand['name'] }}</title>
    <link rel="icon" href="{{ route('brand.favicon') }}">
    @include('partials.appearance-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden flex bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased">
    @php $currentUser = auth()->user(); @endphp

    {{-- Mobile Sidebar Backdrop --}}
    <div id="sidebar-backdrop" class="hidden fixed inset-0 z-40 bg-slate-950/50 md:hidden" onclick="document.getElementById('app-sidebar').classList.add('-translate-x-full'); this.classList.add('hidden');"></div>

    {{-- Fixed 3-Zone Non-Collapsible Grouped Sidebar --}}
    <aside id="app-sidebar" class="fixed md:static inset-y-0 left-0 z-50 w-64 h-screen shrink-0 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col -translate-x-full md:translate-x-0 transition-transform duration-200">
        {{-- Zone 1: Fixed Brand Header --}}
        <div class="h-16 px-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <x-brand.logo class="h-9 w-9" :short="true" />
                <div class="min-w-0">
                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">{{ $brand['name'] }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $brand['short_name'] }}</div>
                </div>
            </a>
            <button
                type="button"
                class="md:hidden p-1.5 rounded-lg text-slate-500 hover:text-slate-900 dark:hover:text-slate-100"
                onclick="document.getElementById('app-sidebar').classList.add('-translate-x-full'); document.getElementById('sidebar-backdrop').classList.add('hidden');"
                aria-label="Close menu"
            >
                <i class="ri-close-line text-lg"></i>
            </button>
        </div>

        {{-- Zone 2: Scrollable Non-Collapsible Grouped Menu --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-4" aria-label="Sidebar">
            @foreach($navSections as $section)
                <div class="space-y-1">
                    <div class="px-2.5 py-1 rounded-md text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ $section['group'] }}
                    </div>
                    <div class="space-y-0.5">
                        @foreach($section['items'] as $item)
                            <a
                                href="{{ $item['url'] }}"
                                @if($item['active']) data-sidebar-active="true" @endif
                                class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-sm transition-colors {{ $item['active'] ? 'bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold border border-accent-500/30' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}"
                            >
                                <i class="{{ $item['icon'] }} text-base shrink-0"></i>
                                <span class="truncate">{{ $item['name'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Zone 3: Pinned Bottom User Card + Sign Out --}}
        <div class="p-3 border-t border-slate-200 dark:border-slate-800 shrink-0 bg-slate-50/70 dark:bg-slate-900">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 flex-1 min-w-0 group">
                    @if($currentUser?->avatar)
                        <img src="{{ \App\Support\Upload::url($currentUser->avatar) }}" alt="{{ $currentUser->name }}" class="h-9 w-9 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0" />
                    @else
                        <span class="h-9 w-9 rounded-full bg-accent-500 text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($currentUser?->name ?? 'U', 0, 1)) }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate group-hover:text-accent-500">{{ $currentUser?->name }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ '@'.($currentUser?->username ?? 'user') }}</div>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}" data-no-loading="1">
                    @csrf
                    <button
                        type="submit"
                        title="Sign out"
                        class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:border-rose-300 dark:hover:border-rose-700"
                        aria-label="Sign out"
                    >
                        <i class="ri-logout-box-r-line text-base"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0 w-0 h-screen overflow-hidden">
        {{-- Topbar (Left: Mobile toggle + Ctrl+K Search; Right: Clock, Theme, Smart Alerts Bell, Avatar) --}}
        <header class="h-16 px-4 md:px-6 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <button
                    type="button"
                    class="md:hidden p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300"
                    onclick="document.getElementById('app-sidebar').classList.remove('-translate-x-full'); document.getElementById('sidebar-backdrop').classList.remove('hidden');"
                    aria-label="Open menu"
                >
                    <i class="ri-menu-line text-lg"></i>
                </button>
                <button
                    type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-global-search'))"
                    class="flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-xs text-slate-500 dark:text-slate-400 hover:border-accent-500 min-w-[140px] sm:min-w-[240px] justify-between"
                >
                    <span class="flex items-center gap-2 truncate">
                        <i class="ri-search-line text-sm"></i>
                        <span class="truncate">Search...</span>
                    </span>
                    <kbd class="hidden sm:inline-block px-1.5 py-0.5 text-[10px] rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-400">Ctrl+K</kbd>
                </button>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                {{-- Live Clock & Date --}}
                <div x-data="topbarClock()" class="text-right leading-tight">
                    <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 tabular-nums" x-text="timeText"></div>
                    <div class="hidden sm:block text-[11px] text-slate-500 dark:text-slate-400" x-text="dateText"></div>
                </div>

                {{-- Bilty Tracking Shortcut --}}
                <a
                    href="{{ route('track.index') }}"
                    title="Bilty Tracking"
                    class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                    aria-label="Bilty Tracking"
                >
                    <i class="ri-map-pin-line text-lg"></i>
                </a>

                {{-- Theme Switcher Dropdown --}}
                <div x-data="themeSwitcher(@js($appearance))" class="relative" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500"
                        title="Theme"
                        aria-label="Theme"
                    >
                        <i :class="mode === 'dark' ? 'ri-moon-line' : (mode === 'system' ? 'ri-computer-line' : 'ri-sun-line')" class="text-lg"></i>
                    </button>

                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-36 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm z-50 py-1 text-xs">
                        <button type="button" @click="setMode('light')" :class="mode === 'light' ? 'bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'" class="w-full text-left flex items-center gap-2 px-3 py-2">
                            <i class="ri-sun-line"></i>
                            <span>Light</span>
                        </button>
                        <button type="button" @click="setMode('dark')" :class="mode === 'dark' ? 'bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'" class="w-full text-left flex items-center gap-2 px-3 py-2">
                            <i class="ri-moon-line"></i>
                            <span>Dark</span>
                        </button>
                        <button type="button" @click="setMode('system')" :class="mode === 'system' ? 'bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'" class="w-full text-left flex items-center gap-2 px-3 py-2">
                            <i class="ri-computer-line"></i>
                            <span>Device</span>
                        </button>
                    </div>
                </div>

                {{-- Smart Alerts Bell (NO chevron) --}}
                <div
                    x-data="smartAlertsMenu(@js(['unreadCount' => $smartAlerts['unread_count'] ?? 0, 'alerts' => $smartAlerts['alerts'] ?? [], 'markReadUrl' => route('alerts.read'), 'markAllUrl' => route('alerts.read-all'), 'csrf' => csrf_token()]))"
                    class="relative"
                    @click.outside="open = false"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        class="relative p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500"
                        aria-label="Alerts"
                    >
                        <i class="ri-notification-3-line text-lg"></i>
                        <span
                            x-show="unreadCount > 0"
                            x-text="unreadCount"
                            class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-accent-500 text-white text-[10px] font-bold flex items-center justify-center"
                        ></span>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        class="absolute right-0 mt-2 w-80 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm z-50 overflow-hidden"
                    >
                        <div class="px-3.5 py-2.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">Smart Alerts</span>
                            <button type="button" @click="markAllRead()" class="text-[11px] text-accent-500 hover:underline">Mark all read</button>
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-if="alerts.length === 0">
                                <div class="px-4 py-6 text-center text-xs text-slate-400">All clear.</div>
                            </template>
                            <template x-for="alert in alerts" :key="alert.key">
                                <button
                                    type="button"
                                    @click="markRead(alert)"
                                    class="w-full text-left px-3.5 py-2.5 flex items-start gap-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/60"
                                    :class="alert.read ? 'opacity-65' : 'bg-accent-soft/40'"
                                >
                                    <i :class="alert.icon || 'ri-alarm-warning-line'" class="text-base text-accent-500 mt-0.5 shrink-0"></i>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-slate-900 dark:text-slate-100" x-text="alert.title"></div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="alert.message"></div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Circular Profile Avatar Dropdown (NO chevron) --}}
                <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500" aria-label="Account menu">
                        @if($currentUser?->avatar)
                            <img src="{{ \App\Support\Upload::url($currentUser->avatar) }}" alt="{{ $currentUser->name }}" class="h-9 w-9 rounded-full object-cover border border-slate-200 dark:border-slate-700" />
                        @else
                            <span class="h-9 w-9 rounded-full bg-accent-500 text-white text-xs font-bold flex items-center justify-center">
                                {{ strtoupper(substr($currentUser?->name ?? 'U', 0, 1)) }}
                            </span>
                        @endif
                    </button>

                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-52 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm z-50 py-1.5 text-sm">
                        <div class="px-3.5 py-2 border-b border-slate-100 dark:border-slate-800">
                            <div class="text-xs font-semibold truncate">{{ $currentUser?->name }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ '@'.($currentUser?->username ?? 'user') }}</div>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            <i class="ri-user-settings-line"></i>
                            <span>Profile</span>
                        </a>
                        @if($currentUser?->hasRouteAccess('settings'))
                            <a href="{{ route('settings.index') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                                <i class="ri-settings-4-line"></i>
                                <span>Settings</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" data-no-loading="1" class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                            @csrf
                            <button type="submit" class="w-full text-left flex items-center gap-2 px-3.5 py-2 text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30">
                                <i class="ri-logout-box-r-line"></i>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Scrollable Main Content + Footer --}}
        <main class="flex-1 overflow-y-auto overflow-x-hidden p-4 md:p-6 flex flex-col gap-6 min-w-0 w-full">
            <div class="min-w-0 w-full flex-1">
                @yield('content')
            </div>

            <footer class="pt-4 border-t border-slate-200 dark:border-slate-800 w-full flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <x-brand.copyright />
                <x-brand.credit />
            </footer>
        </main>
    </div>

    @include('partials.print-modal')
    @include('partials.search-modal')
    @include('partials.toasts')
    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const activeLink = document.querySelector('[data-sidebar-active="true"]');
            if (activeLink) {
                activeLink.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        });
    </script>
</body>
</html>
