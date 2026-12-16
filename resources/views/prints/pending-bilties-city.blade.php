@extends('layouts.print')

@section('title', 'Pending Bilties by City')

@section('content')
    <x-brand.print-header
        title="Pending Bilties by City"
        :number="number_format((int) ($summary['count'] ?? $items->count())) . ' Pending'"
    />

    {{-- City Summary --}}
    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">City Summary</h2>
    <table class="w-full text-xs border-collapse border border-slate-300 mb-5">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">City</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Bilties</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Sub Total</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Paid</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($citySummary as $cs)
                <tr>
                    <td class="border border-slate-300 px-2 py-1 font-medium">{{ $cs->city_name }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((int) $cs->bilties_count) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $cs->total_sub_total, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $cs->total_paid, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format((float) $cs->total_due, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="border border-slate-300 px-2 py-3 text-center text-slate-500">No pending bilties.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td class="border border-slate-300 px-2 py-1.5">Grand Total</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((int) ($summary['count'] ?? 0)) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['sub_total'] ?? 0), 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['paid'] ?? 0), 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['due'] ?? 0), 2) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Detailed Grouped List --}}
    @foreach($items->groupBy(fn ($b) => $b->city?->city_name ?? 'Unspecified') as $cityName => $cityBilties)
        <h3 class="text-xs font-bold text-slate-800 mt-4 mb-1">{{ $cityName }} ({{ $cityBilties->count() }})</h3>
        <table class="w-full text-xs border-collapse border border-slate-300 mb-3">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1 font-semibold">Bilty #</th>
                    <th class="border border-slate-300 px-2 py-1 font-semibold">Date</th>
                    <th class="border border-slate-300 px-2 py-1 font-semibold">Sender</th>
                    <th class="border border-slate-300 px-2 py-1 font-semibold">Receiver</th>
                    <th class="border border-slate-300 px-2 py-1 font-semibold">Status</th>
                    <th class="border border-slate-300 px-2 py-1 font-semibold text-right">Sub Total</th>
                    <th class="border border-slate-300 px-2 py-1 font-semibold text-right">Due</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cityBilties as $b)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1 font-semibold">{{ $b->bilty_no }}</td>
                        <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $b->bilty_date?->format('d M Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $b->sender?->name ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $b->receiver?->name ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ $b->not_pay ? 'MONTHLY CREDIT' : $b->bilty_status }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $b->sub_total, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format((float) $b->due, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
@endsection
