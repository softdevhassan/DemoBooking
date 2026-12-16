@extends('layouts.dashboard')

@section('title', 'Comparative Trial Balance')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Comparative Trial Balance</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Opening, period movement, and closing balances from {{ \Carbon\Carbon::parse($report['from_date'])->format('d M Y') }} to {{ \Carbon\Carbon::parse($report['to_date'])->format('d M Y') }}.
                </p>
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
                    onclick="window.openCurrentPrintModal('Comparative Trial Balance')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('reports.trial-balance-comparative') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ $report['from_date'] }}"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        value="{{ $report['to_date'] }}"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div class="flex items-center h-9">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input
                            type="checkbox"
                            name="include_zero"
                            value="1"
                            @checked($report['include_zero'])
                            class="rounded border-slate-300 dark:border-slate-600"
                        />
                        <span>Include Zero Balances</span>
                    </label>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-filter-3-line text-sm"></i>
                        <span>Apply</span>
                    </button>
                    <a
                        href="{{ route('reports.trial-balance-comparative') }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500"
                    >
                        <span>Clear</span>
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold w-28">Code</th>
                            <th class="px-3 py-2.5 font-semibold min-w-[200px]">Account Title</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Open DR</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Open CR</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Period DR</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Period CR</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Close DR</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Close CR</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($report['rows'] as $row)
                            @php
                                $pad = max(0, ((int) $row['level'] - 1) * 14);
                            @endphp
                            <tr class="{{ $row['is_header'] ? 'bg-slate-50/70 dark:bg-slate-800/30 font-semibold' : '' }}">
                                <td class="px-3 py-2 tabular-nums text-slate-500 dark:text-slate-400">{{ $row['account_code'] }}</td>
                                <td class="px-3 py-2 text-slate-900 dark:text-slate-100" style="padding-left: {{ 12 + $pad }}px;">
                                    {{ $row['account_title'] }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['opening_dr'] > 0 ? number_format((float) $row['opening_dr'], 2) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['opening_cr'] > 0 ? number_format((float) $row['opening_cr'], 2) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['period_dr'] > 0 ? number_format((float) $row['period_dr'], 2) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['period_cr'] > 0 ? number_format((float) $row['period_cr'], 2) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ $row['closing_dr'] > 0 ? number_format((float) $row['closing_dr'], 2) : '-' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ $row['closing_cr'] > 0 ? number_format((float) $row['closing_cr'], 2) : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">Nothing here yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-100 dark:bg-slate-800 border-t-2 border-slate-300 dark:border-slate-700 font-bold">
                        <tr>
                            <td colspan="2" class="px-3 py-2.5 text-slate-900 dark:text-slate-100">Grand Total</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['totals']['opening_dr'], 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['totals']['opening_cr'], 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['totals']['period_dr'], 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['totals']['period_cr'], 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['totals']['closing_dr'], 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['totals']['closing_cr'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
