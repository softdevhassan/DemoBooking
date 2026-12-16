@extends('layouts.print')

@section('title', 'Settlement Receipt ' . $voucher->voucher_no)

@section('content')
    <x-brand.print-header title="PARTY SETTLEMENT RECEIPT (CV)" :number="$voucher->voucher_no" />

    <div class="grid grid-cols-2 gap-4 mb-5 text-xs">
        <div class="rounded-lg border border-slate-300 p-3 space-y-1">
            <div><span class="text-slate-500">Received From (Party):</span> <strong>{{ $breakdown['party']?->account_title ?? '-' }}</strong></div>
            <div><span class="text-slate-500">Account Code:</span> {{ $breakdown['party']?->account_code ?? '-' }}</div>
            <div><span class="text-slate-500">Current Ledger Balance:</span> <strong class="tabular-nums">PKR {{ number_format((float) $breakdown['party_remaining_balance'], 2) }}</strong></div>
        </div>
        <div class="rounded-lg border border-slate-300 p-3 space-y-1 text-right">
            <div><span class="text-slate-500">Receipt Date:</span> <strong>{{ $voucher->voucher_date?->format('d M Y') }}</strong></div>
            <div><span class="text-slate-500">Bank / Cash Account:</span> <strong>{{ $breakdown['bank']?->account_title ?? '-' }}</strong></div>
            <div><span class="text-slate-500">Cheque #:</span> <strong>{{ $voucher->cheque_no ?: '-' }}</strong></div>
        </div>
    </div>

    <table class="w-full text-xs border-collapse border border-slate-300 mb-5">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-3 py-2 font-semibold">Settlement Component</th>
                <th class="border border-slate-300 px-3 py-2 font-semibold text-right">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border border-slate-300 px-3 py-2 font-medium">Gross Bill / Settlement Amount Credited to Party</td>
                <td class="border border-slate-300 px-3 py-2 text-right tabular-nums font-semibold">{{ number_format((float) $breakdown['gross_amount'], 2) }}</td>
            </tr>
            <tr>
                <td class="border border-slate-300 px-3 py-2">Less: SRB Sales Tax Withheld</td>
                <td class="border border-slate-300 px-3 py-2 text-right tabular-nums">- {{ number_format((float) $breakdown['srb_amount'], 2) }}</td>
            </tr>
            <tr>
                <td class="border border-slate-300 px-3 py-2">Less: Income Tax Withholding (WHT)</td>
                <td class="border border-slate-300 px-3 py-2 text-right tabular-nums">- {{ number_format((float) $breakdown['wht_amount'], 2) }}</td>
            </tr>
            <tr class="bg-slate-100 font-bold text-sm">
                <td class="border border-slate-300 px-3 py-2">Net Cheque / Cash Received</td>
                <td class="border border-slate-300 px-3 py-2 text-right tabular-nums">PKR {{ number_format((float) $breakdown['net_cheque'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="rounded-lg border border-slate-300 p-3 text-xs mb-5">
        <div><span class="text-slate-500">Net Amount in Words:</span> <strong class="ml-1">{{ $breakdown['amount_in_words'] }}</strong></div>
        @if($voucher->narration)
            <div class="mt-1.5 pt-1.5 border-t border-slate-200"><span class="text-slate-500">Narration:</span> {{ $voucher->narration }}</div>
        @endif
    </div>

    <div class="grid grid-cols-2 gap-12 pt-10 text-xs">
        <div class="border-t border-slate-400 pt-1.5 text-center font-medium">Prepared By ({{ $voucher->updater?->name ?? 'System' }})</div>
        <div class="border-t border-slate-400 pt-1.5 text-center font-medium">Authorized Signature</div>
    </div>
@endsection
