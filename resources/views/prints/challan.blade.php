@extends('layouts.print')

@section('title', 'چالان نمبر ' . $challan->challan_no)

@push('styles')
<style>
    .urdu-stationery {
        font-family: "Jameel Noori Nastaleeq", serif;
        direction: rtl;
        text-align: right;
        line-height: 1.7;
    }
    .urdu-stationery .num-ltr {
        direction: ltr;
        unicode-bidi: isolate;
        font-family: "Lexend", ui-sans-serif, sans-serif;
    }
</style>
@endpush

@section('content')
@php
    $marginTop = $brand['print_challan_margin_top'] ?? '1.4in';
@endphp
<div class="urdu-stationery text-slate-900" style="padding-top: {{ $marginTop }};">
    {{-- Header Info on Pre-Printed Stationery --}}
    <div class="border-b-2 border-slate-800 pb-3 mb-4">
        <div class="flex flex-wrap items-center justify-between gap-4 text-sm">
            <div>
                <span class="font-bold">چالان نمبر:</span>
                <span class="num-ltr font-bold text-base">#{{ $challan->challan_no }}</span>
            </div>
            <div>
                <span class="font-bold">تاریخ:</span>
                <span class="num-ltr">{{ $challan->challan_date?->format('d-m-Y') }}</span>
            </div>
            <div>
                <span class="font-bold">گاڑی نمبر:</span>
                <span class="num-ltr font-semibold">{{ $challan->vehicle?->vehicle_number ?? '-' }}</span>
            </div>
            <div>
                <span class="font-bold">لوڈنگ کلرک:</span>
                <span>{{ $challan->loading_clerk ?: '-' }}</span>
            </div>
        </div>
        @if(!empty($cityNames))
            <div class="mt-2 text-sm">
                <span class="font-bold">منزل شہر:</span>
                <span>{{ implode(' ، ', $cityNames) }}</span>
            </div>
        @endif
        @if($challan->special_notes)
            <div class="mt-1 text-xs text-slate-700">
                <span class="font-bold">خصوصی ہدایات:</span>
                <span>{{ $challan->special_notes }}</span>
            </div>
        @endif
    </div>

    {{-- Bilties Table --}}
    <table class="w-full text-xs border-collapse border border-slate-800 mb-4">
        <thead>
            <tr class="bg-slate-100 text-slate-900">
                <th class="border border-slate-800 px-2 py-1.5 text-center w-8">#</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">بلٹی نمبر</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">شہر</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">بھیجنے والا</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">پانے والا</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">تفصیل سامان</th>
                <th class="border border-slate-800 px-2 py-1.5 text-center">تعداد</th>
                <th class="border border-slate-800 px-2 py-1.5 text-center">قسم</th>
                <th class="border border-slate-800 px-2 py-1.5 text-left">رقم (ٹو پے)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($challan->bilties as $index => $bilty)
                @php
                    $isPaid = $bilty->bilty_status === 'PAID';
                    $qty = (float) $bilty->entries->sum('qty');
                    $itemsSummary = $bilty->entries
                        ->map(fn ($e) => trim(($e->item?->item_name ?? '') . ($e->packingUnit ? ' (' . $e->packingUnit->packing_name . ')' : '')))
                        ->filter()
                        ->unique()
                        ->implode('، ');
                    $dueAmount = $isPaid ? 0.0 : max(0.0, (float) $bilty->due);
                @endphp
                <tr>
                    <td class="border border-slate-800 px-2 py-1 text-center num-ltr">{{ $index + 1 }}</td>
                    <td class="border border-slate-800 px-2 py-1 font-semibold num-ltr">{{ $bilty->bilty_no }}</td>
                    <td class="border border-slate-800 px-2 py-1">
                        {{ $bilty->city?->city_name ?? '-' }}
                        @if($bilty->forwardedCity)
                            ← {{ $bilty->forwardedCity->city_name }}
                        @endif
                    </td>
                    <td class="border border-slate-800 px-2 py-1">{{ $bilty->sender?->sender_name ?? '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1">{{ $bilty->receiver?->receiver_name ?? '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1">{{ $itemsSummary ?: '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1 text-center num-ltr">{{ number_format($qty, 0) }}</td>
                    <td class="border border-slate-800 px-2 py-1 text-center">
                        {{ $isPaid ? 'پہنچ / ادا شدہ' : 'ٹو پے' }}
                    </td>
                    <td class="border border-slate-800 px-2 py-1 text-left font-semibold num-ltr">
                        {{ $isPaid ? '0.00' : number_format($dueAmount, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="border border-slate-800 px-2 py-4 text-center text-slate-500">
                        اس چالان میں کوئی بلٹی شامل نہیں ہے۔
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Summary Breakdown --}}
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div class="border border-slate-800 rounded p-3 space-y-1">
            <div class="flex justify-between">
                <span>کل بلٹیاں:</span>
                <span class="num-ltr font-bold">{{ $breakdown['paid_count'] + $breakdown['to_pay_count'] }}</span>
            </div>
            <div class="flex justify-between">
                <span>ٹو پے بلٹیاں:</span>
                <span class="num-ltr">{{ $breakdown['to_pay_count'] }}</span>
            </div>
            <div class="flex justify-between">
                <span>ادا شدہ (زیرو) بلٹیاں:</span>
                <span class="num-ltr">{{ $breakdown['paid_count'] }}</span>
            </div>
            <div class="flex justify-between">
                <span>کل تعداد / وزن:</span>
                <span class="num-ltr">{{ number_format((float) $breakdown['total_qty'], 0) }} / {{ number_format((float) $breakdown['total_weight'], 2) }}</span>
            </div>
        </div>

        <div class="border border-slate-800 rounded p-3 space-y-1">
            <div class="flex justify-between">
                <span>کل ٹو پے رقم:</span>
                <span class="num-ltr font-semibold">{{ number_format((float) $breakdown['to_pay_balance'], 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>ڈلیوری کٹوتی:</span>
                <span class="num-ltr">{{ number_format((float) $breakdown['delivery_amount'], 2) }}</span>
            </div>
            <div class="flex justify-between border-t border-slate-800 pt-1.5 mt-1.5 text-base font-bold">
                <span>صافی چالان رقم:</span>
                <span class="num-ltr">{{ number_format((float) $breakdown['challan_amount'], 2) }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
