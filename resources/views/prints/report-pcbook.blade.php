@extends('layouts.print')

@section('title', "{$bookTitle} - {$date}")

@section('content')
    <x-brand.print-header :title="$bookTitle" :number="$bookCode" />

    <div class="grid grid-cols-4 gap-3 mb-4 p-3 rounded-lg border border-slate-300 bg-slate-50 text-xs">
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Date</div>
            <div class="font-bold text-slate-900 mt-0.5">{{ \Illuminate\Support\Carbon::parse($date)->format('d M Y') }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Account</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $account->account_code }} - {{ $account->account_title }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Opening Balance</div>
            <div class="font-semibold text-slate-900 mt-0.5 tabular-nums">{{ number_format((float) $opening_balance, 2) }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Closing Balance</div>
            <div class="font-bold text-slate-900 mt-0.5 tabular-nums">{{ number_format((float) $closing_balance, 2) }}</div>
        </div>
    </div>

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-28">Voucher #</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Contra Account</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Description</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-24">Receipt (DR)</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-24">Payment (CR)</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-28">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $running = (float) $opening_balance; @endphp
            <tr class="bg-slate-50 font-semibold">
                <td colspan="3" class="border border-slate-300 px-2 py-1.5">Opening Balance</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right">-</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right">-</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($running, 2) }}</td>
            </tr>
            @forelse($entries as $entry)
                @php
                    $running += (float) $entry->debit_amount - (float) $entry->credit_amount;
                    $contra = $entry->voucher?->entries?->firstWhere('account_id', '!=', $account->id)?->account;
                @endphp
                <tr>
                    <td class="border border-slate-300 px-2 py-1.5 font-mono text-[11px]">{{ $entry->voucher?->voucher_no ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $contra ? "{$contra->account_code} - {$contra->account_title}" : '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $entry->description ?: ($entry->voucher?->narration ?: '-') }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                        {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                        {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums font-semibold">
                        {{ number_format($running, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="border border-slate-300 px-2 py-6 text-center text-slate-500">No transactions recorded for this date.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="3" class="border border-slate-300 px-2 py-2 text-right">Day Totals &amp; Closing Balance</td>
                <td class="border border-slate-300 px-2 py-2 text-right tabular-nums">{{ number_format((float) $total_receipts, 2) }}</td>
                <td class="border border-slate-300 px-2 py-2 text-right tabular-nums">{{ number_format((float) $total_payments, 2) }}</td>
                <td class="border border-slate-300 px-2 py-2 text-right tabular-nums">{{ number_format((float) $closing_balance, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="grid grid-cols-3 gap-8 mt-14 pt-4 text-xs text-center text-slate-700">
        <div class="border-t border-slate-400 pt-1.5">Cashier</div>
        <div class="border-t border-slate-400 pt-1.5">Accountant</div>
        <div class="border-t border-slate-400 pt-1.5">Manager</div>
    </div>
@endsection
