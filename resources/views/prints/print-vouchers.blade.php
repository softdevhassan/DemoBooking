@extends('layouts.print')

@section('title', 'Batch Vouchers')

@push('styles')
<style>
    @media print {
        .voucher-page-break { page-break-after: always; break-after: page; }
    }
</style>
@endpush

@section('content')
    @forelse($chunks as $chunk)
        <div class="space-y-6 {{ ! $loop->last ? 'voucher-page-break' : '' }}">
            @foreach($chunk as $voucher)
                <div class="p-4 border border-slate-800 rounded-lg">
                    <x-brand.print-header :title="$voucher->voucher_type . ' Voucher'" :number="$voucher->voucher_no" />

                    <div class="grid grid-cols-4 gap-2 mb-3 text-[11px] bg-slate-50 p-2 rounded border border-slate-300">
                        <div>
                            <span class="text-slate-500">Date:</span>
                            <span class="font-semibold ml-1">{{ $voucher->voucher_date?->format('d M Y') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500">Bank/Cash:</span>
                            <span class="font-semibold ml-1">{{ $voucher->bankAccount?->account_title ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500">Cheque:</span>
                            <span class="font-semibold ml-1">{{ $voucher->cheque_no ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500">Total:</span>
                            <span class="font-bold ml-1 tabular-nums">{{ number_format((float) $voucher->total_debit, 2) }}</span>
                        </div>
                        @if($voucher->narration)
                            <div class="col-span-4 border-t border-slate-200 pt-1 mt-1">
                                <span class="text-slate-500">Narration:</span>
                                <span class="ml-1">{{ $voucher->narration }}</span>
                            </div>
                        @endif
                    </div>

                    <table class="w-full text-[11px] border-collapse border border-slate-400">
                        <thead>
                            <tr class="bg-slate-200 text-left">
                                <th class="border border-slate-400 px-2 py-1 font-semibold w-24">Code</th>
                                <th class="border border-slate-400 px-2 py-1 font-semibold">Account</th>
                                <th class="border border-slate-400 px-2 py-1 font-semibold">Description</th>
                                <th class="border border-slate-400 px-2 py-1 font-semibold text-right w-24">Debit</th>
                                <th class="border border-slate-400 px-2 py-1 font-semibold text-right w-24">Credit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($voucher->entries as $entry)
                                <tr>
                                    <td class="border border-slate-400 px-2 py-1 font-mono">{{ $entry->account?->account_code }}</td>
                                    <td class="border border-slate-400 px-2 py-1">{{ $entry->account?->account_title }}</td>
                                    <td class="border border-slate-400 px-2 py-1">{{ $entry->description ?: '-' }}</td>
                                    <td class="border border-slate-400 px-2 py-1 text-right tabular-nums">
                                        {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                                    </td>
                                    <td class="border border-slate-400 px-2 py-1 text-right tabular-nums">
                                        {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                            @for($pad = $voucher->entries->count(); $pad < 5; $pad++)
                                <tr>
                                    <td class="border border-slate-400 px-2 py-1">&nbsp;</td>
                                    <td class="border border-slate-400 px-2 py-1"></td>
                                    <td class="border border-slate-400 px-2 py-1"></td>
                                    <td class="border border-slate-400 px-2 py-1"></td>
                                    <td class="border border-slate-400 px-2 py-1"></td>
                                </tr>
                            @endfor
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-100 font-bold">
                                <td colspan="3" class="border border-slate-400 px-2 py-1 text-right">Total</td>
                                <td class="border border-slate-400 px-2 py-1 text-right tabular-nums">{{ number_format((float) $voucher->total_debit, 2) }}</td>
                                <td class="border border-slate-400 px-2 py-1 text-right tabular-nums">{{ number_format((float) $voucher->total_credit, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                    <div class="grid grid-cols-4 gap-6 mt-8 text-[10px] text-center text-slate-700">
                        <div class="border-t border-slate-500 pt-1">Prepared By</div>
                        <div class="border-t border-slate-500 pt-1">Checked By</div>
                        <div class="border-t border-slate-500 pt-1">Approved By</div>
                        <div class="border-t border-slate-500 pt-1">Received By</div>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <x-brand.print-header title="Batch Vouchers" />
        <div class="py-10 text-center text-xs text-slate-500 border border-slate-300 rounded-lg">
            No vouchers matched the selected criteria.
        </div>
    @endforelse
@endsection
