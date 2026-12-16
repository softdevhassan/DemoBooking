@extends('layouts.print')

@section('title', $title ?? 'Vouchers Report')

@section('content')
    @if(!empty($isLedgerMode))
        <x-brand.print-header
            :title="$title ?? 'Cash Ledger Report'"
            :number="\Carbon\Carbon::parse($filters['from_date'])->format('d M Y') . ' - ' . \Carbon\Carbon::parse($filters['to_date'])->format('d M Y')"
        />

        <div class="grid grid-cols-4 gap-2 mb-4 text-xs">
            <div class="border border-slate-300 rounded px-2.5 py-1.5">
                <div class="text-slate-500 text-[10px]">Opening Balance</div>
                <div class="font-bold tabular-nums">{{ number_format((float) ($summary['opening_balance'] ?? 0), 2) }}</div>
            </div>
            <div class="border border-slate-300 rounded px-2.5 py-1.5">
                <div class="text-slate-500 text-[10px]">Period Debit (In)</div>
                <div class="font-bold tabular-nums">{{ number_format((float) ($summary['period_debit'] ?? 0), 2) }}</div>
            </div>
            <div class="border border-slate-300 rounded px-2.5 py-1.5">
                <div class="text-slate-500 text-[10px]">Period Credit (Out)</div>
                <div class="font-bold tabular-nums">{{ number_format((float) ($summary['period_credit'] ?? 0), 2) }}</div>
            </div>
            <div class="border border-slate-300 rounded px-2.5 py-1.5" style="background-color: var(--accent-soft);">
                <div class="text-slate-600 text-[10px]">Closing Balance</div>
                <div class="font-bold tabular-nums">{{ number_format((float) ($summary['closing_balance'] ?? 0), 2) }}</div>
            </div>
        </div>

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Voucher / Ref</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Account</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Description</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Debit (In)</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Credit (Out)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $entry->transaction_date?->format('d M Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1 font-medium">{{ $entry->voucher?->voucher_no ?? $entry->transaction_type }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $entry->account?->account_title ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $entry->description ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No entries found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <x-brand.print-header
            title="Vouchers Report"
            :number="number_format((int) ($summary['count'] ?? $items->count())) . ' Vouchers'"
        />

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Voucher #</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Type</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Narration</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Total Debit</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Total Credit</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $v)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1 font-semibold">{{ $v->voucher_no }}</td>
                        <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $v->voucher_date?->format('d M Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $v->voucher_type }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $v->narration ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $v->total_debit, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $v->total_credit, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No vouchers found.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-bold">
                    <td colspan="4" class="border border-slate-300 px-2 py-1.5">Total ({{ number_format((int) ($summary['count'] ?? 0)) }} vouchers)</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['total_debit'] ?? 0), 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['total_credit'] ?? 0), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @endif
@endsection
