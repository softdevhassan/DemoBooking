@extends('layouts.dashboard')

@section('title', 'Pending Bilties')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Pending Bilties</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Unchallaned bilties awaiting dispatch assignment.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-download-2-line text-sm"></i>
                    <span>Export Excel</span>
                </a>
                <button
                    type="button"
                    onclick="window.openPrintModal('{{ request()->fullUrlWithQuery(['print' => 1, 'group_city' => 1]) }}', 'Pending Bilties by City')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print City Summary</span>
                </button>
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Pending Bilties')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('reports.pending-bilties') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Bilty #, Sender, Receiver..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">City</label>
                    <select name="city_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                        <option value="">All Cities</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected((int) ($filters['city_id'] ?? 0) === $city->id)>{{ $city->city_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                        <i class="ri-filter-3-line text-sm"></i>
                        <span>Apply</span>
                    </button>
                    <a href="{{ route('reports.pending-bilties') }}" class="inline-flex items-center px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500">
                        Clear
                    </a>
                </div>
            </div>
        </form>

        {{-- Summary Strip --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3">
                <div class="text-[11px] text-slate-500 dark:text-slate-400">Pending Bilties</div>
                <div class="text-lg font-bold text-slate-900 dark:text-slate-100 tabular-nums">{{ number_format((int) $summary['count']) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3">
                <div class="text-[11px] text-slate-500 dark:text-slate-400">Sub Total</div>
                <div class="text-lg font-bold text-slate-900 dark:text-slate-100 tabular-nums">{{ number_format((float) $summary['sub_total'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3">
                <div class="text-[11px] text-slate-500 dark:text-slate-400">Paid</div>
                <div class="text-lg font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format((float) $summary['paid'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3">
                <div class="text-[11px] text-slate-500 dark:text-slate-400">Due</div>
                <div class="text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format((float) $summary['due'], 2) }}</div>
            </div>
        </div>

        {{-- City Summary --}}
        @if($citySummary->isNotEmpty())
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">City Summary</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-2 font-semibold">City</th>
                                <th class="px-4 py-2 font-semibold text-right">Bilties</th>
                                <th class="px-4 py-2 font-semibold text-right">Sub Total</th>
                                <th class="px-4 py-2 font-semibold text-right">Paid</th>
                                <th class="px-4 py-2 font-semibold text-right">Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach($citySummary as $cs)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-slate-900 dark:text-slate-100">{{ $cs->city_name }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ number_format((int) $cs->bilties_count) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ number_format((float) $cs->total_sub_total, 2) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ number_format((float) $cs->total_paid, 2) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums font-semibold">{{ number_format((float) $cs->total_due, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Detailed Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">City</th>
                            <th class="px-3 py-2.5 font-semibold">Bilty #</th>
                            <th class="px-3 py-2.5 font-semibold">Date</th>
                            <th class="px-3 py-2.5 font-semibold">Sender</th>
                            <th class="px-3 py-2.5 font-semibold">Receiver</th>
                            <th class="px-3 py-2.5 font-semibold">Status</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Sub Total</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Paid</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($items as $b)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="px-3 py-2 font-medium text-slate-800 dark:text-slate-200">{{ $b->city?->city_name ?? '-' }}</td>
                                <td class="px-3 py-2 font-semibold">
                                    <a href="{{ route('bilties.show', $b) }}" class="text-accent-600 dark:text-accent-400 hover:underline">{{ $b->bilty_no }}</a>
                                </td>
                                <td class="px-3 py-2 tabular-nums text-slate-600 dark:text-slate-300">{{ $b->bilty_date?->format('d M Y') }}</td>
                                <td class="px-3 py-2 text-slate-700 dark:text-slate-200">{{ $b->sender?->name ?? '-' }}</td>
                                <td class="px-3 py-2 text-slate-700 dark:text-slate-200">{{ $b->receiver?->name ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $b->not_pay ? 'MONTHLY CREDIT' : $b->bilty_status }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $b->sub_total, 2) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $b->paid, 2) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ number_format((float) $b->due, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">Nothing found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
