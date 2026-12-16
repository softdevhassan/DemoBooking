@extends('layouts.print')

@section('title', 'Simple Trial Balance')

@section('content')
    <x-brand.print-header
        title="Simple Trial Balance"
        :number="'As of ' . \Carbon\Carbon::parse($report['as_of_date'])->format('d M Y')"
    />

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-32">Code</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Account Title</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-36">Debit (PKR)</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-36">Credit (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $row)
                @php
                    $pad = max(0, ((int) $row['level'] - 1) * 14);
                @endphp
                <tr class="{{ $row['is_header'] ? 'bg-slate-50 font-semibold' : '' }}">
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $row['account_code'] }}</td>
                    <td class="border border-slate-300 px-2 py-1" style="padding-left: {{ 8 + $pad }}px;">
                        {{ $row['account_title'] }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">
                        {{ $row['closing_dr'] > 0 ? number_format((float) $row['closing_dr'], 2) : '-' }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">
                        {{ $row['closing_cr'] > 0 ? number_format((float) $row['closing_cr'], 2) : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No records found.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="2" class="border border-slate-300 px-2 py-1.5">Grand Total</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $report['total_dr'], 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $report['total_cr'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
