@extends('layouts.dashboard')

@section('title', $voucher ? "Edit Voucher {$voucher->voucher_no}" : "New {$voucherType} Voucher")

@section('content')
    @php
        $isEdit = $voucher !== null;
        $typeLabels = [
            'JV' => 'Journal Voucher (JV)',
            'CV' => 'Credit / Receipt Voucher (CV)',
            'DV' => 'Debit / Payment Voucher (DV)',
        ];

        $initialLines = [];
        if ($isEdit) {
            foreach ($voucher->entries as $entry) {
                if ($voucherType === 'CV' && $entry->credit_amount <= 0) {
                    continue;
                }
                if ($voucherType === 'DV' && $entry->debit_amount <= 0) {
                    continue;
                }
                $initialLines[] = [
                    'account_id' => (string) $entry->account_id,
                    'debit_amount' => (float) $entry->debit_amount,
                    'credit_amount' => (float) $entry->credit_amount,
                    'amount' => $voucherType === 'CV' ? (float) $entry->credit_amount : (float) $entry->debit_amount,
                    'description' => (string) ($entry->description ?? ''),
                ];
            }
        }
        if (count($initialLines) === 0) {
            $initialLines = $voucherType === 'JV'
                ? [
                    ['account_id' => '', 'debit_amount' => 0, 'credit_amount' => 0, 'amount' => 0, 'description' => ''],
                    ['account_id' => '', 'debit_amount' => 0, 'credit_amount' => 0, 'amount' => 0, 'description' => ''],
                ]
                : [
                    ['account_id' => '', 'debit_amount' => 0, 'credit_amount' => 0, 'amount' => 0, 'description' => ''],
                ];
        }
    @endphp

    <div x-data="voucherForm" class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                    {{ $isEdit ? "Edit {$voucher->voucher_no}" : ($typeLabels[$voucherType] ?? 'New Voucher') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($voucherType === 'JV')
                        Enter balanced Debit and Credit lines. Total Debit must equal Total Credit.
                    @elseif($voucherType === 'CV')
                        Select receiving Bank/Cash account and credit party/revenue accounts.
                    @else
                        Select paying Bank/Cash account and debit expense/party accounts.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if(! $isEdit)
                    @foreach(['JV', 'CV', 'DV'] as $tabType)
                        <a
                            href="{{ route('vouchers.create', ['type' => $tabType]) }}"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $voucherType === $tabType ? 'bg-accent-500 text-white border-accent-500' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-accent-500' }}"
                        >
                            {{ $tabType }}
                        </a>
                    @endforeach
                @endif
                <a
                    href="{{ route('vouchers.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500"
                >
                    <i class="ri-arrow-left-line text-sm"></i>
                    <span>Back to Vouchers</span>
                </a>
            </div>
        </div>

        {{-- Form --}}
        <form
            method="POST"
            action="{{ $isEdit ? route('vouchers.update', $voucher->voucher_no) : route('vouchers.store') }}"
            class="space-y-5"
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @else
                <input type="hidden" name="voucher_type" value="{{ $voucherType }}" />
            @endif

            {{-- Voucher Meta --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Voucher #</label>
                        <input
                            type="text"
                            name="voucher_no"
                            value="{{ old('voucher_no', $nextVoucherNo) }}"
                            {{ $isEdit ? 'readonly' : '' }}
                            class="w-full px-3 py-2 text-xs font-mono rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Voucher Date *</label>
                        <input
                            type="date"
                            name="voucher_date"
                            value="{{ old('voucher_date', $voucher?->voucher_date?->toDateString() ?? now()->toDateString()) }}"
                            required
                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>

                    @if($voucherType !== 'JV')
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Bank / Cash Account *</label>
                            <select
                                name="bank_account_id"
                                required
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                <option value="">Select Bank / Cash...</option>
                                @foreach($bankAccounts as $bank)
                                    <option value="{{ $bank->id }}" @selected((int) old('bank_account_id', $voucher?->bank_account_id) === $bank->id)>
                                        {{ $bank->account_code }} - {{ $bank->account_title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Cheque #</label>
                            <input
                                type="text"
                                name="cheque_no"
                                value="{{ old('cheque_no', $voucher?->cheque_no ?? '') }}"
                                placeholder="Optional cheque reference"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    @endif

                    <div class="{{ $voucherType === 'JV' ? 'sm:col-span-2' : 'sm:col-span-2 lg:col-span-4' }}">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Narration</label>
                        <input
                            type="text"
                            name="narration"
                            value="{{ old('narration', $voucher?->narration ?? '') }}"
                            placeholder="Overall voucher description..."
                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
            </div>

            {{-- Lines Table --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3 border-b border-slate-200 dark:border-slate-800">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Voucher Lines</h2>
                    <button
                        type="button"
                        @click="addLine()"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-add-line text-sm"></i>
                        <span>Add Line</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold w-1/3">Account *</th>
                                <th class="px-4 py-2.5 font-semibold">Description</th>
                                @if($voucherType === 'JV')
                                    <th class="px-4 py-2.5 font-semibold text-right w-36">Debit</th>
                                    <th class="px-4 py-2.5 font-semibold text-right w-36">Credit</th>
                                @else
                                    <th class="px-4 py-2.5 font-semibold text-right w-40">Amount</th>
                                @endif
                                <th class="px-4 py-2.5 font-semibold text-center w-16">Remove</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            <template x-for="(line, index) in lines" :key="index">
                                <tr>
                                    <td class="px-4 py-2">
                                        <select
                                            :name="`lines[${index}][account_id]`"
                                            x-model="line.account_id"
                                            data-no-search="1"
                                            required
                                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        >
                                            <option value="">Select Account...</option>
                                            @foreach($accounts as $acc)
                                                <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-2">
                                        <input
                                            type="text"
                                            :name="`lines[${index}][description]`"
                                            x-model="line.description"
                                            placeholder="Line description"
                                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        />
                                    </td>
                                    @if($voucherType === 'JV')
                                        <td class="px-4 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :name="`lines[${index}][debit_amount]`"
                                                x-model.number="line.debit_amount"
                                                @input="if (line.debit_amount > 0) line.credit_amount = 0"
                                                class="w-full px-3 py-2 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                            />
                                        </td>
                                        <td class="px-4 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :name="`lines[${index}][credit_amount]`"
                                                x-model.number="line.credit_amount"
                                                @input="if (line.credit_amount > 0) line.debit_amount = 0"
                                                class="w-full px-3 py-2 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                            />
                                        </td>
                                    @else
                                        <td class="px-4 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                :name="`lines[${index}][amount]`"
                                                x-model.number="line.amount"
                                                required
                                                class="w-full px-3 py-2 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                            />
                                        </td>
                                    @endif
                                    <td class="px-4 py-2 text-center">
                                        <button
                                            type="button"
                                            @click="removeLine(index)"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-400 hover:text-rose-600 hover:border-rose-400"
                                        >
                                            <i class="ri-delete-bin-line text-sm"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-800 font-semibold">
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-right text-slate-600 dark:text-slate-300">
                                    Total
                                    @if($voucherType === 'JV')
                                        <span
                                            class="ml-2 text-[11px] font-medium"
                                            :class="isBalanced() ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                            x-text="isBalanced() ? '(Balanced)' : '(Unbalanced)'"
                                        ></span>
                                    @endif
                                </td>
                                @if($voucherType === 'JV')
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-900 dark:text-slate-100" x-text="totalDebit().toFixed(2)"></td>
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-900 dark:text-slate-100" x-text="totalCredit().toFixed(2)"></td>
                                @else
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-900 dark:text-slate-100" x-text="totalAmount().toFixed(2)"></td>
                                @endif
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <a
                    href="{{ route('vouchers.index') }}"
                    class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-slate-400"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-save-line text-sm"></i>
                    <span>{{ $isEdit ? 'Update Voucher' : 'Save Voucher' }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('voucherForm', () => ({
        voucherType: @json($voucherType),
        lines: @json($initialLines),
        addLine() {
            this.lines.push({ account_id: '', debit_amount: 0, credit_amount: 0, amount: 0, description: '' });
        },
        removeLine(index) {
            const minLines = this.voucherType === 'JV' ? 2 : 1;
            if (this.lines.length <= minLines) return;
            this.lines.splice(index, 1);
        },
        totalDebit() {
            return this.lines.reduce((sum, l) => sum + (parseFloat(l.debit_amount) || 0), 0);
        },
        totalCredit() {
            return this.lines.reduce((sum, l) => sum + (parseFloat(l.credit_amount) || 0), 0);
        },
        totalAmount() {
            return this.lines.reduce((sum, l) => sum + (parseFloat(l.amount) || 0), 0);
        },
        isBalanced() {
            const dr = this.totalDebit();
            const cr = this.totalCredit();
            return dr > 0 && Math.abs(dr - cr) < 0.01;
        },
    }));
});
</script>
@endpush
