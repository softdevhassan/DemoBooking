@extends('layouts.print')

@section('title', 'Party Settlements Register')

@section('content')
    <x-brand.print-header title="Party Settlements Register" :number="$settlements->count() . ' Records'" />

    @php
        $totalGross = 0.0;
        $totalSrb = 0.0;
        $totalWht = 0.0;
        $totalNet = 0.0;
    @endphp

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">CV #</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Party</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Bank</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Cheque #</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Gross</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">SRB</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">WHT</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Net Cheque</th>
            </tr>
        </thead>
        <tbody>
            @forelse($settlements as $s)
                @php
                    $bd = $breakdowns[$s->id] ?? [];
                    $g = (float) ($bd['gross_amount'] ?? 0);
                    $srb = (float) ($bd['srb_amount'] ?? 0);
                    $wht = (float) ($bd['wht_amount'] ?? 0);
                    $net = (float) ($bd['net_cheque'] ?? 0);
                    $totalGross += $g;
                    $totalSrb += $srb;
                    $totalWht += $wht;
                    $totalNet += $net;
                @endphp
                <tr>
                    <td class="border border-slate-300 px-2 py-1.5 font-semibold">{{ $s->voucher_no }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 tabular-nums">{{ $s->voucher_date?->format('d M Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $bd['party']?->account_title ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $bd['bank']?->account_title ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1.5">{{ $s->cheque_no ?: '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($g, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($srb, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($wht, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums font-semibold">{{ number_format($net, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No settlements found.</td>
                </tr>
            @endforelse
        </tbody>
        @if($settlements->count() > 0)
            <tfoot class="bg-slate-100 font-bold">
                <tr>
                    <td colspan="5" class="border border-slate-300 px-2 py-1.5 text-right">Totals</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($totalGross, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($totalSrb, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($totalWht, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format($totalNet, 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
