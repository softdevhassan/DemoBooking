@extends('layouts.print')

@section('title', 'Challans Report')

@section('content')
    <x-brand.print-header
        title="Challans Report"
        :number="number_format((int) ($summary['count'] ?? $items->count())) . ' Challans'"
    />

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Challan #</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Vehicle</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Bilties</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Status</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Delivery Amt</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Challan Amt</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $ch)
                <tr>
                    <td class="border border-slate-300 px-2 py-1 font-semibold">{{ $ch->challan_no }}</td>
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $ch->challan_date?->format('d M Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $ch->vehicle?->vehicle_no ?? $ch->vehicle?->name ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ $ch->bilties->count() }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $ch->status }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $ch->delivery_amount, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format((float) $ch->challan_amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No challans found.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="5" class="border border-slate-300 px-2 py-1.5">Total ({{ number_format((int) ($summary['count'] ?? 0)) }} challans)</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['delivery_amount'] ?? 0), 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['challan_amount'] ?? 0), 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
