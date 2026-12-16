@extends('layouts.dashboard')

@section('title', 'General Ledger')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">General Ledger</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">View Balance B/F, running DR/CR transactions, and voucher references.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('accounts.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-node-tree text-sm"></i>
                    <span>Chart of Accounts</span>
                </a>
                @if($ledger !== null && $ledger['account'] !== null)
                    <button
                        type="button"
                        onclick="window.openCurrentPrintModal('Account Ledger - {{ $ledger['account']->account_title }}')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print Ledger</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('ledger.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Account</label>
                    <select name="account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" @selected($accountId === $acc->id)>
                                {{ $acc->account_code }} - {{ $acc->account_title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ $fromDate }}"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        value="{{ $toDate }}"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div class="lg:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-search-line text-sm"></i>
                        <span>Load Ledger</span>
                    </button>
                    @if($accountId !== null)
                        <a
                            href="{{ route('ledger.index') }}"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500"
                        >
                            <span>Clear</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if($ledger !== null)
            {{-- Summary KPIs --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Balance B/F</div>
                    <div class="text-lg font-bold tabular-nums text-slate-900 dark:text-slate-100 mt-1">
                        {{ number_format(abs($ledger['balance_bf']), 2) }}
                        <span class="text-xs font-normal text-slate-400">{{ $ledger['balance_bf'] < 0 ? 'CR' : 'DR' }}</span>
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Period Debit</div>
                    <div class="text-lg font-bold tabular-nums text-emerald-600 dark:text-emerald-400 mt-1">
                        {{ number_format($ledger['period_debit'], 2) }}
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Period Credit</div>
                    <div class="text-lg font-bold tabular-nums text-rose-600 dark:text-rose-400 mt-1">
                        {{ number_format($ledger['period_credit'], 2) }}
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Closing Balance</div>
                    <div class="text-lg font-bold tabular-nums text-accent-600 dark:text-accent-400 mt-1">
                        {{ number_format(abs($ledger['closing_balance']), 2) }}
                        <span class="text-xs font-normal text-slate-400">{{ $ledger['closing_balance'] < 0 ? 'CR' : 'DR' }}</span>
                    </div>
                </div>
            </div>

            {{-- Ledger Table --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                @if($accountId === null)<th class="px-4 py-3 font-semibold">Account</th>@endif
                                <th class="px-4 py-3 font-semibold">Type</th>
                                <th class="px-4 py-3 font-semibold">Voucher #</th>
                                <th class="px-4 py-3 font-semibold">Description</th>
                                <th class="px-4 py-3 font-semibold text-right">Debit</th>
                                <th class="px-4 py-3 font-semibold text-right">Credit</th>
                                <th class="px-4 py-3 font-semibold text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @php $running = (float) $ledger['starting_balance']; @endphp
                            <tr class="bg-slate-50/50 dark:bg-slate-800/30 font-semibold">
                                <td colspan="{{ $accountId === null ? 5 : 4 }}" class="px-4 py-2.5 text-slate-600 dark:text-slate-300">
                                    {{ $ledger['entries']->currentPage() > 1 ? 'Balance Brought Forward (Page)' : 'Balance B/F' }}
                                </td>
                                <td class="px-4 py-2.5 text-right">-</td>
                                <td class="px-4 py-2.5 text-right">-</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-900 dark:text-slate-100">
                                    {{ number_format(abs($running), 2) }}
                                    <span class="text-[10px] font-normal text-slate-400">{{ $running < 0 ? 'CR' : 'DR' }}</span>
                                </td>
                            </tr>
                            @forelse($ledger['entries'] as $entry)
                                @php
                                    $running += (float) $entry->debit_amount - (float) $entry->credit_amount;
                                    $srb = $entry->voucher_id ? $ledger['srb_by_voucher']->get($entry->voucher_id) : null;
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-2.5 tabular-nums whitespace-nowrap text-slate-700 dark:text-slate-300">
                                        {{ $entry->transaction_date?->format('d M Y') }}
                                    </td>
                                    @if($accountId === null)
                                        <td class="px-4 py-2.5 text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $entry->account?->account_code }} - {{ $entry->account?->account_title }}</td>
                                    @endif
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                                            {{ $entry->transaction_type }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono whitespace-nowrap">
                                        @if($entry->voucher)
                                            <a href="{{ route('vouchers.show', $entry->voucher->voucher_no) }}" class="font-semibold text-accent-600 dark:text-accent-400 hover:underline">
                                                {{ $entry->voucher->voucher_no }}
                                            </a>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                        @if($srb)
                                            <span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">
                                                SRB #{{ $srb->invoice_no ?? $srb->id }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">
                                        {{ $entry->description ?: ($entry->voucher?->narration ?: '-') }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-emerald-600 dark:text-emerald-400">
                                        {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-600 dark:text-rose-400">
                                        {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                        {{ number_format(abs($running), 2) }}
                                        <span class="text-[10px] font-normal text-slate-400">{{ $running < 0 ? 'CR' : 'DR' }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $accountId === null ? 8 : 7 }}" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                        No ledger entries found for the selected period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 font-bold">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-right text-slate-700 dark:text-slate-200">Period Totals &amp; Closing Balance</td>
                                <td class="px-4 py-3 text-right tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($ledger['period_debit'], 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($ledger['period_credit'], 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-accent-600 dark:text-accent-400">
                                    {{ number_format(abs($ledger['closing_balance']), 2) }}
                                    <span class="text-[10px] font-normal text-slate-400">{{ $ledger['closing_balance'] < 0 ? 'CR' : 'DR' }}</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($ledger['entries']->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                        {{ $ledger['entries']->links() }}
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-10 text-center">
                <i class="ri-book-open-line text-3xl text-slate-400"></i>
                <p class="text-sm font-medium text-slate-700 dark:text-slate-200 mt-2">Select an account above to view its ledger</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Filter by date range to inspect Balance B/F, debits, credits, and running balance.</p>
            </div>
        @endif
    </div>
@endsection
