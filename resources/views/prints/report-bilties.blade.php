@extends('layouts.print')

@section('title', $title ?? 'Bilties Report')

@section('content')
    <x-brand.print-header
        :title="$title ?? 'Bilties Report'"
        :number="number_format((int) ($summary['count'] ?? $items->count())) . ' Records'"
    />

    @if(!empty($filters['from_date']) || !empty($filters['to_date']))
        <div class="text-xs text-slate-600 mb-3">
            Period:
            <strong>{{ !empty($filters['from_date']) ? \Carbon\Carbon::parse($filters['from_date'])->format('d M Y') : 'Start' }}</strong>
            to
            <strong>{{ !empty($filters['to_date']) ? \Carbon\Carbon::parse($filters['to_date'])->format('d M Y') : 'Today' }}</strong>
        </div>
    @endif

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Bilty #</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">City</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Sender</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Receiver</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Status</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Sub Total</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Discount</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Paid</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $b)
                <tr class="{{ $b->is_cancelled ? 'line-through text-slate-400' : '' }}">
                    <td class="border border-slate-300 px-2 py-1 font-semibold">{{ $b->bilty_no }}</td>
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $b->bilty_date?->format('d M Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $b->city?->city_name ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $b->sender?->name ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $b->receiver?->name ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $b->is_cancelled ? 'CANCELLED' : ($b->not_pay ? 'MONTHLY CREDIT' : $b->bilty_status) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $b->sub_total, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $b->discount, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $b->paid, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format((float) $b->due, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No records found.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-bold">
                <td colspan="6" class="border border-slate-300 px-2 py-1.5">Total ({{ number_format((int) ($summary['count'] ?? 0)) }} bilties)</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['sub_total'] ?? 0), 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['discount'] ?? 0), 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['paid'] ?? 0), 2) }}</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) ($summary['due'] ?? 0), 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
