@extends('layouts.print')

@section('title', 'Comparative Trial Balance')

@section('content')
    <x-brand.print-header
        title="Comparative Trial Balance"
        :number="\Carbon\Carbon::parse($report['from_date'])->format('d M Y') . ' - ' . \Carbon\Carbon::parse($report['to_date'])->format('d M Y')"
    />

    <table class="w-full text-[11px] border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold w-24">Code</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold">Account Title</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold text-right">Open DR</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold text-right">Open CR</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold text-right">Period DR</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold text-right">Period CR</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold text-right">Close DR</th>
                <th class="border border-slate-300 px-1.5 py-1.5 font-semibold text-right">Close CR</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $row)
                @php
                    $pad = max(0, ((int) $row['level'] - 1) * 10);
                @endphp
                <tr class="{{ $row['is_header'] ? 'bg-slate-50 font-semibold' : '' }}">
                    <td class="border border-slate-300 px-1.5 py-1 tabular-nums">{{ $row['account_code'] }}</td>
                    <td class="border border-slate-300 px-1.5 py-1" style="padding-left: {{ 6 + $pad }}px;">
                        {{ $row['account_title'] }}
                    </td>
                    <td class="border border-slate-300 px-1.5 py-1 text-right tabular-nums">{{ $row['opening_dr'] > 0 ? number_format((float) $row['opening_dr'], 2) : '-' }}</td>
                    <td class="border border-slate-300 px-1.5 py-1 text-right tabular-nums">{{ $row['opening_cr'] > 0 ? number_format((float) $row['opening_cr'], 2) : '-' }}</td>
                    <td class="border border-slate-300 px-1.5 py-1 text-right tabular-nums">{{ $row['period_dr'] > 0 ? number_format((float) $row['period_dr'], 2) : '-' }}</td>
                    <td class="border border-slate-300 px-1.5 py-1 text-right tabular-nums">{{ $row['period_cr'] > 0 ? number_format((float) $row['period_cr'], 2) : '-' }}</td>
                    <td class="border border-slate-300 px-1.5 py-1 text-right tabular-nums">{{ $row['closing_dr'] > 0 ? number_format((float) $row['closing_dr'], 2) : '-' }}</td>
                    <td class="border border-slate-300 px-1.5 py-1 text-right tabular-nums">{{ $row['closing_cr'] > 0 ? number_format((float) $row['closing_cr'], 2) : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No records found.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="2" class="border border-slate-300 px-1.5 py-1.5">Grand Total</td>
                <td class="border border-slate-300 px-1.5 py-1.5 text-right tabular-nums">{{ number_format((float) $report['totals']['opening_dr'], 2) }}</td>
                <td class="border border-slate-300 px-1.5 py-1.5 text-right tabular-nums">{{ number_format((float) $report['totals']['opening_cr'], 2) }}</td>
                <td class="border border-slate-300 px-1.5 py-1.5 text-right tabular-nums">{{ number_format((float) $report['totals']['period_dr'], 2) }}</td>
                <td class="border border-slate-300 px-1.5 py-1.5 text-right tabular-nums">{{ number_format((float) $report['totals']['period_cr'], 2) }}</td>
                <td class="border border-slate-300 px-1.5 py-1.5 text-right tabular-nums">{{ number_format((float) $report['totals']['closing_dr'], 2) }}</td>
                <td class="border border-slate-300 px-1.5 py-1.5 text-right tabular-nums">{{ number_format((float) $report['totals']['closing_cr'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
