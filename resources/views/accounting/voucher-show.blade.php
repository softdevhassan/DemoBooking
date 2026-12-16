@extends('layouts.dashboard')

@section('title', "Voucher {$voucher->voucher_no}")

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100">{{ $voucher->voucher_no }}</h1>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-accent-soft text-accent-600 dark:text-accent-400">
                        {{ $voucher->voucher_type }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Dated {{ $voucher->voucher_date?->format('d M Y') }}
                    @if($voucher->updater)
                        &middot; Updated by {{ $voucher->updater->name }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('vouchers.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-arrow-left-line text-sm"></i>
                    <span>Back</span>
                </a>
                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('vouchers.print', $voucher->voucher_no) }}', 'Voucher {{ $voucher->voucher_no }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print Voucher</span>
                </button>
                @if(in_array($voucher->voucher_type, ['JV', 'CV', 'DV'], true))
                    <a
                        href="{{ route('vouchers.edit', $voucher->voucher_no) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-edit-line text-sm"></i>
                        <span>Edit</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Summary Card --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Voucher Date</div>
                    <div class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{{ $voucher->voucher_date?->format('d M Y') }}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Bank / Cash Account</div>
                    <div class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ $voucher->bankAccount ? "{$voucher->bankAccount->account_code} - {$voucher->bankAccount->account_title}" : '-' }}
                    </div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Cheque #</div>
                    <div class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{{ $voucher->cheque_no ?: '-' }}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Total Amount</div>
                    <div class="font-bold text-sm tabular-nums text-accent-600 dark:text-accent-400 mt-0.5">{{ number_format((float) $voucher->total_debit, 2) }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-4 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Narration</div>
                    <div class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $voucher->narration ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- Entries Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Account Code</th>
                            <th class="px-4 py-3 font-semibold">Account Title</th>
                            <th class="px-4 py-3 font-semibold">Description</th>
                            <th class="px-4 py-3 font-semibold text-right">Debit</th>
                            <th class="px-4 py-3 font-semibold text-right">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach($voucher->entries as $entry)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                    {{ $entry->account?->account_code }}
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 dark:text-slate-100">
                                    <a href="{{ route('ledger.index', ['account_id' => $entry->account_id]) }}" class="hover:text-accent-500 hover:underline">
                                        {{ $entry->account?->account_title }}
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">
                                    {{ $entry->description ?: '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 font-bold">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-right text-slate-700 dark:text-slate-200">Total</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $voucher->total_debit, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $voucher->total_credit, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
