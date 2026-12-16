@extends('layouts.print')

@section('title', "Account Ledger - {$account->account_title}")

@section('content')
    <x-brand.print-header title="Account Ledger" :number="$account->account_code" />

    <div class="grid grid-cols-4 gap-3 mb-4 p-3 rounded-lg border border-slate-300 bg-slate-50 text-xs">
        <div class="col-span-2">
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Account Title</div>
            <div class="font-bold text-slate-900 mt-0.5">{{ $account->account_code }} - {{ $account->account_title }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Period</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $fromDate ?: 'Start' }} to {{ $toDate ?: 'Today' }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Closing Balance</div>
            <div class="font-bold text-slate-900 mt-0.5 tabular-nums">
                {{ number_format(abs($closing_balance), 2) }} {{ $closing_balance < 0 ? 'CR' : 'DR' }}
            </div>
        </div>
    </div>

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-24">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-16">Type</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-28">Voucher #</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Description</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-24">Debit</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-24">Credit</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-28">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $running = (float) $starting_balance; @endphp
            <tr class="bg-slate-50 font-semibold">
                <td colspan="4" class="border border-slate-300 px-2 py-1.5">Balance B/F</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right">-</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right">-</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                    {{ number_format(abs($running), 2) }} {{ $running < 0 ? 'CR' : 'DR' }}
                </td>
            </tr>
            @forelse($entries as $entry)
                @php
                    $running += (float) $entry->debit_amount - (float) $entry->credit_amount;
                @endphp
                <tr>
                    <td class="border border-slate-300 px-2 py-1.5 tabular-nums">{{ $entry->transaction_date?->format('d M Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $entry->transaction_type }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 font-mono text-[11px]">{{ $entry->voucher?->voucher_no ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $entry->description ?: ($entry->voucher?->narration ?: '-') }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                        {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                        {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums font-semibold">
                        {{ number_format(abs($running), 2) }} {{ $running < 0 ? 'CR' : 'DR' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="border border-slate-300 px-2 py-6 text-center text-slate-500">No ledger entries found for the selected period.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="4" class="border border-slate-300 px-2 py-2 text-right">Period Totals &amp; Closing Balance</td>
                <td class="border border-slate-300 px-2 py-2 text-right tabular-nums">{{ number_format($period_debit, 2) }}</td>
                <td class="border border-slate-300 px-2 py-2 text-right tabular-nums">{{ number_format($period_credit, 2) }}</td>
                <td class="border border-slate-300 px-2 py-2 text-right tabular-nums">
                    {{ number_format(abs($closing_balance), 2) }} {{ $closing_balance < 0 ? 'CR' : 'DR' }}
                </td>
            </tr>
        </tfoot>
    </table>
@endsection
