@extends('layouts.dashboard')

@section('title', 'Branches')

@php
    $crudConfig = [
        'storeUrl' => route('branches.store'),
        'baseUrl' => url('branches'),
        'defaults' => [
            'name' => '',
            'phone' => '',
            'address' => '',
            'info' => '',
            'cash_account_id' => '',
            'petty_cash_account_id' => '',
            'expense_account_id' => '',
            'voucher_suffix' => '',
        ],
    ];
@endphp

@section('content')
    <div x-data="masterCrud(@js($crudConfig))" class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Branches</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage transport branches, voucher suffixes, and linked ledger accounts.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Branches Directory')"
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
                    <span>Add Branch</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('branches.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Branch name, phone, address, voucher suffix..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium"
                    >
                        Filter
                    </button>
                    <a
                        href="{{ route('branches.index') }}"
                        class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800"
                    >
                        Clear
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 font-semibold">#</th>
                            <th class="px-4 py-3 font-semibold">Branch Name</th>
                            <th class="px-4 py-3 font-semibold">Phone</th>
                            <th class="px-4 py-3 font-semibold">Address</th>
                            <th class="px-4 py-3 font-semibold text-center">Suffix</th>
                            <th class="px-4 py-3 font-semibold">Cash Account</th>
                            <th class="px-4 py-3 font-semibold">Petty Cash</th>
                            <th class="px-4 py-3 font-semibold">Expense Account</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($branches as $idx => $branch)
                            @php
                                $cash = $branch->cash_account_id ? $accountsById->get($branch->cash_account_id) : null;
                                $petty = $branch->petty_cash_account_id ? $accountsById->get($branch->petty_cash_account_id) : null;
                                $expense = $branch->expense_account_id ? $accountsById->get($branch->expense_account_id) : null;
                                $rowPayload = [
                                    'id' => $branch->id,
                                    'name' => $branch->name,
                                    'phone' => $branch->phone ?? '',
                                    'address' => $branch->address ?? '',
                                    'info' => $branch->info ?? '',
                                    'cash_account_id' => $branch->cash_account_id ? (string) $branch->cash_account_id : '',
                                    'petty_cash_account_id' => $branch->petty_cash_account_id ? (string) $branch->petty_cash_account_id : '',
                                    'expense_account_id' => $branch->expense_account_id ? (string) $branch->expense_account_id : '',
                                    'voucher_suffix' => $branch->voucher_suffix,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 text-slate-500 tabular-nums">{{ ($branches->firstItem() ?? 1) + $idx }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $branch->name }}
                                    @if($branch->info)
                                        <div class="text-[11px] font-normal text-slate-400 truncate max-w-[200px]">{{ $branch->info }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $branch->phone ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300 max-w-[220px] truncate">{{ $branch->address ?? '-' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold text-[11px]">
                                        {{ $branch->voucher_suffix }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $cash ? "{$cash->account_code} - {$cash->account_title}" : '-' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $petty ? "{$petty->account_code} - {$petty->account_title}" : '-' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $expense ? "{$expense->account_code} - {$expense->account_title}" : '-' }}</td>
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
                                            @click="confirmDelete('{{ route('branches.destroy', $branch) }}', '{{ addslashes($branch->name) }}')"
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

            @if($branches->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $branches->links() }}
                </div>
            @endif
        </div>

        {{-- Create / Edit Modal --}}
        <div
            x-show="formOpen"
            x-cloak
            @keydown.escape.window="formOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60"
        >
            <div @click.outside="formOpen = false" class="w-full max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="editing ? 'Edit Branch' : 'New Branch'"></h2>
                    <button type="button" @click="formOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form method="POST" :action="formAction" class="p-5 space-y-4">
                    @csrf
                    <template x-if="editing">
                        <input type="hidden" name="_method" value="PUT" />
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Branch Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" x-model="form.name" required class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('name')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Voucher Suffix <span class="text-rose-500">*</span></label>
                            <input type="text" name="voucher_suffix" x-model="form.voucher_suffix" maxlength="10" required placeholder="e.g. LHR" class="w-full px-3 py-2 text-sm uppercase rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('voucher_suffix')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Phone</label>
                            <input type="text" name="phone" x-model="form.phone" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('phone')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Cash Account</label>
                            <select name="cash_account_id" x-model="form.cash_account_id" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="">None</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                @endforeach
                            </select>
                            @error('cash_account_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Petty Cash Account</label>
                            <select name="petty_cash_account_id" x-model="form.petty_cash_account_id" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="">None</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                @endforeach
                            </select>
                            @error('petty_cash_account_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Expense Account</label>
                            <select name="expense_account_id" x-model="form.expense_account_id" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="">None</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                                @endforeach
                            </select>
                            @error('expense_account_id')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Address</label>
                        <textarea name="address" x-model="form.address" rows="2" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Additional Info</label>
                        <textarea name="info" x-model="form.info" rows="2" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="formOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">Save Branch</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Delete Confirm Modal --}}
        <div
            x-show="deleteOpen"
            x-cloak
            @keydown.escape.window="deleteOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60"
        >
            <div @click.outside="deleteOpen = false" class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="ri-alarm-warning-line text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Delete Branch</h3>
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
