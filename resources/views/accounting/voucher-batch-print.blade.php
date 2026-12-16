@extends('layouts.dashboard')

@section('title', 'Print Vouchers')

@section('content')
    <div x-data="batchPrintVouchers" class="space-y-5 max-w-5xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Print Vouchers</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Print multiple vouchers together (2 per A4 page) by type, voucher numbers, or date range.</p>
            </div>
            <a
                href="{{ route('vouchers.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
            >
                <i class="ri-arrow-left-line text-sm"></i>
                <span>Back to Vouchers</span>
            </a>
        </div>

        <form @submit.prevent="openBatchPrint()" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-6">
            {{-- Voucher Types Multi-Select --}}
            <div class="space-y-2.5">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Voucher Types</label>
                <div class="flex flex-wrap gap-3">
                    @foreach([
                        'JV' => 'Journal Voucher (JV)',
                        'CV' => 'Credit Voucher (CV)',
                        'DV' => 'Debit Voucher (DV)',
                        'CBH' => 'Cash Book (CBH)',
                        'PCB' => 'Petty Cash (PCB)',
                    ] as $code => $label)
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer hover:border-accent-500">
                            <input type="checkbox" value="{{ $code }}" x-model="types" class="rounded border-slate-300 dark:border-slate-600">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                {{-- Option 1: By Voucher Numbers --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3 bg-slate-50/50 dark:bg-slate-950/40">
                    <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-2.5">
                        <i class="ri-list-ordered-2 text-accent-500 text-base"></i>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">By Voucher Numbers</h2>
                    </div>
                    <div>
                        <label for="voucher_nos" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Comma Separated Voucher Nos</label>
                        <textarea
                            id="voucher_nos"
                            x-model="voucherNos"
                            rows="4"
                            placeholder="e.g. JV261127001, CBH001, PCB001"
                            class="w-full px-3 py-2 text-xs font-mono rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        ></textarea>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Overrides the date range filter when provided.</p>
                    </div>
                </div>

                {{-- Option 2: By Date Range --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3 bg-slate-50/50 dark:bg-slate-950/40">
                    <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-2.5">
                        <i class="ri-calendar-event-line text-accent-500 text-base"></i>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">By Date Range</h2>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="from_date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">From Date</label>
                            <input
                                id="from_date"
                                type="date"
                                x-model="fromDate"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                        <div>
                            <label for="to_date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">To Date</label>
                            <input
                                id="to_date"
                                type="date"
                                x-model="toDate"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-200 dark:border-slate-800">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print Selected Vouchers</span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('batchPrintVouchers', () => ({
                    types: @json($selectedTypes),
                    voucherNos: @json($voucherNos),
                    fromDate: @json($fromDate),
                    toDate: @json($toDate),
                    openBatchPrint() {
                        if (this.types.length === 0) {
                            window.notify('warning', 'Select at least one voucher type.', 'Selection required');
                            return;
                        }
                        const params = new URLSearchParams();
                        params.set('print', '1');
                        this.types.forEach((t) => params.append('types[]', t));
                        if (this.voucherNos.trim()) params.set('voucher_nos', this.voucherNos.trim());
                        if (this.fromDate) params.set('from_date', this.fromDate);
                        if (this.toDate) params.set('to_date', this.toDate);
                        window.openPrintModal(`{{ route('vouchers.batch-print') }}?${params.toString()}`, 'Batch Print Vouchers');
                    },
                }));
            });
        </script>
    @endpush
@endsection
