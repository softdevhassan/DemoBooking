@extends('layouts.dashboard')

@section('title', 'Cash Book')

@section('content')
    @php
        $isEdit = !empty($editData);
        $formAction = $isEdit ? route('cashbook.update', $editData['voucher_no']) : route('cashbook.store');
        $formMode = old('mode', $editData['mode'] ?? 'RECEIPT');
        $formContra = (int) old('contra_account_id', $editData['contra_account_id'] ?? 0);
        $formAmount = old('amount', $editData['amount'] ?? '');
        $formDesc = old('description', $editData['description'] ?? '');
        $formDate = old('transaction_date', $editData['transaction_date'] ?? $date);
    @endphp

    <div class="space-y-5">
        {{-- Header & Filters --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Cash Book (CBH)</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Account: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $account->account_code }} - {{ $account->account_title }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('cashbook.index') }}" class="flex flex-wrap items-center gap-2">
                    <input
                        type="date"
                        name="date"
                        value="{{ $date }}"
                        class="px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    <input
                        type="text"
                        name="search"
                        value="{{ $search ?? '' }}"
                        placeholder="Search voucher, account, note..."
                        class="px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    <button type="submit" class="px-3 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">Filter</button>
                    @if(($search ?? '') !== '')
                        <a href="{{ route('cashbook.index', ['date' => $date]) }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300">Clear</a>
                    @endif
                </form>
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Cash Book - {{ $date }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Opening Balance (B/F)</div>
                <div class="text-lg font-bold tabular-nums text-slate-900 dark:text-slate-100 mt-1">{{ number_format((float) $opening_balance, 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Receipts (DR)</div>
                <div class="text-lg font-bold tabular-nums text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format((float) $total_receipts, 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Payments (CR)</div>
                <div class="text-lg font-bold tabular-nums text-rose-600 dark:text-rose-400 mt-1">{{ number_format((float) $total_payments, 2) }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Closing Balance</div>
                <div class="text-lg font-bold tabular-nums text-accent-600 dark:text-accent-400 mt-1">{{ number_format((float) $closing_balance, 2) }}</div>
            </div>
        </div>

        {{-- Double-Entry Form (Add / Edit) --}}
        <form method="POST" action="{{ $formAction }}" class="rounded-xl border {{ $isEdit ? 'border-accent-500' : 'border-slate-200 dark:border-slate-800' }} bg-white dark:bg-slate-900 p-4 space-y-3">
            @csrf
            @if($isEdit)
                @method('PUT')
                <div class="flex items-center justify-between text-xs pb-2 border-b border-slate-200 dark:border-slate-800">
                    <span class="font-semibold text-accent-600 dark:text-accent-400">Editing Voucher {{ $editData['voucher_no'] }}</span>
                    <a href="{{ route('cashbook.index', ['date' => $date]) }}" class="text-slate-500 hover:text-slate-800 dark:hover:text-slate-200">Cancel Edit</a>
                </div>
            @endif
            <input type="hidden" name="transaction_date" value="{{ $formDate }}" />

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Entry Side *</label>
                    <select name="mode" data-no-search="1" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="RECEIPT" @selected($formMode === 'RECEIPT')>RECEIPT (DR Cash / CR Party)</option>
                        <option value="PAYMENT" @selected($formMode === 'PAYMENT')>PAYMENT (DR Party / CR Cash)</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Contra Account (Party / Expense / Bank) *</label>
                    <select name="contra_account_id" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">Select Account...</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" @selected($formContra === $acc->id)>
                                {{ $acc->account_code }} - {{ $acc->account_title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Amount *</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        name="amount"
                        value="{{ $formAmount }}"
                        required
                        placeholder="0.00"
                        class="w-full px-3 py-2 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Narration</label>
                    <input
                        type="text"
                        name="description"
                        value="{{ $formDesc }}"
                        placeholder="Details..."
                        class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div>
                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold"
                    >
                        <i class="{{ $isEdit ? 'ri-save-line' : 'ri-add-line' }} text-sm"></i>
                        <span>{{ $isEdit ? 'Update Entry' : 'Save Entry' }}</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Double-Entry Cashbook Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Voucher #</th>
                            <th class="px-4 py-3 font-semibold">Contra Account (DR / CR)</th>
                            <th class="px-4 py-3 font-semibold">Narration</th>
                            <th class="px-4 py-3 font-semibold text-right">Receipt (DR)</th>
                            <th class="px-4 py-3 font-semibold text-right">Payment (CR)</th>
                            <th class="px-4 py-3 font-semibold text-right">Balance</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <tr class="bg-slate-50/60 dark:bg-slate-800/30 font-medium">
                            <td colspan="5" class="px-4 py-2 text-slate-600 dark:text-slate-300">Opening Balance (Brought Forward)</td>
                            <td class="px-4 py-2 text-right tabular-nums font-bold">{{ number_format((float) $opening_balance, 2) }}</td>
                            <td></td>
                        </tr>
                        @php $running = (float) $opening_balance; @endphp
                        @forelse($entries as $entry)
                            @php
                                $running += (float) $entry->debit_amount - (float) $entry->credit_amount;
                                $contra = $entry->voucher?->entries->firstWhere('account_id', '!=', $account->id);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2.5 font-mono font-semibold text-accent-600 dark:text-accent-400">
                                    {{ $entry->voucher?->voucher_no }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $contra?->account?->account_title ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        {{ $contra?->account?->account_code }} &middot; {{ $entry->entry_type === 'DR' ? 'CR Contra' : 'DR Contra' }}
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ $entry->description ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-emerald-600 dark:text-emerald-400 font-medium">
                                    {{ $entry->debit_amount > 0 ? number_format((float) $entry->debit_amount, 2) : '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-rose-600 dark:text-rose-400 font-medium">
                                    {{ $entry->credit_amount > 0 ? number_format((float) $entry->credit_amount, 2) : '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold">{{ number_format($running, 2) }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    @if($entry->voucher)
                                        <div class="inline-flex items-center gap-1">
                                            <a
                                                href="{{ route('cashbook.index', ['date' => $date, 'edit' => $entry->voucher->voucher_no]) }}"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500"
                                                title="Edit"
                                            >
                                                <i class="ri-edit-line"></i>
                                            </a>
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('vouchers.print', $entry->voucher->voucher_no) }}', 'Voucher {{ $entry->voucher->voucher_no }}')"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500"
                                                title="Print"
                                            >
                                                <i class="ri-printer-line"></i>
                                            </button>
                                            <form method="POST" action="{{ route('cashbook.destroy', $entry->voucher->voucher_no) }}" onsubmit="return confirm('Delete cashbook entry {{ $entry->voucher->voucher_no }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-500 hover:border-rose-500" title="Delete">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-400">No cashbook entries for {{ $date }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
