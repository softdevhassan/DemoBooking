@extends('layouts.print')

@section('title', 'SRB Tax Invoice ' . $invoice->invoice_no)

@section('content')
    <x-brand.print-header title="SALES TAX INVOICE (SRB)" :number="$invoice->invoice_no" />

    <div class="grid grid-cols-2 gap-4 mb-5 text-xs">
        <div class="rounded-lg border border-slate-300 p-3 space-y-1">
            <div class="font-bold text-slate-900 uppercase tracking-wide text-[11px] mb-1">Service Provider (Supplier)</div>
            <div class="font-semibold text-sm">{{ $settings->company_name ?: $brand['full_name'] }}</div>
            @if($settings->company_address)
                <div class="text-slate-600">{{ $settings->company_address }}</div>
            @endif
            @if($settings->company_phone)
                <div class="text-slate-600">Tel: {{ $settings->company_phone }}</div>
            @endif
            <div class="pt-1 flex flex-wrap gap-4">
                <span><strong>SNTN / SRB #:</strong> {{ $settings->srb_registration_no ?: '-' }}</span>
                <span><strong>NTN #:</strong> {{ $settings->ntn_no ?: '-' }}</span>
            </div>
        </div>

        <div class="rounded-lg border border-slate-300 p-3 space-y-1">
            <div class="font-bold text-slate-900 uppercase tracking-wide text-[11px] mb-1">Recipient (Party)</div>
            <div class="font-semibold text-sm">{{ $invoice->partyAccount?->account_title ?? '-' }}</div>
            @if($invoice->partyAccount?->address)
                <div class="text-slate-600">{{ $invoice->partyAccount->address }}</div>
            @endif
            <div class="pt-1 flex flex-wrap gap-4">
                <span><strong>SNTN / S.Tax #:</strong> {{ $invoice->partyAccount?->s_tax_no ?: '-' }}</span>
                <span><strong>NTN #:</strong> {{ $invoice->partyAccount?->ntn_no ?: '-' }}</span>
            </div>
            <div class="pt-1 flex flex-wrap gap-4 border-t border-slate-200 mt-1">
                <span><strong>Date:</strong> {{ $invoice->invoice_date?->format('d M Y') }}</span>
                <span><strong>Ref #:</strong> {{ $invoice->reference_no ?: '-' }}</span>
                @if($invoice->voucher)
                    <span><strong>JV #:</strong> {{ $invoice->voucher->voucher_no }}</span>
                @endif
            </div>
        </div>
    </div>

    <table class="w-full text-xs border-collapse border border-slate-300 mb-5">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-3 py-2 font-semibold">Description of Services</th>
                <th class="border border-slate-300 px-3 py-2 font-semibold text-right">Value Excl. Tax</th>
                <th class="border border-slate-300 px-3 py-2 font-semibold text-right">SRB Rate</th>
                <th class="border border-slate-300 px-3 py-2 font-semibold text-right">SRB Sales Tax</th>
                <th class="border border-slate-300 px-3 py-2 font-semibold text-right">Value Incl. Tax</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border border-slate-300 px-3 py-3">
                    <div class="font-semibold">{{ $invoice->description }}</div>
                    @if($invoice->narration)
                        <div class="text-slate-600 mt-1">{{ $invoice->narration }}</div>
                    @endif
                </td>
                <td class="border border-slate-300 px-3 py-3 text-right tabular-nums">{{ number_format((float) $invoice->bill_amount, 2) }}</td>
                <td class="border border-slate-300 px-3 py-3 text-right tabular-nums">{{ number_format((float) $invoice->tax_rate, 2) }}%</td>
                <td class="border border-slate-300 px-3 py-3 text-right tabular-nums">{{ number_format((float) $invoice->tax_amount, 2) }}</td>
                <td class="border border-slate-300 px-3 py-3 text-right tabular-nums font-semibold">{{ number_format((float) $invoice->invoice_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-6 items-start mb-8">
        <div class="rounded-lg border border-slate-300 p-3 text-xs">
            <div class="text-slate-500 font-medium mb-1">Amount in Words (Net Receivable):</div>
            <div class="font-semibold text-slate-900">{{ $amountInWords }}</div>
        </div>

        <table class="w-full text-xs border-collapse border border-slate-300">
            <tbody>
                <tr>
                    <td class="border border-slate-300 px-3 py-1.5 font-medium">Value Excluding SRB Tax</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums">{{ number_format((float) $invoice->bill_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="border border-slate-300 px-3 py-1.5 font-medium">Add: SRB Sales Tax ({{ number_format((float) $invoice->tax_rate, 2) }}%)</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums">{{ number_format((float) $invoice->tax_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="border border-slate-300 px-3 py-1.5 font-semibold bg-slate-50">Total Invoice Amount</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums font-semibold bg-slate-50">{{ number_format((float) $invoice->invoice_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="border border-slate-300 px-3 py-1.5 font-medium">Less: SRB Withholding ({{ number_format((float) $invoice->withholding_tax_rate, 2) }}% of Tax)</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums">- {{ number_format((float) $invoice->withholding_tax_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="border border-slate-300 px-3 py-2 font-bold text-sm bg-slate-100">Net Receivable Amount</td>
                    <td class="border border-slate-300 px-3 py-2 text-right tabular-nums font-bold text-sm bg-slate-100">PKR {{ number_format((float) $invoice->total_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-2 gap-12 pt-10 text-xs">
        <div class="border-t border-slate-400 pt-1.5 text-center font-medium">Prepared By</div>
        <div class="border-t border-slate-400 pt-1.5 text-center font-medium">Authorized Signature &amp; Stamp</div>
    </div>
@endsection
