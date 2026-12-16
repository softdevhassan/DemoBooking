@extends('layouts.dashboard')

@section('title', 'Simple Trial Balance')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Simple Trial Balance</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Account balances as of {{ \Carbon\Carbon::parse($report['as_of_date'])->format('d M Y') }}.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium {{ $report['is_balanced'] ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800' }}">
                    <i class="{{ $report['is_balanced'] ? 'ri-check-line' : 'ri-close-line' }} text-sm"></i>
                    <span>{{ $report['is_balanced'] ? 'Balanced' : 'Diff: ' . number_format((float) $report['diff'], 2) }}</span>
                </span>
                <a
                    href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-download-2-line text-sm"></i>
                    <span>Export Excel</span>
                </a>
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Simple Trial Balance')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('reports.trial-balance-simple') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">As Of Date</label>
                    <input
                        type="date"
                        name="as_of_date"
                        value="{{ $report['as_of_date'] }}"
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
                        href="{{ route('reports.trial-balance-simple') }}"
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
                            <th class="px-4 py-2.5 font-semibold w-40">Code</th>
                            <th class="px-4 py-2.5 font-semibold">Account Title</th>
                            <th class="px-4 py-2.5 font-semibold text-right w-44">Debit</th>
                            <th class="px-4 py-2.5 font-semibold text-right w-44">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($report['rows'] as $row)
                            @php
                                $pad = max(0, ((int) $row['level'] - 1) * 16);
                            @endphp
                            <tr class="{{ $row['is_header'] ? 'bg-slate-50/70 dark:bg-slate-800/30 font-semibold' : '' }}">
                                <td class="px-4 py-2 tabular-nums text-slate-500 dark:text-slate-400">{{ $row['account_code'] }}</td>
                                <td class="px-4 py-2 text-slate-900 dark:text-slate-100" style="padding-left: {{ 16 + $pad }}px;">
                                    {{ $row['account_title'] }}
                                </td>
                                <td class="px-4 py-2 text-right tabular-nums text-slate-900 dark:text-slate-100">
                                    {{ $row['closing_dr'] > 0 ? number_format((float) $row['closing_dr'], 2) : '-' }}
                                </td>
                                <td class="px-4 py-2 text-right tabular-nums text-slate-900 dark:text-slate-100">
                                    {{ $row['closing_cr'] > 0 ? number_format((float) $row['closing_cr'], 2) : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">Nothing here yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-100 dark:bg-slate-800 border-t-2 border-slate-300 dark:border-slate-700 font-bold">
                        <tr>
                            <td colspan="2" class="px-4 py-2.5 text-slate-900 dark:text-slate-100">Grand Total</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['total_dr'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $report['total_cr'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
