@extends('layouts.print')

@section('title', 'Income Statement')

@section('content')
    <x-brand.print-header
        title="Income Statement"
        :number="\Carbon\Carbon::parse($report['from_date'])->format('d M Y') . ' - ' . \Carbon\Carbon::parse($report['to_date'])->format('d M Y')"
    />

    {{-- Revenue --}}
    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Revenue</h2>
    <table class="w-full text-xs border-collapse border border-slate-300 mb-4">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-32">Code</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Account Title</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-36">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['revenue_rows'] as $row)
                <tr>
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $row['account_code'] }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $row['account_title'] }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $row['amount'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="border border-slate-300 px-2 py-3 text-center text-slate-500">No revenue entries.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 font-bold">
                <td colspan="2" class="border border-slate-300 px-2 py-1.5">Total Revenue</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $report['total_revenue'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Main Expenses --}}
    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Main Expenses</h2>
    <table class="w-full text-xs border-collapse border border-slate-300 mb-4">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-32">Code</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Account Title</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-36">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['main_expense_rows'] as $row)
                <tr>
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $row['account_code'] }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $row['account_title'] }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $row['amount'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="border border-slate-300 px-2 py-3 text-center text-slate-500">No main expense entries.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 font-bold">
                <td colspan="2" class="border border-slate-300 px-2 py-1.5">Total Main Expenses</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $report['total_main_expenses'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Other Expenses --}}
    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Other Expenses</h2>
    <table class="w-full text-xs border-collapse border border-slate-300 mb-4">
        <thead>
            <tr class="bg-slate-100 text-left">
                <th class="border border-slate-300 px-2 py-1.5 font-semibold w-32">Code</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold">Account Title</th>
                <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right w-36">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['other_expense_rows'] as $row)
                <tr>
                    <td class="border border-slate-300 px-2 py-1 tabular-nums">{{ $row['account_code'] }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $row['account_title'] }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $row['amount'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="border border-slate-300 px-2 py-3 text-center text-slate-500">No other expense entries.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 font-bold">
                <td colspan="2" class="border border-slate-300 px-2 py-1.5">Total Other Expenses</td>
                <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $report['total_other_expenses'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Net Summary --}}
    <div class="ml-auto w-72 border border-slate-300 rounded-lg overflow-hidden text-xs">
        <div class="flex justify-between px-3 py-1.5 border-b border-slate-200">
            <span class="text-slate-600">Total Revenue</span>
            <span class="font-semibold tabular-nums">{{ number_format((float) $report['total_revenue'], 2) }}</span>
        </div>
        <div class="flex justify-between px-3 py-1.5 border-b border-slate-200">
            <span class="text-slate-600">Total Expenses</span>
            <span class="font-semibold tabular-nums">{{ number_format((float) $report['total_expenses'], 2) }}</span>
        </div>
        <div class="flex justify-between px-3 py-2 font-bold" style="background-color: var(--accent-soft); color: var(--accent-700);">
            <span>{{ $report['is_profit'] ? 'Net Profit' : 'Net Loss' }}</span>
            <span class="tabular-nums">PKR {{ number_format(abs((float) $report['net_profit']), 2) }}</span>
        </div>
    </div>
@endsection
