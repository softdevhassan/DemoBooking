@extends('layouts.print')

@section('title', 'ٹرک ڈسپیچ نمبر ' . $dispatch->id)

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
    $marginTop = $brand['print_dispatch_margin_top'] ?? '1.4in';
@endphp
<div class="urdu-stationery text-slate-900" style="padding-top: {{ $marginTop }};">
    {{-- Header Info on Pre-Printed Stationery --}}
    <div class="border-b-2 border-slate-800 pb-3 mb-4">
        <div class="flex flex-wrap items-center justify-between gap-4 text-sm">
            <div>
                <span class="font-bold">ڈسپیچ نمبر:</span>
                <span class="num-ltr font-bold text-base">#{{ $dispatch->id }}</span>
            </div>
            <div>
                <span class="font-bold">تاریخ:</span>
                <span class="num-ltr">{{ $dispatch->dispatch_date?->format('d-m-Y') }}</span>
            </div>
            <div>
                <span class="font-bold">گاڑی نمبر:</span>
                <span class="num-ltr font-semibold">{{ $dispatch->vehicle?->vehicle_number ?? '-' }}</span>
            </div>
            <div>
                <span class="font-bold">ڈرائیور:</span>
                <span>{{ $dispatch->vehicle?->driver_name ?: '-' }}</span>
            </div>
        </div>
        @if($dispatch->remarks)
            <div class="mt-1.5 text-xs text-slate-700">
                <span class="font-bold">ریمارکس:</span>
                <span>{{ $dispatch->remarks }}</span>
            </div>
        @endif
    </div>

    {{-- Attached Challans Table --}}
    <table class="w-full text-xs border-collapse border border-slate-800 mb-4">
        <thead>
            <tr class="bg-slate-100 text-slate-900">
                <th class="border border-slate-800 px-2 py-1.5 text-center w-8">#</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">چالان نمبر</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">تاریخ</th>
                <th class="border border-slate-800 px-2 py-1.5 text-right">گاڑی</th>
                <th class="border border-slate-800 px-2 py-1.5 text-center">کل بلٹیاں</th>
                <th class="border border-slate-800 px-2 py-1.5 text-left">ڈلیوری کٹوتی</th>
                <th class="border border-slate-800 px-2 py-1.5 text-left">چالان رقم</th>
            </tr>
        </thead>
        <tbody>
            @forelse($dispatch->challans as $index => $challan)
                <tr>
                    <td class="border border-slate-800 px-2 py-1 text-center num-ltr">{{ $index + 1 }}</td>
                    <td class="border border-slate-800 px-2 py-1 font-semibold num-ltr">#{{ $challan->challan_no }}</td>
                    <td class="border border-slate-800 px-2 py-1 num-ltr">{{ $challan->challan_date?->format('d-m-Y') }}</td>
                    <td class="border border-slate-800 px-2 py-1 num-ltr">{{ $challan->vehicle?->vehicle_number ?? '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1 text-center num-ltr">{{ $challan->bilties->count() }}</td>
                    <td class="border border-slate-800 px-2 py-1 text-left num-ltr">{{ number_format((float) $challan->delivery_amount, 2) }}</td>
                    <td class="border border-slate-800 px-2 py-1 text-left font-semibold num-ltr">{{ number_format((float) $challan->challan_amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="border border-slate-800 px-2 py-4 text-center text-slate-500">
                        اس ڈسپیچ میں کوئی چالان شامل نہیں ہے۔
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- 2-Panel Collective Settlement --}}
    <div class="grid grid-cols-2 gap-4 text-xs">
        {{-- Panel 1 --}}
        <div class="border border-slate-800 rounded p-3 space-y-1.5">
            <div class="font-bold text-sm border-b border-slate-800 pb-1 mb-1">
                پینل ۱: موجودہ چالان و اخراجات
            </div>
            <div class="flex justify-between">
                <span>چالان کی رقم:</span>
                <span class="num-ltr font-semibold">{{ number_format((float) ($collective['challan_ki_raqam'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>(-) گاڑیوں کا خرچہ:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['gariyon_ka_kharcha'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>(-) سابقہ کسٹم اخراجات:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['sabka_custom_akhrajaat'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>(-) موجودہ کسٹم اخراجات:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['mojuda_custom_akhrajaat'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>(-) موجودہ گاڑی کمیشن:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['mojuda_gari_commission'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between border-t border-slate-800 pt-1.5 mt-1.5 text-sm font-bold">
                <span>قابلِ ادا رقم:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['kabil_ada_raqam'] ?? 0), 2) }}</span>
            </div>
        </div>

        {{-- Panel 2 --}}
        <div class="border border-slate-800 rounded p-3 space-y-1.5">
            <div class="font-bold text-sm border-b border-slate-800 pb-1 mb-1 flex justify-between">
                <span>پینل ۲: سابقہ حساب و کٹوتی</span>
                @if($selectedCity)
                    <span class="font-normal text-xs">({{ $selectedCity->city_name }})</span>
                @endif
            </div>
            <div class="flex justify-between">
                <span>سابقہ گاڑی کمیشن:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['sabka_gari_commission'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>منشیانہ کمیشن:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['manshiyana_commission'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>دیگر کٹوتی:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['deegar_katoti'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>دیگر شہر پیشگی:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['deegar_shehr_peshgi'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>سابقہ کٹ اخراجات:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['sabka_kat_akhrajaat'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between">
                <span>سابقہ گاڑی بونجھ:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['sabka_gari_bohnj'] ?? 0), 2) }}</span>
            </div>
            <div class="flex justify-between border-t border-slate-800 pt-1.5 mt-1.5 text-sm font-bold">
                <span>حتمی فرق / بقایا:</span>
                <span class="num-ltr">{{ number_format((float) ($collective['group_diff'] ?? 0), 2) }}</span>
            </div>
        </div>
    </div>

    {{-- City Narration --}}
    @if($selectedCity)
        <div class="mt-4 border border-slate-800 rounded p-2.5 text-xs bg-slate-50">
            <span class="font-bold">شہر کی تفصیل:</span>
            <span>
                شہر <strong>{{ $selectedCity->city_name }}</strong> کی مد میں سابقہ گاڑی کمیشن، منشیانہ، کٹوتی اور پیشگی اخراجات کی ایڈجسٹمنٹ پینل ۲ کے مطابق شامل کی گئی ہے۔
            </span>
        </div>
    @endif
</div>
@endsection
