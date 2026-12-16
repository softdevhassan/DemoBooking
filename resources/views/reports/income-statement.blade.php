@extends('layouts.dashboard')

@section('title', 'Income Statement')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Income Statement</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Profit and loss summary from {{ \Carbon\Carbon::parse($report['from_date'])->format('d M Y') }} to {{ \Carbon\Carbon::parse($report['to_date'])->format('d M Y') }}.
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
                    onclick="window.openCurrentPrintModal('Income Statement')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('reports.income-statement') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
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
                            name="include_paid_parties"
                            value="1"
                            @checked($report['include_paid_parties'])
                            class="rounded border-slate-300 dark:border-slate-600"
                        />
                        <span>Include Party Collections</span>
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
                        href="{{ route('reports.income-statement') }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500"
                    >
                        <span>Clear</span>
                    </a>
                </div>
            </div>
        </form>

        {{-- Summary KPIs --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Revenue</div>
                <div class="text-xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">
                    PKR {{ number_format((float) $report['total_revenue'], 2) }}
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Expenses</div>
                <div class="text-xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">
                    PKR {{ number_format((float) $report['total_expenses'], 2) }}
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $report['is_profit'] ? 'Net Profit' : 'Net Loss' }}</div>
                <div class="text-xl font-bold mt-1 tabular-nums {{ $report['is_profit'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                    PKR {{ number_format(abs((float) $report['net_profit']), 2) }}
                </div>
            </div>
        </div>

        {{-- Revenue Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Revenue</h2>
                <span class="text-xs font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">PKR {{ number_format((float) $report['total_revenue'], 2) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold w-40">Code</th>
                            <th class="px-4 py-2.5 font-semibold">Account Title</th>
                            <th class="px-4 py-2.5 font-semibold text-right w-48">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($report['revenue_rows'] as $row)
                            <tr>
                                <td class="px-4 py-2 tabular-nums text-slate-500 dark:text-slate-400">{{ $row['account_code'] }}</td>
                                <td class="px-4 py-2 text-slate-800 dark:text-slate-200">{{ $row['account_title'] }}</td>
                                <td class="px-4 py-2 text-right tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ number_format((float) $row['amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">Nothing here yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Expenses Tables --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Main Expenses</h2>
                    <span class="text-xs font-semibold tabular-nums text-rose-600 dark:text-rose-400">PKR {{ number_format((float) $report['total_main_expenses'], 2) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold w-32">Code</th>
                                <th class="px-4 py-2.5 font-semibold">Account Title</th>
                                <th class="px-4 py-2.5 font-semibold text-right w-36">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse($report['main_expense_rows'] as $row)
                                <tr>
                                    <td class="px-4 py-2 tabular-nums text-slate-500 dark:text-slate-400">{{ $row['account_code'] }}</td>
                                    <td class="px-4 py-2 text-slate-800 dark:text-slate-200">{{ $row['account_title'] }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ number_format((float) $row['amount'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">Nothing here yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Other Expenses</h2>
                    <span class="text-xs font-semibold tabular-nums text-rose-600 dark:text-rose-400">PKR {{ number_format((float) $report['total_other_expenses'], 2) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold w-32">Code</th>
                                <th class="px-4 py-2.5 font-semibold">Account Title</th>
                                <th class="px-4 py-2.5 font-semibold text-right w-36">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse($report['other_expense_rows'] as $row)
                                <tr>
                                    <td class="px-4 py-2 tabular-nums text-slate-500 dark:text-slate-400">{{ $row['account_code'] }}</td>
                                    <td class="px-4 py-2 text-slate-800 dark:text-slate-200">{{ $row['account_title'] }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ number_format((float) $row['amount'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">Nothing here yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
