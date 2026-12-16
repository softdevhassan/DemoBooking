@extends('layouts.print')

@section('title', 'Party Bill ' . $bill->bill_no)

@section('content')
    <x-brand.print-header :title="($bill->invoice_title ?: 'FREIGHT BILL') . ' / کرایہ بل'" :number="$bill->bill_no" />

    <div class="grid grid-cols-2 gap-4 mb-4 text-xs">
        <div class="rounded-lg border border-slate-300 p-3 space-y-1">
            <div><span class="text-slate-500">Party / پارٹی:</span> <strong class="text-slate-900">{{ $bill->party?->account_title ?? '-' }}</strong></div>
            <div><span class="text-slate-500">Account Code:</span> {{ $bill->party?->account_code ?? '-' }}</div>
            @if($bill->party?->ntn_no || $bill->party?->s_tax_no)
                <div>
                    @if($bill->party?->ntn_no) <span class="mr-3"><strong>NTN:</strong> {{ $bill->party->ntn_no }}</span> @endif
                    @if($bill->party?->s_tax_no) <span><strong>SNTN:</strong> {{ $bill->party->s_tax_no }}</span> @endif
                </div>
            @endif
        </div>
        <div class="rounded-lg border border-slate-300 p-3 space-y-1 text-right">
            <div><span class="text-slate-500">Bill Date / تاریخ:</span> <strong>{{ $bill->bill_date?->format('d M Y') }}</strong></div>
            <div>
                <span class="text-slate-500">Billing Period / مدت:</span>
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
            <div><span class="text-slate-500">Total Bilties / کل بلٹیاں:</span> <strong>{{ $bill->bilties_count }}</strong></div>
        </div>
    </div>

    @php $hdMap = is_array($bill->home_delivery_data) ? $bill->home_delivery_data : []; @endphp

    <table class="w-full text-[11px] border-collapse border border-slate-300 mb-4">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">#</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Bilty # / بلٹی</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">City / شہر</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Consignee / وصول کنندہ</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Items / تفصیل</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Qty</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Weight</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Freight</th>
                @if($bill->has_home_delivery)
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Home Del.</th>
                @endif
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bill->bilties as $idx => $b)
                @php
                    $qty = (float) $b->entries->sum('qty');
                    $weight = (float) $b->entries->sum('weight');
                    $freight = (float) $b->sub_total;
                    $hd = array_key_exists((string) $b->id, $hdMap) ? (float) $hdMap[(string) $b->id] : (float) $b->home_delivery;
                    $lineTotal = $freight + $hd;
                    $itemText = $b->entries->map(fn ($e): string => trim(($e->item?->name ?? 'Item').' x'.rtrim(rtrim(number_format((float) $e->qty, 2, '.', ''), '0'), '.')))->implode(', ');
                @endphp
                <tr>
                    <td class="border border-slate-300 px-2 py-1 text-slate-500">{{ $idx + 1 }}</td>
                    <td class="border border-slate-300 px-2 py-1 font-semibold">{{ $b->bilty_no }}</td>
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $b->bilty_date?->format('d-m-Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $b->city?->city_name ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $b->receiver?->name ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $itemText ?: '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format($qty, 0) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format($weight, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format($freight, 2) }}</td>
                    @if($bill->has_home_delivery)
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format($hd, 2) }}</td>
                    @endif
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-6 items-start mb-8 text-xs">
        <div class="space-y-2">
            <div class="rounded-lg border border-slate-300 p-3">
                <div class="text-slate-500 mb-1">Amount in Words:</div>
                <div class="font-semibold text-slate-900">{{ $amountInWords }}</div>
            </div>
            @if($bill->notes)
                <div class="rounded-lg border border-slate-300 p-3">
                    <div class="text-slate-500 mb-0.5">Notes:</div>
                    <div>{{ $bill->notes }}</div>
                </div>
            @endif
        </div>

        <table class="w-full text-xs border-collapse border border-slate-300">
            <tbody>
                <tr>
                    <td class="border border-slate-300 px-3 py-1.5 font-medium">Total Qty / Weight</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->total_qty, 0) }} / {{ number_format((float) $bill->total_weight, 2) }} kg</td>
                </tr>
                @if($bill->has_home_delivery)
                    <tr>
                        <td class="border border-slate-300 px-3 py-1.5 font-medium">Home Delivery Charges</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->total_home_delivery, 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="border border-slate-300 px-3 py-1.5 font-semibold">Sub Total / کل رقم</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums font-semibold">{{ number_format((float) $bill->sub_total, 2) }}</td>
                </tr>
                @if((float) $bill->srb_amount > 0)
                    <tr>
                        <td class="border border-slate-300 px-3 py-1.5 font-medium">Add: SRB Tax ({{ number_format((float) $bill->srb_percentage, 2) }}%)</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->srb_amount, 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="border border-slate-300 px-3 py-2 font-bold text-sm bg-slate-100">Grand Total / میزان</td>
                    <td class="border border-slate-300 px-3 py-2 text-right tabular-nums font-bold text-sm bg-slate-100">PKR {{ number_format((float) $bill->grand_total, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-2 gap-12 pt-8 text-xs">
        <div class="border-t border-slate-400 pt-1.5 text-center font-medium">Prepared By ({{ $bill->creator?->name ?? 'System' }})</div>
        <div class="border-t border-slate-400 pt-1.5 text-center font-medium">Authorized Signature</div>
    </div>
@endsection
