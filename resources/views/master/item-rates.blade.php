@extends('layouts.dashboard')

@section('title', 'Item Rates')

@php
    $crudConfig = [
        'storeUrl' => route('item-rates.store'),
        'baseUrl' => url('item-rates'),
        'defaults' => [
            'account_id' => '',
            'city_id' => '',
            'item_id' => '',
            'qty_rate' => '0',
            'weight_rate' => '0',
            'labour_rate' => '0',
            'effective_date' => date('Y-m-d'),
        ],
    ];
@endphp

@section('content')
    <div x-data="masterCrud(@js($crudConfig))" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Party Item Rates</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Configure contracted freight and labour rates per party, destination city, and item.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Party Item Rates')"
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
                    <span>Add Rate</span>
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('item-rates.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Party, city, item..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Party Account</label>
                    <select name="account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" @selected((string) $accountId === (string) $acc->id)>{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Destination City</label>
                    <select name="city_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                        <option value="">All Cities</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected((string) $cityId === (string) $city->id)>{{ $city->city_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Item</label>
                    <select name="item_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                        <option value="">All Items</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}" @selected((string) $itemId === (string) $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">Filter</button>
                    <a href="{{ route('item-rates.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Clear</a>
                </div>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 font-semibold">#</th>
                            <th class="px-4 py-3 font-semibold">Party Account</th>
                            <th class="px-4 py-3 font-semibold">Destination City</th>
                            <th class="px-4 py-3 font-semibold">Item</th>
                            <th class="px-4 py-3 font-semibold text-right">Qty Rate</th>
                            <th class="px-4 py-3 font-semibold text-right">Weight Rate</th>
                            <th class="px-4 py-3 font-semibold text-right">Labour Rate</th>
                            <th class="px-4 py-3 font-semibold text-center">Effective Date</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($itemRates as $idx => $rate)
                            @php
                                $rowPayload = [
                                    'id' => $rate->id,
                                    'account_id' => (string) $rate->account_id,
                                    'city_id' => (string) $rate->city_id,
                                    'item_id' => (string) $rate->item_id,
                                    'qty_rate' => (string) $rate->qty_rate,
                                    'weight_rate' => (string) $rate->weight_rate,
                                    'labour_rate' => (string) $rate->labour_rate,
                                    'effective_date' => $rate->effective_date ? $rate->effective_date->format('Y-m-d') : '',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 text-slate-500 tabular-nums">{{ ($itemRates->firstItem() ?? 1) + $idx }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">
                                    {{ $rate->account ? "{$rate->account->account_code} - {$rate->account->account_title}" : '-' }}
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $rate->city?->city_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $rate->item?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-medium">{{ number_format((float) $rate->qty_rate, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-medium">{{ number_format((float) $rate->weight_rate, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-medium">{{ number_format((float) $rate->labour_rate, 2) }}</td>
                                <td class="px-4 py-3 text-center tabular-nums text-slate-500">{{ $rate->effective_date ? $rate->effective_date->format('d M Y') : '-' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            data-row='@json($rowPayload)'
                                            @click="openEdit($el)"
                                            title="Edit"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-edit-line"></i>
                                        </button>
                                        <button
                                            type="button"
                                            @click="confirmDelete('{{ route('item-rates.destroy', $rate) }}', '{{ addslashes(($rate->item?->name ?? 'Rate') . ' - ' . ($rate->city?->city_name ?? '')) }}')"
                                            title="Delete"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-600 hover:border-rose-500"
                                        >
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-slate-400">
                                    <i class="ri-inbox-line text-2xl block mb-1"></i>
                                    Nothing found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($itemRates->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $itemRates->links() }}
                </div>
            @endif
        </div>

        <div x-show="formOpen" x-cloak @keydown.escape.window="formOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60">
            <div @click.outside="formOpen = false" class="w-full max-w-xl rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="editing ? 'Edit Item Rate' : 'New Item Rate'"></h2>
                    <button type="button" @click="formOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form method="POST" :action="formAction" class="p-5 space-y-4">
                    @csrf
                    <template x-if="editing">
                        <input type="hidden" name="_method" value="PUT" />
                    </template>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Party Account <span class="text-rose-500">*</span></label>
                        <select name="account_id" x-model="form.account_id" required class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            <option value="">Select party account...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                            @endforeach
                        </select>
                        @error('account_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Destination City <span class="text-rose-500">*</span></label>
                            <select name="city_id" x-model="form.city_id" required class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="">Select city...</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}">{{ $city->city_name }}</option>
                                @endforeach
                            </select>
                            @error('city_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Item <span class="text-rose-500">*</span></label>
                            <select name="item_id" x-model="form.item_id" required class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="">Select item...</option>
                                @foreach($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                            @error('item_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Qty Rate <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="qty_rate" x-model="form.qty_rate" required class="w-full px-3 py-2 text-sm tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('qty_rate')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Weight Rate <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="weight_rate" x-model="form.weight_rate" required class="w-full px-3 py-2 text-sm tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('weight_rate')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Labour Rate <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="labour_rate" x-model="form.labour_rate" required class="w-full px-3 py-2 text-sm tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('labour_rate')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Effective Date</label>
                        <input type="date" name="effective_date" x-model="form.effective_date" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        @error('effective_date')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="formOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">Save Rate</button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60">
            <div @click.outside="deleteOpen = false" class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="ri-alarm-warning-line text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Delete Item Rate</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Delete <strong class="text-slate-700 dark:text-slate-200" x-text="deleteLabel"></strong>? This cannot be undone.
                        </p>
                    </div>
                </div>
                <form method="POST" :action="deleteUrl" class="flex items-center justify-end gap-2 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">Delete</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    window.Alpine.data('masterCrud', (config) => ({
        formOpen: false,
        editing: false,
        editId: null,
        form: { ...config.defaults },
        deleteOpen: false,
        deleteUrl: '',
        deleteLabel: '',
        get formAction() {
            return this.editing ? `${config.baseUrl}/${this.editId}` : config.storeUrl;
        },
        openCreate() {
            this.editing = false;
            this.editId = null;
            this.form = { ...config.defaults };
            this.formOpen = true;
            this.$nextTick(() => this.syncSelects());
        },
        openEdit(el) {
            const row = JSON.parse(el.dataset.row || '{}');
            this.editing = true;
            this.editId = row.id;
            this.form = { ...config.defaults, ...row };
            this.formOpen = true;
            this.$nextTick(() => this.syncSelects());
        },
        confirmDelete(url, label) {
            this.deleteUrl = url;
            this.deleteLabel = label;
            this.deleteOpen = true;
        },
        syncSelects() {
            this.$el.querySelectorAll('select').forEach((s) => s.dispatchEvent(new Event('change')));
        },
    }));
});
</script>
@endpush
