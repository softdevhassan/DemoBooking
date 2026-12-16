@extends('layouts.dashboard')

@section('title', 'Settlement ' . $voucher->voucher_no)

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('settlements.index') }}" class="text-xs text-slate-500 hover:text-accent-500 inline-flex items-center gap-1">
                        <i class="ri-arrow-left-line"></i>
                        <span>Party Settlements</span>
                    </a>
                    <span class="text-slate-300">/</span>
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $voucher->voucher_no }}</span>
                </div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">Settlement Voucher {{ $voucher->voucher_no }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('settlements.print', $voucher->voucher_no) }}', 'Settlement {{ $voucher->voucher_no }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print Receipt</span>
                </button>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] text-slate-500">Gross Settled</div>
                <div class="text-lg font-bold text-slate-900 dark:text-slate-100 tabular-nums mt-1">{{ number_format((float) $breakdown['gross_amount'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] text-slate-500">SRB Sales Tax Withheld</div>
                <div class="text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums mt-1">{{ number_format((float) $breakdown['srb_amount'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] text-slate-500">Income Tax WHT</div>
                <div class="text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums mt-1">{{ number_format((float) $breakdown['wht_amount'], 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] text-slate-500">Net Cheque Received</div>
                <div class="text-lg font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-1">{{ number_format((float) $breakdown['net_cheque'], 2) }}</div>
            </div>
        </div>

        {{-- Details Card --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
                <div class="text-slate-500 mb-0.5">Party Account</div>
                <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $breakdown['party']?->account_title ?? '-' }}</div>
                <div class="text-slate-500 mt-0.5">Remaining Balance: <span class="font-semibold tabular-nums">{{ number_format((float) $breakdown['party_remaining_balance'], 2) }}</span></div>
            </div>
            <div>
                <div class="text-slate-500 mb-0.5">Receiving Bank / Cash</div>
                <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $breakdown['bank']?->account_title ?? '-' }}</div>
                <div class="text-slate-500 mt-0.5">Cheque #: <span class="font-semibold">{{ $voucher->cheque_no ?: '-' }}</span></div>
            </div>
            <div>
                <div class="text-slate-500 mb-0.5">Voucher Date</div>
                <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $voucher->voucher_date?->format('d M Y') }}</div>
                <div class="text-slate-500 mt-0.5">Posted By: {{ $voucher->updater?->name ?? 'System' }}</div>
            </div>
            @if($voucher->narration)
                <div class="sm:col-span-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <div class="text-slate-500 mb-0.5">Narration</div>
                    <div class="text-slate-800 dark:text-slate-200">{{ $voucher->narration }}</div>
                </div>
            @endif
        </div>

        {{-- Ledger Entries Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 font-semibold text-xs text-slate-700 dark:text-slate-200">
                Posted Ledger Entries
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-3.5 py-2.5 font-semibold">Account Code</th>
                            <th class="px-3.5 py-2.5 font-semibold">Account Title</th>
                            <th class="px-3.5 py-2.5 font-semibold">Description</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">Debit</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($voucher->entries as $entry)
                            <tr>
                                <td class="px-3.5 py-2.5 tabular-nums text-slate-500">{{ $entry->account?->account_code ?? '-' }}</td>
                                <td class="px-3.5 py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ $entry->account?->account_title ?? '-' }}</td>
                                <td class="px-3.5 py-2.5 text-slate-600 dark:text-slate-300">{{ $entry->description }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums">{{ number_format((float) $entry->debit_amount, 2) }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums">{{ number_format((float) $entry->credit_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 font-bold">
                        <tr>
                            <td colspan="3" class="px-3.5 py-2.5 text-right">Totals</td>
                            <td class="px-3.5 py-2.5 text-right tabular-nums">{{ number_format((float) $voucher->total_debit, 2) }}</td>
                            <td class="px-3.5 py-2.5 text-right tabular-nums">{{ number_format((float) $voucher->total_credit, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
