@extends('layouts.print')

@section('title', 'City-Wise Party Bill ' . $bill->bill_no)

@section('content')
    <x-brand.print-header :title="($bill->invoice_title ?: 'CITY-WISE FREIGHT BILL') . ' / شہر وار کرایہ بل'" :number="$bill->bill_no" />

    <div class="grid grid-cols-2 gap-4 mb-4 text-xs">
        <div class="rounded-lg border border-slate-300 p-3 space-y-1">
            <div><span class="text-slate-500">Party / پارٹی:</span> <strong>{{ $bill->party?->account_title ?? '-' }}</strong></div>
            <div><span class="text-slate-500">Account Code:</span> {{ $bill->party?->account_code ?? '-' }}</div>
        </div>
        <div class="rounded-lg border border-slate-300 p-3 space-y-1 text-right">
            <div><span class="text-slate-500">Bill Date:</span> <strong>{{ $bill->bill_date?->format('d M Y') }}</strong></div>
            <div>
                <span class="text-slate-500">Period:</span>
                <strong>
                    @if($bill->billing_mode === 'monthly' && $bill->billing_month)
                        {{ $bill->billing_month }}
                    @elseif($bill->period_start || $bill->period_end)
                        {{ $bill->period_start?->format('d M Y') }} - {{ $bill->period_end?->format('d M Y') }}
                    @else
                        -
                    @endif
                </strong>
            </div>
        </div>
    </div>

    {{-- City Summary Table --}}
    <table class="w-full text-xs border-collapse border border-slate-300 mb-5">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2.5 py-1.5 font-semibold">City / شہر</th>
                <th class="border border-slate-300 px-2.5 py-1.5 font-semibold text-right">Bilties</th>
                <th class="border border-slate-300 px-2.5 py-1.5 font-semibold text-right">Total Qty</th>
                <th class="border border-slate-300 px-2.5 py-1.5 font-semibold text-right">Total Weight</th>
                <th class="border border-slate-300 px-2.5 py-1.5 font-semibold text-right">Freight</th>
                @if($bill->has_home_delivery)
                    <th class="border border-slate-300 px-2.5 py-1.5 font-semibold text-right">Home Del.</th>
                @endif
                <th class="border border-slate-300 px-2.5 py-1.5 font-semibold text-right">City Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cityGroups as $cg)
                <tr>
                    <td class="border border-slate-300 px-2.5 py-1.5 font-semibold">{{ $cg['city_name'] }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ $cg['count'] }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format($cg['qty'], 0) }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format($cg['weight'], 2) }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format($cg['freight'], 2) }}</td>
                    @if($bill->has_home_delivery)
                        <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format($cg['home_delivery'], 2) }}</td>
                    @endif
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums font-semibold">{{ number_format($cg['total'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="bg-slate-50 font-bold">
            <tr>
                <td class="border border-slate-300 px-2.5 py-1.5">Sub Total</td>
                <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ $bill->bilties_count }}</td>
                <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->total_qty, 0) }}</td>
                <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->total_weight, 2) }}</td>
                <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->sub_total - (float) $bill->total_home_delivery, 2) }}</td>
                @if($bill->has_home_delivery)
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->total_home_delivery, 2) }}</td>
                @endif
                <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->sub_total, 2) }}</td>
            </tr>
            @if((float) $bill->srb_amount > 0)
                <tr>
                    <td colspan="{{ $bill->has_home_delivery ? 6 : 5 }}" class="border border-slate-300 px-2.5 py-1.5 text-right font-medium">SRB Tax ({{ number_format((float) $bill->srb_percentage, 2) }}%)</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->srb_amount, 2) }}</td>
                </tr>
            @endif
            <tr class="bg-slate-100 text-sm">
                <td colspan="{{ $bill->has_home_delivery ? 6 : 5 }}" class="border border-slate-300 px-2.5 py-2 text-right">Grand Total / میزان</td>
                <td class="border border-slate-300 px-2.5 py-2 text-right tabular-nums">PKR {{ number_format((float) $bill->grand_total, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="rounded-lg border border-slate-300 p-3 text-xs mb-6">
        <span class="text-slate-500">Amount in Words:</span>
        <strong class="ml-1">{{ $amountInWords }}</strong>
    </div>
@endsection
