@extends(($printMode ?? false) ? 'layouts.print' : 'layouts.dashboard')

@if($printMode ?? false)
    @section('title', 'SRB Tax Invoices Register')

    @section('content')
        <x-brand.print-header title="SRB Tax Invoices Register" :number="$invoices->total() . ' Records'" />

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Invoice #</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Ref #</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Party</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Bill Amt</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">SRB Tax</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Invoice Amt</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">WHT</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Net Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1.5 font-semibold">{{ $inv->invoice_no }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 tabular-nums">{{ $inv->invoice_date?->format('d M Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $inv->reference_no ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $inv->partyAccount?->account_title ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $inv->bill_amount, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $inv->tax_amount, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $inv->invoice_amount, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $inv->withholding_tax_amount, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums font-semibold">{{ number_format((float) $inv->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No SRB invoices found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endsection
@else
    @section('title', 'SRB Tax Invoices')

    @section('content')
        <div x-data="srbInvoicesPage" class="space-y-5">
            {{-- Header --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">SRB Tax Invoices</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage Sindh Revenue Board sales tax invoices, automatic JV postings, and tax defaults.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onclick="window.openCurrentPrintModal('SRB Tax Invoices')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print</span>
                    </button>
                    <button
                        type="button"
                        @click="openSettings()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-settings-4-line text-sm"></i>
                        <span>SRB Settings</span>
                    </button>
                    <button
                        type="button"
                        @click="openCreate()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-add-line text-sm"></i>
                        <span>New SRB Invoice</span>
                    </button>
                </div>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('srb-invoices.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                        <div class="relative">
                            <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input
                                type="text"
                                name="search"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="Invoice #, Reference #, Party, Description..."
                                class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Party</label>
                        <select name="party_account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Parties</option>
                            @foreach($parties as $party)
                                <option value="{{ $party->id }}" @selected(($filters['party_account_id'] ?? null) == $party->id)>
                                    {{ $party->account_title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                        <input
                            type="date"
                            name="date_from"
                            value="{{ $filters['date_from'] ?? '' }}"
                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                        <input
                            type="date"
                            name="date_to"
                            value="{{ $filters['date_to'] ?? '' }}"
                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                            <i class="ri-filter-3-line"></i>
                            <span>Filter</span>
                        </button>
                        <a href="{{ route('srb-invoices.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500">
                            Clear
                        </a>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300">
                            <tr>
                                <th class="px-3.5 py-2.5 font-semibold">Invoice #</th>
                                <th class="px-3.5 py-2.5 font-semibold">Date</th>
                                <th class="px-3.5 py-2.5 font-semibold">Party</th>
                                <th class="px-3.5 py-2.5 font-semibold">Ref / JV</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Bill Amt</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">SRB Tax</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Invoice Amt</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">WHT</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Net Total</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($invoices as $inv)
                                @php
                                    $editPayload = [
                                        'id' => $inv->id,
                                        'invoice_no' => $inv->invoice_no,
                                        'invoice_date' => $inv->invoice_date?->toDateString(),
                                        'reference_no' => $inv->reference_no ?? '',
                                        'party_account_id' => $inv->party_account_id,
                                        'bill_amount' => (float) $inv->bill_amount,
                                        'tax_rate' => (float) $inv->tax_rate,
                                        'withholding_tax_rate' => (float) $inv->withholding_tax_rate,
                                        'description' => $inv->description,
                                        'narration' => $inv->narration ?? '',
                                        'update_url' => route('srb-invoices.update', $inv->invoice_no),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-3.5 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{{ $inv->invoice_no }}</td>
                                    <td class="px-3.5 py-2.5 tabular-nums text-slate-600 dark:text-slate-300">{{ $inv->invoice_date?->format('d M Y') }}</td>
                                    <td class="px-3.5 py-2.5">
                                        <div class="font-medium text-slate-900 dark:text-slate-100">{{ $inv->partyAccount?->account_title ?? '-' }}</div>
                                        @if($inv->partyAccount?->s_tax_no)
                                            <div class="text-[11px] text-slate-500">SNTN: {{ $inv->partyAccount->s_tax_no }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-slate-600 dark:text-slate-300">
                                        <div>{{ $inv->reference_no ?: '-' }}</div>
                                        @if($inv->voucher)
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 text-[10px] rounded bg-accent-soft text-accent-600 dark:text-accent-400 font-medium">
                                                {{ $inv->voucher->voucher_no }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">{{ number_format((float) $inv->bill_amount, 2) }}</td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <div>{{ number_format((float) $inv->tax_amount, 2) }}</div>
                                        <div class="text-[10px] text-slate-400">{{ number_format((float) $inv->tax_rate, 2) }}%</div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums font-medium">{{ number_format((float) $inv->invoice_amount, 2) }}</td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <div>{{ number_format((float) $inv->withholding_tax_amount, 2) }}</div>
                                        <div class="text-[10px] text-slate-400">{{ number_format((float) $inv->withholding_tax_rate, 2) }}%</div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums font-bold text-slate-900 dark:text-slate-100">{{ number_format((float) $inv->total_amount, 2) }}</td>
                                    <td class="px-3.5 py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('srb-invoices.print', $inv->invoice_no) }}', 'SRB Invoice {{ $inv->invoice_no }}')"
                                                title="Print SRB Invoice"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-printer-line"></i>
                                            </button>
                                            <button
                                                type="button"
                                                @click="openEdit({{ Js::from($editPayload) }})"
                                                title="Edit Invoice"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-edit-line"></i>
                                            </button>
                                            <form method="POST" action="{{ route('srb-invoices.destroy', $inv->invoice_no) }}" onsubmit="return confirm('Delete SRB Invoice {{ $inv->invoice_no }} and its JV?')" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    title="Delete Invoice"
                                                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-rose-500 hover:text-rose-500"
                                                >
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                        No SRB tax invoices found. Click "New SRB Invoice" to create one.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($invoices->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                        {{ $invoices->links() }}
                    </div>
                @endif
            </div>

            {{-- Create / Edit Modal --}}
            <div x-show="formModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
                <div @click.outside="formModalOpen = false" class="w-full max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="isEditing ? 'Edit SRB Tax Invoice' : 'New SRB Tax Invoice'"></h3>
                        <button type="button" @click="formModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <form method="POST" :action="formAction" class="p-5 space-y-4">
                        @csrf
                        <template x-if="isEditing">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Invoice #</label>
                                <input type="text" name="invoice_no" x-model="form.invoice_no" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Invoice Date</label>
                                <input type="date" name="invoice_date" x-model="form.invoice_date" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Reference / Bill #</label>
                                <input type="text" name="reference_no" x-model="form.reference_no" placeholder="Optional" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Party Account</label>
                            <select name="party_account_id" x-model="form.party_account_id" required data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                                <option value="">Select Party...</option>
                                @foreach($parties as $party)
                                    <option value="{{ $party->id }}">{{ $party->account_code }} - {{ $party->account_title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Bill Amount (Excl. Tax)</label>
                                <input type="number" step="0.01" min="0.01" name="bill_amount" x-model.number="form.bill_amount" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Tax Rate (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="tax_rate" x-model.number="form.tax_rate" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Withholding (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="withholding_tax_rate" x-model.number="form.withholding_tax_rate" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 tabular-nums">
                            </div>
                        </div>

                        {{-- Live Calculation Summary --}}
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div>
                                <div class="text-[11px] text-slate-500">SRB Tax Amount</div>
                                <div class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums" x-text="formatMoney(calc.tax_amount)"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-500">Invoice Amount</div>
                                <div class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums" x-text="formatMoney(calc.invoice_amount)"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-500">Withholding Tax</div>
                                <div class="font-semibold text-amber-600 dark:text-amber-400 tabular-nums" x-text="formatMoney(calc.withholding_tax_amount)"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-500">Net Receivable</div>
                                <div class="font-bold text-accent-600 dark:text-accent-400 tabular-nums" x-text="formatMoney(calc.total_amount)"></div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Description</label>
                            <input type="text" name="description" x-model="form.description" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Narration / Notes</label>
                            <textarea name="narration" x-model="form.narration" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <button type="button" @click="formModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                                <i class="ri-save-line"></i>
                                <span x-text="isEditing ? 'Update Invoice' : 'Create & Post JV'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- SRB Settings Modal --}}
            <div x-show="settingsModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
                <div @click.outside="settingsModalOpen = false" class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">SRB Tax &amp; Accounting Settings</h3>
                        <button type="button" @click="settingsModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('srb-invoices.settings') }}" class="p-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Company Name</label>
                                <input type="text" name="company_name" value="{{ $settings->company_name }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Company Phone</label>
                                <input type="text" name="company_phone" value="{{ $settings->company_phone }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Company Email</label>
                                <input type="email" name="company_email" value="{{ $settings->company_email }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Company Address</label>
                                <input type="text" name="company_address" value="{{ $settings->company_address }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Registration # (SNTN)</label>
                                <input type="text" name="srb_registration_no" value="{{ $settings->srb_registration_no }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">NTN #</label>
                                <input type="text" name="ntn_no" value="{{ $settings->ntn_no }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Next Invoice Sequence</label>
                                <input type="number" min="1" name="next_invoice_no" value="{{ $settings->next_invoice_no }}" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Default SRB Tax Rate (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ $settings->tax_rate }}" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Default WHT Rate (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="withholding_tax_rate" value="{{ $settings->withholding_tax_rate }}" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Bill / Revenue Account</label>
                                <select name="default_bill_account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <option value="">Auto (5.1.2 / 5.1.1)</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" @selected($settings->default_bill_account_id == $acc->id)>{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                    @endforeach
                                </select>
                                <select name="default_bill_amount_type" data-no-search="1" class="mt-1.5 w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <option value="CR" @selected($settings->default_bill_amount_type === 'CR')>CR (Credit)</option>
                                    <option value="DR" @selected($settings->default_bill_amount_type === 'DR')>DR (Debit)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Tax Account</label>
                                <select name="default_srb_account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <option value="">Auto (4.2.1)</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" @selected($settings->default_srb_account_id == $acc->id)>{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                    @endforeach
                                </select>
                                <select name="default_srb_amount_type" data-no-search="1" class="mt-1.5 w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <option value="DR" @selected($settings->default_srb_amount_type === 'DR')>DR (Debit)</option>
                                    <option value="CR" @selected($settings->default_srb_amount_type === 'CR')>CR (Credit)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Withholding Account</label>
                                <select name="default_withholding_account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <option value="">Auto (4.2.1)</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" @selected($settings->default_withholding_account_id == $acc->id)>{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                    @endforeach
                                </select>
                                <select name="default_withholding_amount_type" data-no-search="1" class="mt-1.5 w-full px-3 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <option value="CR" @selected($settings->default_withholding_amount_type === 'CR')>CR (Credit)</option>
                                    <option value="DR" @selected($settings->default_withholding_amount_type === 'DR')>DR (Debit)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Default Service Description</label>
                            <input type="text" name="fixed_description" value="{{ $settings->fixed_description }}" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                            <button type="button" @click="settingsModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                                <i class="ri-save-line"></i>
                                <span>Save Settings</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endsection

    @push('scripts')
        <script>
            (() => {
                const defaults = {
                    nextInvoiceNo: @json($nextInvoiceNo),
                    today: @json(now()->toDateString()),
                    taxRate: @json((float) $settings->tax_rate),
                    whtRate: @json((float) $settings->withholding_tax_rate),
                    fixedDescription: @json($settings->fixed_description),
                    storeUrl: @json(route('srb-invoices.store')),
                };

                const register = () => {
                    Alpine.data('srbInvoicesPage', () => ({
                        formModalOpen: false,
                        settingsModalOpen: false,
                        isEditing: false,
                        formAction: defaults.storeUrl,
                        form: {
                            invoice_no: defaults.nextInvoiceNo,
                            invoice_date: defaults.today,
                            reference_no: '',
                            party_account_id: '',
                            bill_amount: 0,
                            tax_rate: defaults.taxRate,
                            withholding_tax_rate: defaults.whtRate,
                            description: defaults.fixedDescription,
                            narration: '',
                        },
                        get calc() {
                            const bill = Math.max(0, Number(this.form.bill_amount) || 0);
                            const taxRate = Math.max(0, Number(this.form.tax_rate) || 0);
                            const whtRate = Math.max(0, Number(this.form.withholding_tax_rate) || 0);
                            const taxAmount = Math.round(bill * (taxRate / 100) * 100) / 100;
                            const invoiceAmount = Math.round((bill + taxAmount) * 100) / 100;
                            const whtAmount = Math.round(taxAmount * (whtRate / 100) * 100) / 100;
                            const totalAmount = Math.round((invoiceAmount - whtAmount) * 100) / 100;
                            return {
                                tax_amount: taxAmount,
                                invoice_amount: invoiceAmount,
                                withholding_tax_amount: whtAmount,
                                total_amount: totalAmount,
                            };
                        },
                        formatMoney(val) {
                            return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        },
                        openCreate() {
                            this.isEditing = false;
                            this.formAction = defaults.storeUrl;
                            this.form = {
                                invoice_no: defaults.nextInvoiceNo,
                                invoice_date: defaults.today,
                                reference_no: '',
                                party_account_id: '',
                                bill_amount: 0,
                                tax_rate: defaults.taxRate,
                                withholding_tax_rate: defaults.whtRate,
                                description: defaults.fixedDescription,
                                narration: '',
                            };
                            this.formModalOpen = true;
                        },
                        openEdit(item) {
                            this.isEditing = true;
                            this.formAction = item.update_url;
                            this.form = {
                                invoice_no: item.invoice_no,
                                invoice_date: item.invoice_date,
                                reference_no: item.reference_no || '',
                                party_account_id: String(item.party_account_id || ''),
                                bill_amount: Number(item.bill_amount || 0),
                                tax_rate: Number(item.tax_rate || 0),
                                withholding_tax_rate: Number(item.withholding_tax_rate || 0),
                                description: item.description || defaults.fixedDescription,
                                narration: item.narration || '',
                            };
                            this.formModalOpen = true;
                        },
                        openSettings() {
                            this.settingsModalOpen = true;
                        },
                    }));
                };

                if (window.Alpine) {
                    register();
                } else {
                    document.addEventListener('alpine:init', register);
                }
            })();
        </script>
    @endpush
@endif
