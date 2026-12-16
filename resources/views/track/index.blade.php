<!DOCTYPE html>
<html lang="en" data-theme-mode="{{ $appearance['mode'] ?? 'system' }}" data-user-key="{{ $appearance['userKey'] ?? 'guest' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Track Bilty - {{ $brand['name'] }}</title>
    <link rel="icon" href="{{ route('brand.favicon') }}">
    @include('partials.appearance-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 flex flex-col justify-between antialiased">
    <div>
        <header class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('track.index') }}" class="flex items-center gap-3 min-w-0">
                    <x-brand.logo class="h-9 w-9 shrink-0" :short="true" />
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">{{ $brand['name'] }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 truncate">Shipment Tracking</div>
                    </div>
                </a>

                @if (!empty($brand['phone']))
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 shrink-0">{{ $brand['phone'] }}</span>
                @endif
            </div>
        </header>

        <main class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="p-6 md:p-8 bg-accent-soft/40 dark:bg-accent-500/10 border-b border-accent-500/20">
                    <div class="flex items-start gap-4">
                        <span class="h-12 w-12 rounded-2xl bg-accent-500 text-white flex items-center justify-center shrink-0"><i class="ri-route-line text-2xl"></i></span>
                        <div><p class="text-xs font-semibold uppercase tracking-wider text-accent-700 dark:text-accent-400">Shipment visibility</p><h1 class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">Track your bilty</h1><p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Enter your bilty number to see the latest movement and delivery details.</p></div>
                    </div>
                </div>
                <div class="p-6 space-y-4">

                <form method="GET" action="{{ route('track.index') }}" class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input
                            type="text"
                            name="bilty_no"
                            value="{{ $biltyNo }}"
                            placeholder="Enter bilty number"
                            required
                            autofocus
                            class="w-full pl-10 pr-3.5 py-2.5 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-accent-500"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-accent-500 min-h-[44px]"
                        >
                            <i class="ri-search-line"></i>
                            <span class="btn-label">Track</span>
                        </button>
                        @if ($searched)
                            <a
                                href="{{ route('track.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-sm font-medium text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-accent-500 min-h-[44px]"
                            >
                                <i class="ri-close-line"></i>
                                <span>Clear</span>
                            </a>
                        @endif
                    </div>
                </form>
                </div>
            </div>

            @if ($searched && ! $bilty)
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center space-y-2">
                    <i class="ri-file-list-3-line text-3xl text-slate-400"></i>
                    <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Nothing found</div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Check the bilty number and try again.</p>
                </div>
            @endif

            @if ($bilty)
                @php
                    $badgeClass = match ($statusLabel) {
                        'Delivered at Warehouse' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
                        'In Transit', 'Dispatched' => 'bg-accent-soft text-accent-700 dark:text-accent-400',
                        'Cancelled' => 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
                        default => 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
                    };
                    $stepIndex = match ($statusLabel) {
                        'Delivered at Warehouse' => 4,
                        'In Transit' => 3,
                        'Dispatched' => 2,
                        default => 1,
                    };
                @endphp

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">Bilty Number</div>
                            <div class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $bilty->bilty_no }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Booked {{ $bilty->bilty_date?->format('d M Y') ?? '—' }} &middot; {{ $bilty->bilty_type }}
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold {{ $badgeClass }} self-start sm:self-center">
                            @if ($statusLabel === 'Cancelled')
                                <i class="ri-close-circle-line"></i>
                            @elseif ($statusLabel === 'Delivered at Warehouse')
                                <i class="ri-checkbox-circle-line"></i>
                            @elseif ($statusLabel === 'In Transit' || $statusLabel === 'Dispatched')
                                <i class="ri-truck-line"></i>
                            @else
                                <i class="ri-time-line"></i>
                            @endif
                            <span>{{ $statusLabel }}</span>
                        </span>
                    </div>

                    @if ($statusLabel !== 'Cancelled')
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach ([1 => 'Booked', 2 => 'Dispatched', 3 => 'In Transit', 4 => 'Delivered'] as $idx => $label)
                                @php $active = $stepIndex >= $idx; @endphp
                                <div class="rounded-xl border p-3 {{ $active ? 'border-accent-500 bg-accent-soft' : 'border-slate-200 dark:border-slate-800' }}">
                                    <div class="text-[11px] font-medium {{ $active ? 'text-accent-700 dark:text-accent-400' : 'text-slate-500 dark:text-slate-400' }}">
                                        Step {{ $idx }}
                                    </div>
                                    <div class="text-xs font-semibold mt-0.5 {{ $active ? 'text-slate-900 dark:text-slate-100' : 'text-slate-500 dark:text-slate-400' }}">
                                        {{ $label }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Route</div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500 dark:text-slate-400">Branch</span>
                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ $bilty->branch?->name ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500 dark:text-slate-400">Destination</span>
                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ $bilty->city?->city_name ?? '—' }}</span>
                            </div>
                            @if ($bilty->forwardedCity)
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Forwarded To</span>
                                    <span class="font-medium text-slate-900 dark:text-slate-100">{{ $bilty->forwardedCity->city_name }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Parties &amp; Dispatch</div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500 dark:text-slate-400">Sender</span>
                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ $bilty->sender?->name ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500 dark:text-slate-400">Receiver</span>
                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ $bilty->receiver?->name ?? '—' }}</span>
                            </div>
                            @if ($bilty->challan)
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Challan / Vehicle</span>
                                    <span class="font-medium text-slate-900 dark:text-slate-100">
                                        #{{ $bilty->challan->challan_no }} ({{ $bilty->challan->vehicle?->vehicle_number ?? '—' }})
                                    </span>
                                </div>
                            @endif
                            @if ($bilty->received_datetime)
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Received At</span>
                                    <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ $bilty->received_datetime->format('d M Y, h:i A') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($bilty->entries->isNotEmpty())
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-xs font-semibold text-slate-600 dark:text-slate-400">
                                            <th class="px-4 py-2.5">Item</th>
                                            <th class="px-4 py-2.5">Packing</th>
                                            <th class="px-4 py-2.5 text-right">Qty</th>
                                            <th class="px-4 py-2.5 text-right">Weight</th>
                                            <th class="px-4 py-2.5">Details</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                                        @foreach ($bilty->entries as $entry)
                                            <tr>
                                                <td class="px-4 py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ $entry->item?->name ?? '—' }}</td>
                                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">{{ $entry->packingUnit?->name ?? '—' }}</td>
                                                <td class="px-4 py-2.5 text-right text-slate-800 dark:text-slate-200">{{ rtrim(rtrim(number_format($entry->qty, 2), '0'), '.') }}</td>
                                                <td class="px-4 py-2.5 text-right text-slate-800 dark:text-slate-200">{{ rtrim(rtrim(number_format($entry->weight, 2), '0'), '.') }}</td>
                                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400">{{ $entry->details ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </main>
    </div>

    <footer class="py-4 px-4 text-center text-xs text-slate-500 dark:text-slate-400">
        <x-brand.copyright /> &middot; <x-brand.credit />
    </footer>

    @include('partials.toasts')
</body>
</html>
