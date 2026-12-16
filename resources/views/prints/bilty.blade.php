<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Bilty {{ $bilty->bilty_no }} - {{ $brand['name'] }}</title>
    @php
        $accentHex = $appearance['accent'] ?? ($brand['default_accent'] ?? '#3b82f6');
        $marginTop = $brand['print_bilty_margin_top'] ?? '58mm';
        $totalQty = $bilty->entries->sum('qty');
        $totalWeight = $bilty->entries->sum('weight');
        $itemsTotal = $bilty->entries->sum(fn ($e): float => ((float) $e->qty * (float) $e->qty_rate) + ((float) $e->weight * (float) $e->weight_rate));
        $netTotal = max(0.0, (float) $bilty->sub_total - (float) $bilty->discount);
    @endphp
    <style>
        :root {
            --accent: {{ $accentHex }};
            --accent-400: color-mix(in oklab, var(--accent), white 20%);
            --accent-500: var(--accent);
            --accent-600: color-mix(in oklab, var(--accent), black 15%);
            --accent-700: color-mix(in oklab, var(--accent), black 30%);
            --accent-soft: color-mix(in oklab, var(--accent) 14%, transparent);
        }
        @page { size: A4; margin: 8mm 10mm; }
        tr { break-inside: avoid; }
        thead { display: table-header-group; }
    </style>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-slate-900 antialiased text-xs">
    <div class="max-w-4xl mx-auto relative" style="padding-top: {{ $marginTop }};">
        {{-- Status Stamp Overlay --}}
        @if($bilty->is_cancelled)
            <div class="pointer-events-none fixed top-1/3 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 border-4 border-rose-600 text-rose-600 px-6 py-2 rounded-xl text-2xl font-bold tracking-widest opacity-80">
                CANCELLED
            </div>
        @elseif(! $bilty->not_pay && $bilty->bilty_status === 'PAID')
            <div class="pointer-events-none absolute right-8 top-6 -rotate-12 border-4 border-emerald-700 text-emerald-700 px-4 py-1.5 rounded-lg text-base font-bold tracking-widest">
                PAID BILTY
            </div>
        @elseif($bilty->not_pay)
            <div class="pointer-events-none absolute right-8 top-6 -rotate-6 border-2 px-3 py-1 rounded-lg text-xs font-bold tracking-wider" style="border-color: var(--accent-700); color: var(--accent-700);">
                MONTHLY CREDIT
            </div>
        @endif

        {{-- Top Metadata Strip --}}
        <div class="grid grid-cols-12 gap-2 border border-slate-800 rounded-lg p-2.5 mb-3">
            <div class="col-span-4 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-urdu text-sm leading-relaxed" dir="rtl">بلٹی نمبر</span>
                    <span class="font-bold text-sm tabular-nums">{{ $bilty->bilty_no }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-urdu text-sm leading-relaxed" dir="rtl">تاریخ</span>
                    <span class="tabular-nums">{{ $bilty->bilty_date?->format('d-m-Y h:i A') }}</span>
                </div>
                @if($bilty->dc_mark)
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-medium">DC Mark</span>
                        <span class="font-semibold">{{ $bilty->dc_mark }}</span>
                    </div>
                @endif
            </div>

            <div class="col-span-4 border-x border-slate-300 px-2.5 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-urdu text-sm leading-relaxed" dir="rtl">شہر</span>
                    <span class="font-bold text-sm">{{ $bilty->city?->city_name }}</span>
                </div>
                @if($bilty->forwardedCity)
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-urdu text-sm leading-relaxed" dir="rtl">آگے شہر</span>
                        <span class="font-medium">{{ $bilty->forwardedCity->city_name }}</span>
                    </div>
                @endif
                @if($bilty->city?->warehouse || $bilty->city?->phone)
                    <div class="text-[10px] text-slate-600 text-right">
                        {{ $bilty->city?->warehouse }} {{ $bilty->city?->phone ? '· ' . $bilty->city->phone : '' }}
                    </div>
                @endif
            </div>

            <div class="col-span-4 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-urdu text-sm leading-relaxed" dir="rtl">کھاتہ</span>
                    <span class="font-semibold truncate">{{ $bilty->account?->account_title }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-urdu text-sm leading-relaxed" dir="rtl">حیثیت</span>
                    <span class="font-bold">
                        @if($bilty->is_cancelled)
                            CANCELLED
                        @elseif($bilty->not_pay)
                            MONTHLY CREDIT
                        @elseif($bilty->bilty_status === 'PAID')
                            PAID
                        @else
                            TO PAY
                        @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- Sender & Receiver --}}
        <div class="grid grid-cols-2 gap-3 mb-3">
            <div class="border border-slate-800 rounded-lg p-2.5 flex items-start justify-between gap-2">
                <div>
                    <div class="text-[10px] uppercase tracking-wider text-slate-500">Sender</div>
                    <div class="font-bold text-sm text-slate-900">{{ $bilty->sender?->name ?? '-' }}</div>
                    @if($bilty->sender?->phone)
                        <div class="text-[11px] tabular-nums text-slate-700">{{ $bilty->sender->phone }}</div>
                    @endif
                </div>
                <div class="font-urdu text-base text-slate-800 leading-relaxed" dir="rtl">مرسل</div>
            </div>

            <div class="border border-slate-800 rounded-lg p-2.5 flex items-start justify-between gap-2">
                <div>
                    <div class="text-[10px] uppercase tracking-wider text-slate-500">Receiver</div>
                    <div class="font-bold text-sm text-slate-900">{{ $bilty->receiver?->name ?? '-' }}</div>
                    @if($bilty->receiver?->phone)
                        <div class="text-[11px] tabular-nums text-slate-700">{{ $bilty->receiver->phone }}</div>
                    @endif
                </div>
                <div class="font-urdu text-base text-slate-800 leading-relaxed" dir="rtl">مرسل الیہ</div>
            </div>
        </div>

        {{-- Cargo Items Table --}}
        <table class="w-full border-collapse border border-slate-800 mb-3 text-xs">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-800">
                    <th class="border border-slate-800 px-2 py-1.5 text-center w-8">#</th>
                    <th class="border border-slate-800 px-2 py-1.5 text-left">
                        <div class="flex items-center justify-between gap-2">
                            <span>Item &amp; Details</span>
                            <span class="font-urdu text-sm font-normal" dir="rtl">تفصیل مال</span>
                        </div>
                    </th>
                    <th class="border border-slate-800 px-2 py-1.5 text-center w-24">
                        <span class="font-urdu text-sm font-normal" dir="rtl">پیکنگ</span>
                    </th>
                    <th class="border border-slate-800 px-2 py-1.5 text-right w-16">
                        <span class="font-urdu text-sm font-normal" dir="rtl">تعداد</span>
                    </th>
                    <th class="border border-slate-800 px-2 py-1.5 text-right w-20">
                        <span class="font-urdu text-sm font-normal" dir="rtl">وزن</span>
                    </th>
                    <th class="border border-slate-800 px-2 py-1.5 text-right w-24">
                        <span class="font-urdu text-sm font-normal" dir="rtl">کرایہ</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach($bilty->entries as $idx => $entry)
                    @php
                        $rowTotal = ((float) $entry->qty * (float) $entry->qty_rate) + ((float) $entry->weight * (float) $entry->weight_rate);
                    @endphp
                    <tr>
                        <td class="border border-slate-800 px-2 py-1.5 text-center tabular-nums">{{ $idx + 1 }}</td>
                        <td class="border border-slate-800 px-2 py-1.5">
                            <span class="font-semibold">{{ $entry->item?->name ?? '-' }}</span>
                            @if($entry->details)
                                <span class="text-slate-600"> &mdash; {{ $entry->details }}</span>
                            @endif
                        </td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $entry->packingUnit?->name ?? '-' }}</td>
                        <td class="border border-slate-800 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $entry->qty, 2) }}</td>
                        <td class="border border-slate-800 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $entry->weight, 2) }}</td>
                        <td class="border border-slate-800 px-2 py-1.5 text-right tabular-nums font-semibold">{{ number_format($rowTotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-slate-50 font-semibold">
                    <td colspan="3" class="border border-slate-800 px-2 py-1.5 text-right">Totals</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $totalQty, 2) }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $totalWeight, 2) }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $itemsTotal, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- Charges, Totals & Remarks --}}
        <div class="grid grid-cols-12 gap-3">
            <div class="col-span-7 border border-slate-800 rounded-lg p-2.5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-600">Remarks</span>
                        <span class="font-urdu text-sm" dir="rtl">کیفیت / نوٹ</span>
                    </div>
                    <p class="text-xs text-slate-800">{{ $bilty->bilty_remarks ?: 'Goods booked at owner risk.' }}</p>
                </div>

                <div class="pt-6 mt-4 border-t border-slate-300 flex items-center justify-between text-[11px] text-slate-700">
                    <div>
                        <span class="font-urdu text-sm" dir="rtl">دستخط بکنگ کلرک</span>
                        <span class="ml-2">__________________</span>
                    </div>
                    <div>
                        <span class="font-urdu text-sm" dir="rtl">دستخط وصول کنندہ</span>
                        <span class="ml-2">__________________</span>
                    </div>
                </div>
            </div>

            <div class="col-span-5 border border-slate-800 rounded-lg overflow-hidden">
                <table class="w-full text-xs border-collapse">
                    <tbody>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Freight</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">کرایہ</td>
                            <td class="px-2.5 py-1 text-right tabular-nums font-medium">{{ number_format($itemsTotal, 2) }}</td>
                        </tr>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Lifter</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">لفٹر</td>
                            <td class="px-2.5 py-1 text-right tabular-nums">{{ number_format((float) $bilty->lifter, 2) }}</td>
                        </tr>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Mazdori</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">مزدوری</td>
                            <td class="px-2.5 py-1 text-right tabular-nums">{{ number_format((float) $bilty->mazdori, 2) }}</td>
                        </tr>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Bilty Fee</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">بلٹی فیس</td>
                            <td class="px-2.5 py-1 text-right tabular-nums">{{ number_format((float) $bilty->bilty, 2) }}</td>
                        </tr>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Home Delivery</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">ہوم ڈلیوری</td>
                            <td class="px-2.5 py-1 text-right tabular-nums">{{ number_format((float) $bilty->home_delivery, 2) }}</td>
                        </tr>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Other Exp</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">دیگر اخراجات</td>
                            <td class="px-2.5 py-1 text-right tabular-nums">{{ number_format((float) $bilty->other_exp, 2) }}</td>
                        </tr>
                        @if((float) $bilty->discount > 0)
                            <tr class="border-b border-slate-300">
                                <td class="px-2.5 py-1">Discount</td>
                                <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">رعایت</td>
                                <td class="px-2.5 py-1 text-right tabular-nums">-{{ number_format((float) $bilty->discount, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="border-b border-slate-800 bg-slate-100 font-semibold">
                            <td class="px-2.5 py-1.5">Net Total</td>
                            <td class="px-2 py-1.5 font-urdu text-sm text-right" dir="rtl">کل رقم</td>
                            <td class="px-2.5 py-1.5 text-right tabular-nums">{{ number_format($netTotal, 2) }}</td>
                        </tr>
                        <tr class="border-b border-slate-300">
                            <td class="px-2.5 py-1">Paid</td>
                            <td class="px-2 py-1 font-urdu text-sm text-right" dir="rtl">وصول شدہ</td>
                            <td class="px-2.5 py-1 text-right tabular-nums">{{ number_format((float) $bilty->paid, 2) }}</td>
                        </tr>
                        <tr class="font-bold text-sm" style="background-color: var(--accent-soft); color: var(--accent-700);">
                            <td class="px-2.5 py-1.5">Balance Due</td>
                            <td class="px-2 py-1.5 font-urdu text-base text-right" dir="rtl">بقایا</td>
                            <td class="px-2.5 py-1.5 text-right tabular-nums">{{ number_format((float) $bilty->due, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Single combined print footer --}}
        <div class="mt-4 pt-2 border-t border-slate-300 flex items-center justify-between text-[10px] text-slate-600">
            <span>Printed {{ now()->format('d M Y, h:i A') }} by {{ auth()->user()?->name ?? 'System' }}</span>
            <span><x-brand.credit /> &middot; <x-brand.copyright /></span>
        </div>
    </div>
</body>
</html>
