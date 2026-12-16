@extends('layouts.dashboard')

@section('title', 'Vouchers')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Vouchers</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage Journal (JV), Credit/Receipt (CV), and Debit/Payment (DV) vouchers.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('vouchers.batch-print') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Batch Print</span>
                </a>
                <a
                    href="{{ route('vouchers.create', ['type' => 'JV']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New JV</span>
                </a>
                <a
                    href="{{ route('vouchers.create', ['type' => 'CV']) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New CV</span>
                </a>
                <a
                    href="{{ route('vouchers.create', ['type' => 'DV']) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New DV</span>
                </a>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('vouchers.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Voucher #, narration, cheque #..."
                            class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Voucher Type</label>
                    <select name="voucher_type" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All (JV / CV / DV)</option>
                        @foreach(['JV' => 'Journal (JV)', 'CV' => 'Credit/Receipt (CV)', 'DV' => 'Debit/Payment (DV)', 'CB' => 'Cashbook (CBH)', 'PC' => 'Petty Cash (PCB)'] as $k => $label)
                            <option value="{{ $k }}" @selected($voucherType === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ $fromDate }}"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        value="{{ $toDate }}"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-filter-3-line text-sm"></i>
                        <span>Filter</span>
                    </button>
                    @if($search !== '' || $voucherType !== '' || $fromDate !== '' || $toDate !== '')
                        <a
                            href="{{ route('vouchers.index') }}"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500"
                        >
                            <span>Clear</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Voucher #</th>
                            <th class="px-4 py-3 font-semibold">Date</th>
                            <th class="px-4 py-3 font-semibold">Type</th>
                            <th class="px-4 py-3 font-semibold">Bank / Cash Account</th>
                            <th class="px-4 py-3 font-semibold">Cheque #</th>
                            <th class="px-4 py-3 font-semibold">Narration</th>
                            <th class="px-4 py-3 font-semibold text-center">Lines</th>
                            <th class="px-4 py-3 font-semibold text-right">Amount</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($vouchers as $voucher)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2.5 font-mono font-semibold text-accent-600 dark:text-accent-400 whitespace-nowrap">
                                    <a href="{{ route('vouchers.show', $voucher->voucher_no) }}" class="hover:underline">
                                        {{ $voucher->voucher_no }}
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 tabular-nums whitespace-nowrap text-slate-700 dark:text-slate-300">
                                    {{ $voucher->voucher_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-accent-soft text-accent-600 dark:text-accent-400">
                                        {{ $voucher->voucher_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-slate-700 dark:text-slate-300">
                                    {{ $voucher->bankAccount?->account_title ?? '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">
                                    {{ $voucher->cheque_no ?: '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300 max-w-xs truncate">
                                    {{ $voucher->narration ?: '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-slate-500">
                                    {{ $voucher->entries_count }}
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                    {{ number_format((float) $voucher->total_debit, 2) }}
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a
                                            href="{{ route('vouchers.show', $voucher->voucher_no) }}"
                                            title="View"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-accent-500 hover:border-accent-500"
                                        >
                                            <i class="ri-eye-line text-sm"></i>
                                        </a>
                                        <button
                                            type="button"
                                            title="Print"
                                            onclick="window.openPrintModal('{{ route('vouchers.print', $voucher->voucher_no) }}', 'Voucher {{ $voucher->voucher_no }}')"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-accent-500 hover:border-accent-500"
                                        >
                                            <i class="ri-printer-line text-sm"></i>
                                        </button>
                                        @if(in_array($voucher->voucher_type, ['JV', 'CV', 'DV'], true))
                                            <a
                                                href="{{ route('vouchers.edit', $voucher->voucher_no) }}"
                                                title="Edit"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-accent-500 hover:border-accent-500"
                                            >
                                                <i class="ri-edit-line text-sm"></i>
                                            </a>
                                        @endif
                                        <form
                                            method="POST"
                                            action="{{ route('vouchers.destroy', $voucher->voucher_no) }}"
                                            onsubmit="return confirm('Delete voucher {{ $voucher->voucher_no }}?')"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Delete"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 hover:border-rose-400"
                                            >
                                                <i class="ri-delete-bin-line text-sm"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    No vouchers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($vouchers->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $vouchers->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
