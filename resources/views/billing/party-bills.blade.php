@extends(($printMode ?? false) ? 'layouts.print' : 'layouts.dashboard')

@if($printMode ?? false)
    @section('title', 'Party Bills Register')

    @section('content')
        <x-brand.print-header title="Party Bills Register" :number="$bills->total() . ' Bills'" />

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Bill #</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Party</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Period</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Bilties</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Sub Total</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">SRB</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Grand Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bills as $bill)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1.5 font-semibold">{{ $bill->bill_no }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 tabular-nums">{{ $bill->bill_date?->format('d M Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $bill->party?->account_title ?? '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">
                            @if($bill->billing_mode === 'monthly' && $bill->billing_month)
                                {{ $bill->billing_month }}
                            @elseif($bill->period_start || $bill->period_end)
                                {{ $bill->period_start?->format('d M Y') }} - {{ $bill->period_end?->format('d M Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ $bill->bilties_count }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->sub_total, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $bill->srb_amount, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums font-semibold">{{ number_format((float) $bill->grand_total, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No party bills found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endsection
@else
    @section('title', 'Party Bills')

    @section('content')
        <div x-data="partyBillsPage" class="space-y-5">
            {{-- Header --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Party Bills</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Generate consolidated monthly or date-range freight bills with home delivery &amp; SRB tax.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onclick="window.openCurrentPrintModal('Party Bills')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print</span>
                    </button>
                    <button
                        type="button"
                        @click="openCreate()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-add-line text-sm"></i>
                        <span>New Party Bill</span>
                    </button>
                </div>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('party-bills.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end">
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                        <div class="relative">
                            <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input
                                type="text"
                                name="search"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="Bill #, Party, Title, Notes..."
                                class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Party</label>
                        <select name="party_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Parties</option>
                            @foreach($parties as $party)
                                <option value="{{ $party->id }}" @selected(($filters['party_id'] ?? null) == $party->id)>{{ $party->account_title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Mode</label>
                        <select name="billing_mode" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Modes</option>
                            <option value="range" @selected(($filters['billing_mode'] ?? '') === 'range')>Date Range</option>
                            <option value="monthly" @selected(($filters['billing_mode'] ?? '') === 'monthly')>Monthly</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                            <i class="ri-filter-3-line"></i>
                            <span>Filter</span>
                        </button>
                        <a href="{{ route('party-bills.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500">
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
                                <th class="px-3.5 py-2.5 font-semibold">Bill #</th>
                                <th class="px-3.5 py-2.5 font-semibold">Date</th>
                                <th class="px-3.5 py-2.5 font-semibold">Party</th>
                                <th class="px-3.5 py-2.5 font-semibold">Period / Mode</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Bilties</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Sub Total</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">SRB</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Grand Total</th>
                                <th class="px-3.5 py-2.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($bills as $bill)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-3.5 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{{ $bill->bill_no }}</td>
                                    <td class="px-3.5 py-2.5 tabular-nums text-slate-600 dark:text-slate-300">{{ $bill->bill_date?->format('d M Y') }}</td>
                                    <td class="px-3.5 py-2.5">
                                        <div class="font-medium text-slate-900 dark:text-slate-100">{{ $bill->party?->account_title ?? '-' }}</div>
                                        @if($bill->invoice_title)
                                            <div class="text-[11px] text-slate-500">{{ $bill->invoice_title }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-slate-600 dark:text-slate-300">
                                        <span class="inline-block px-1.5 py-0.5 text-[10px] rounded bg-slate-100 dark:bg-slate-800 uppercase font-medium">{{ $bill->billing_mode }}</span>
                                        <span class="ml-1">
                                            @if($bill->billing_mode === 'monthly' && $bill->billing_month)
                                                {{ $bill->billing_month }}
                                            @elseif($bill->period_start || $bill->period_end)
                                                {{ $bill->period_start?->format('d M') }} - {{ $bill->period_end?->format('d M Y') }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <div>{{ $bill->bilties_count }}</div>
                                        <div class="text-[10px] text-slate-400">Qty: {{ number_format((float) $bill->total_qty, 0) }}</div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <div>{{ number_format((float) $bill->sub_total, 2) }}</div>
                                        @if($bill->has_home_delivery)
                                            <div class="text-[10px] text-slate-400">HD: {{ number_format((float) $bill->total_home_delivery, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums">
                                        <div>{{ number_format((float) $bill->srb_amount, 2) }}</div>
                                        <div class="text-[10px] text-slate-400">{{ number_format((float) $bill->srb_percentage, 2) }}%</div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right tabular-nums font-bold text-slate-900 dark:text-slate-100">{{ number_format((float) $bill->grand_total, 2) }}</td>
                                    <td class="px-3.5 py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('party-bills.print', $bill->bill_no) }}', 'Party Bill {{ $bill->bill_no }}')"
                                                title="Print Party Bill"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-printer-line"></i>
                                            </button>
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('party-bills.print-city', $bill->bill_no) }}', 'City-Wise Bill {{ $bill->bill_no }}')"
                                                title="Print City-Wise Report"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-map-pin-2-line"></i>
                                            </button>
                                            <button
                                                type="button"
                                                @click="openEdit('{{ route('party-bills.edit-data', $bill->bill_no) }}', '{{ route('party-bills.update', $bill->bill_no) }}')"
                                                title="Edit Bill"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-edit-line"></i>
                                            </button>
                                            <form method="POST" action="{{ route('party-bills.destroy', $bill->bill_no) }}" onsubmit="return confirm('Delete Party Bill {{ $bill->bill_no }}? Bilties will be unlinked.')" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    title="Delete Bill"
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
                                    <td colspan="9" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                        No party bills found. Click "New Party Bill" to generate one.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($bills->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                        {{ $bills->links() }}
                    </div>
                @endif
            </div>

            {{-- Create / Edit Modal --}}
            <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 md:p-6">
                <div @click.outside="modalOpen = false" class="w-full max-w-6xl max-h-[92vh] flex flex-col rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="isEditing ? ('Edit Party Bill ' + editingBillNo) : 'Create Party Bill'"></h3>
                        <button type="button" @click="modalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <form method="POST" :action="formAction" class="flex-1 flex flex-col overflow-hidden">
                        @csrf
                        <template x-if="isEditing">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="p-5 overflow-y-auto space-y-4 flex-1">
                            {{-- Parameters Row --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                                <div class="lg:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Party Account</label>
                                    <select name="party_id" x-model="form.party_id" @change="onPartyChange()" required data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                        <option value="">Select Party...</option>
                                        @foreach($parties as $party)
                                            <option value="{{ $party->id }}">{{ $party->account_code }} - {{ $party->account_title }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Bill Date</label>
                                    <input type="date" name="bill_date" x-model="form.bill_date" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Billing Mode</label>
                                    <select name="billing_mode" x-model="form.billing_mode" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                        <option value="range">Date Range</option>
                                        <option value="monthly">Monthly</option>
                                    </select>
                                </div>

                                <template x-if="form.billing_mode === 'monthly'">
                                    <div>
                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Billing Month</label>
                                        <input type="month" name="billing_month" x-model="form.billing_month" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    </div>
                                </template>

                                <template x-if="form.billing_mode === 'range'">
                                    <div class="grid grid-cols-2 gap-2 lg:col-span-2">
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Period Start</label>
                                            <input type="date" name="period_start" x-model="form.period_start" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Period End</label>
                                            <input type="date" name="period_end" x-model="form.period_end" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                        </div>
                                    </div>
                                </template>

                                <div>
                                    <button type="button" @click="loadPreview()" :disabled="loadingPreview || !form.party_id" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 disabled:opacity-50 text-white text-xs font-medium">
                                        <i class="ri-refresh-line" :class="loadingPreview ? 'animate-spin' : ''"></i>
                                        <span>Load Bilties</span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Tax (%)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="srb_percentage" x-model.number="form.srb_percentage" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 tabular-nums">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Invoice Title (Optional)</label>
                                    <input type="text" name="invoice_title" x-model="form.invoice_title" placeholder="e.g. Monthly Freight Bill" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Notes (Optional)</label>
                                    <input type="text" name="notes" x-model="form.notes" placeholder="Internal or print remarks..." class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                </div>
                            </div>

                            {{-- Bilties Selection Table --}}
                            <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                                <div class="px-3.5 py-2 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">
                                        Unbilled Bilties (<span x-text="selectedIds.length"></span> / <span x-text="rows.length"></span> selected)
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="selectAll()" class="text-accent-600 dark:text-accent-400 hover:underline font-medium">Select All</button>
                                        <span class="text-slate-300">|</span>
                                        <button type="button" @click="deselectAll()" class="text-slate-500 hover:underline font-medium">Deselect All</button>
                                    </div>
                                </div>
                                <div class="max-h-72 overflow-y-auto">
                                    <table class="w-full text-xs text-left">
                                        <thead class="bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800 sticky top-0">
                                            <tr>
                                                <th class="px-2.5 py-2 w-8"></th>
                                                <th class="px-2.5 py-2 font-semibold">Bilty #</th>
                                                <th class="px-2.5 py-2 font-semibold">Date</th>
                                                <th class="px-2.5 py-2 font-semibold">City</th>
                                                <th class="px-2.5 py-2 font-semibold">Items</th>
                                                <th class="px-2.5 py-2 font-semibold text-right">Qty</th>
                                                <th class="px-2.5 py-2 font-semibold text-right">Weight</th>
                                                <th class="px-2.5 py-2 font-semibold text-right">Freight</th>
                                                <th class="px-2.5 py-2 font-semibold text-right w-28">Home Del.</th>
                                                <th class="px-2.5 py-2 font-semibold text-right">Line Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            <template x-for="row in rows" :key="row.id">
                                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                                    <td class="px-2.5 py-2 text-center">
                                                        <input type="checkbox" name="bilty_ids[]" :value="row.id" x-model="selectedIds" class="rounded border-slate-300 text-accent-500 focus:ring-accent-500">
                                                    </td>
                                                    <td class="px-2.5 py-2 font-semibold" x-text="row.bilty_no"></td>
                                                    <td class="px-2.5 py-2 tabular-nums text-slate-500" x-text="row.bilty_date"></td>
                                                    <td class="px-2.5 py-2" x-text="row.city_name"></td>
                                                    <td class="px-2.5 py-2 max-w-[200px] truncate" :title="row.items_summary" x-text="row.items_summary || '-'"></td>
                                                    <td class="px-2.5 py-2 text-right tabular-nums" x-text="row.qty"></td>
                                                    <td class="px-2.5 py-2 text-right tabular-nums" x-text="row.weight"></td>
                                                    <td class="px-2.5 py-2 text-right tabular-nums" x-text="formatMoney(row.freight)"></td>
                                                    <td class="px-2.5 py-2 text-right">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            :name="'home_delivery_data[' + row.id + ']'"
                                                            x-model.number="row.home_delivery"
                                                            class="w-24 px-2 py-1 text-right text-xs rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 tabular-nums"
                                                        >
                                                    </td>
                                                    <td class="px-2.5 py-2 text-right tabular-nums font-semibold" x-text="formatMoney(Number(row.freight || 0) + Number(row.home_delivery || 0))"></td>
                                                </tr>
                                            </template>
                                            <template x-if="rows.length === 0">
                                                <tr>
                                                    <td colspan="10" class="px-4 py-8 text-center text-slate-500">
                                                        Select a party and click "Load Bilties" to preview unbilled bilties.
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Summary & Actions Footer --}}
                        <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 flex flex-wrap items-center justify-between gap-4 shrink-0">
                            <div class="flex flex-wrap items-center gap-5 text-xs">
                                <div>
                                    <span class="text-slate-500">Freight:</span>
                                    <span class="font-semibold tabular-nums ml-1" x-text="formatMoney(summary.freight_total)"></span>
                                </div>
                                <div>
                                    <span class="text-slate-500">Home Del:</span>
                                    <span class="font-semibold tabular-nums ml-1" x-text="formatMoney(summary.total_home_delivery)"></span>
                                </div>
                                <div>
                                    <span class="text-slate-500">Sub Total:</span>
                                    <span class="font-semibold tabular-nums ml-1" x-text="formatMoney(summary.sub_total)"></span>
                                </div>
                                <div>
                                    <span class="text-slate-500">SRB (<span x-text="form.srb_percentage || 0"></span>%):</span>
                                    <span class="font-semibold tabular-nums ml-1" x-text="formatMoney(summary.srb_amount)"></span>
                                </div>
                                <div class="text-sm">
                                    <span class="text-slate-600 dark:text-slate-300 font-medium">Grand Total:</span>
                                    <span class="font-bold text-accent-600 dark:text-accent-400 tabular-nums ml-1" x-text="formatMoney(summary.grand_total)"></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                                <button type="submit" :disabled="selectedIds.length === 0" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 disabled:opacity-50 text-white text-xs font-medium">
                                    <i class="ri-save-line"></i>
                                    <span x-text="isEditing ? 'Update Party Bill' : 'Generate Party Bill'"></span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endsection

    @push('scripts')
        <script>
            (() => {
                const partiesMap = @json($parties->keyBy('id'));
                const previewUrl = @json(route('party-bills.preview'));
                const storeUrl = @json(route('party-bills.store'));
                const today = @json(now()->toDateString());
                const currentMonth = @json(now()->format('Y-m'));

                const register = () => {
                    Alpine.data('partyBillsPage', () => ({
                        modalOpen: false,
                        isEditing: false,
                        editingBillId: null,
                        editingBillNo: '',
                        loadingPreview: false,
                        formAction: storeUrl,
                        rows: [],
                        selectedIds: [],
                        form: {
                            party_id: '',
                            bill_date: today,
                            billing_mode: 'range',
                            billing_month: currentMonth,
                            period_start: '',
                            period_end: today,
                            srb_percentage: 0,
                            invoice_title: '',
                            notes: '',
                        },
                        get summary() {
                            const selectedSet = new Set(this.selectedIds.map(id => Number(id)));
                            let freight = 0;
                            let hd = 0;
                            for (const r of this.rows) {
                                if (selectedSet.has(Number(r.id))) {
                                    freight += Number(r.freight || 0);
                                    hd += Number(r.home_delivery || 0);
                                }
                            }
                            const subTotal = Math.round((freight + hd) * 100) / 100;
                            const srbPct = Math.max(0, Number(this.form.srb_percentage || 0));
                            const srbAmt = Math.round(subTotal * (srbPct / 100));
                            const grandTotal = Math.round((subTotal + srbAmt) * 100) / 100;
                            return {
                                freight_total: freight,
                                total_home_delivery: hd,
                                sub_total: subTotal,
                                srb_amount: srbAmt,
                                grand_total: grandTotal,
                            };
                        },
                        formatMoney(val) {
                            return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        },
                        onPartyChange() {
                            const p = partiesMap[this.form.party_id];
                            if (p) {
                                this.form.srb_percentage = p.is_srb_party ? Number(p.srb_percentage || 0) : 0;
                            }
                            this.rows = [];
                            this.selectedIds = [];
                        },
                        openCreate() {
                            this.isEditing = false;
                            this.editingBillId = null;
                            this.editingBillNo = '';
                            this.formAction = storeUrl;
                            this.rows = [];
                            this.selectedIds = [];
                            this.form = {
                                party_id: '',
                                bill_date: today,
                                billing_mode: 'range',
                                billing_month: currentMonth,
                                period_start: '',
                                period_end: today,
                                srb_percentage: 0,
                                invoice_title: '',
                                notes: '',
                            };
                            this.modalOpen = true;
                        },
                        async openEdit(editUrl, updateUrl) {
                            this.isEditing = true;
                            this.formAction = updateUrl;
                            this.loadingPreview = true;
                            this.modalOpen = true;
                            try {
                                const res = await fetch(editUrl, { headers: { 'Accept': 'application/json' } });
                                const json = await res.json();
                                const bill = json.data.bill;
                                const preview = json.data.preview;
                                this.editingBillId = bill.id;
                                this.editingBillNo = bill.bill_no;
                                this.form = {
                                    party_id: String(bill.party_id),
                                    bill_date: bill.bill_date,
                                    billing_mode: bill.billing_mode,
                                    billing_month: bill.billing_month || currentMonth,
                                    period_start: bill.period_start || '',
                                    period_end: bill.period_end || '',
                                    srb_percentage: Number(bill.srb_percentage || 0),
                                    invoice_title: bill.invoice_title || '',
                                    notes: bill.notes || '',
                                };
                                this.rows = preview.bilties || [];
                                this.selectedIds = (bill.bilty_ids || []).map(id => String(id));
                            } catch (e) {
                                window.notify?.('error', 'Failed to load party bill details.');
                            } finally {
                                this.loadingPreview = false;
                            }
                        },
                        async loadPreview() {
                            if (!this.form.party_id) return;
                            this.loadingPreview = true;
                            try {
                                const params = new URLSearchParams({
                                    party_id: this.form.party_id,
                                    billing_mode: this.form.billing_mode,
                                    billing_month: this.form.billing_month || '',
                                    period_start: this.form.period_start || '',
                                    period_end: this.form.period_end || '',
                                    srb_percentage: String(this.form.srb_percentage ?? 0),
                                });
                                if (this.editingBillId) {
                                    params.set('editing_bill_id', String(this.editingBillId));
                                }
                                const res = await fetch(`${previewUrl}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
                                const json = await res.json();
                                this.rows = json.data?.bilties || [];
                                this.selectedIds = this.rows.map(r => String(r.id));
                            } catch (e) {
                                window.notify?.('error', 'Failed to load unbilled bilties.');
                            } finally {
                                this.loadingPreview = false;
                            }
                        },
                        selectAll() {
                            this.selectedIds = this.rows.map(r => String(r.id));
                        },
                        deselectAll() {
                            this.selectedIds = [];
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
