@extends('layouts.print')

@section('title', "Voucher {$voucher->voucher_no}")

@section('content')
    @php
        $typeNames = [
            'JV' => 'Journal Voucher',
            'CV' => 'Credit / Receipt Voucher',
            'DV' => 'Debit / Payment Voucher',
            'CB' => 'Cash Book Voucher',
            'PC' => 'Petty Cash Voucher',
        ];
        $title = $typeNames[$voucher->voucher_type] ?? 'Accounting Voucher';
    @endphp

    <x-brand.print-header :title="$title" :number="$voucher->voucher_no" />

    <div class="grid grid-cols-4 gap-3 mb-4 p-3 rounded-lg border border-slate-300 bg-slate-50 text-xs">
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Date</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $voucher->voucher_date?->format('d M Y') }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Type</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $voucher->voucher_type }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Bank / Cash Account</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $voucher->bankAccount?->account_title ?? '-' }}</div>
        </div>
        <div>
            <div class="text-[10px] uppercase text-slate-500 font-semibold">Cheque #</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $voucher->cheque_no ?: '-' }}</div>
        </div>
        @if($voucher->narration)
            <div class="col-span-4 pt-2 border-t border-slate-200">
                <span class="text-[10px] uppercase text-slate-500 font-semibold">Narration:</span>
                <span class="text-slate-900 ml-1">{{ $voucher->narration }}</span>
            </div>
        @endif
    </div>

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2.5 py-2 font-semibold w-28">Code</th>
                <th class="border border-slate-300 px-2.5 py-2 font-semibold">Account Title</th>
                <th class="border border-slate-300 px-2.5 py-2 font-semibold">Description</th>
                <th class="border border-slate-300 px-2.5 py-2 font-semibold text-right w-28">Debit</th>
                <th class="border border-slate-300 px-2.5 py-2 font-semibold text-right w-28">Credit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($voucher->entries as $entry)
                <tr>
                    <td class="border border-slate-300 px-2.5 py-1.5 font-mono text-[11px]">{{ $entry->account?->account_code }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 font-medium">{{ $entry->account?->account_title }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-slate-700">{{ $entry->description ?: '-' }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">
                        {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                    </td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">
                        {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="3" class="border border-slate-300 px-2.5 py-2 text-right">Total</td>
                <td class="border border-slate-300 px-2.5 py-2 text-right tabular-nums">{{ number_format((float) $voucher->total_debit, 2) }}</td>
                <td class="border border-slate-300 px-2.5 py-2 text-right tabular-nums">{{ number_format((float) $voucher->total_credit, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="grid grid-cols-3 gap-8 mt-14 pt-4 text-xs text-center text-slate-700">
        <div class="border-t border-slate-400 pt-1.5">Prepared By</div>
        <div class="border-t border-slate-400 pt-1.5">Checked By</div>
        <div class="border-t border-slate-400 pt-1.5">Approved By</div>
    </div>
@endsection
