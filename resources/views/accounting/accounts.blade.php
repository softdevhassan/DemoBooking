@extends('layouts.dashboard')

@section('title', 'Chart of Accounts')

@section('content')
    <div x-data="accountsManager" class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Chart of Accounts</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage 4-level hierarchical accounts, tax settings, and opening balances.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('ledger.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-book-open-line text-sm"></i>
                    <span>Account Ledger</span>
                </a>
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New Account</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('accounts.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Code, title, phone, NTN..."
                            class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Account Type</label>
                    <select name="account_type" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Types</option>
                        @foreach(['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'] as $typeOpt)
                            <option value="{{ $typeOpt }}" @selected($accountType === $typeOpt)>{{ $typeOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-filter-3-line text-sm"></i>
                        <span>Filter</span>
                    </button>
                    @if($search !== '' || $accountType !== '')
                        <a
                            href="{{ route('accounts.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500"
                        >
                            <i class="ri-close-line text-sm"></i>
                            <span>Clear</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Accounts Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Code</th>
                            <th class="px-4 py-3 font-semibold">Account Title</th>
                            <th class="px-4 py-3 font-semibold">Type</th>
                            <th class="px-4 py-3 font-semibold text-center">Lvl</th>
                            <th class="px-4 py-3 font-semibold">Tax / SRB</th>
                            <th class="px-4 py-3 font-semibold text-right">Opening</th>
                            <th class="px-4 py-3 font-semibold text-right">Balance</th>
                            <th class="px-4 py-3 font-semibold text-center">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($accounts as $account)
                            @php
                                $indent = max(0, ($account->level - 1) * 18);
                                $bal = (float) ($account->current_balance ?? 0);
                                $open = (float) ($account->opening_balance ?? 0);
                                $openType = $account->opening_type ?? 'DR';
                                $payload = [
                                    'id' => $account->id,
                                    'parent_id' => $account->parent_id,
                                    'account_code' => $account->account_code,
                                    'account_title' => $account->account_title,
                                    'account_type' => $account->account_type,
                                    'is_header' => (bool) $account->is_header,
                                    'is_srb_party' => (bool) $account->is_srb_party,
                                    'srb_percentage' => (float) $account->srb_percentage,
                                    'wht_percentage' => (float) $account->wht_percentage,
                                    'position' => (int) $account->position,
                                    'status' => $account->status,
                                    's_tax_no' => $account->s_tax_no ?? '',
                                    'ntn_no' => $account->ntn_no ?? '',
                                    'cnic_no' => $account->cnic_no ?? '',
                                    'phone_no' => $account->phone_no ?? '',
                                    'sms_cell_no' => $account->sms_cell_no ?? '',
                                    'mailing_email' => $account->mailing_email ?? '',
                                    'address' => $account->address ?? '',
                                    'opening_balance' => $open,
                                    'opening_type' => $openType,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 {{ $account->is_header ? 'bg-slate-50/40 dark:bg-slate-800/20 font-semibold' : '' }}">
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                    {{ $account->account_code }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-900 dark:text-slate-100">
                                    <div class="flex items-center gap-2" style="padding-left: {{ $indent }}px;">
                                        @if($account->is_header)
                                            <i class="ri-folder-3-line text-accent-500 text-sm shrink-0"></i>
                                        @else
                                            <i class="ri-file-list-line text-slate-400 text-sm shrink-0"></i>
                                        @endif
                                        <span>{{ $account->account_title }}</span>
                                        @if($account->is_srb_party)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">SRB</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                                        {{ $account->account_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-slate-500">{{ $account->level }}</td>
                                <td class="px-4 py-2.5 text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                    @if($account->is_srb_party)
                                        SRB {{ number_format((float) $account->srb_percentage, 1) }}% &middot; WHT {{ number_format((float) $account->wht_percentage, 1) }}%
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-600 dark:text-slate-300">
                                    @if($open > 0)
                                        {{ number_format($open, 2) }} <span class="text-[10px] text-slate-400">{{ $openType }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap font-semibold {{ $bal < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    @if(! $account->is_header)
                                        {{ number_format(abs($bal), 2) }}
                                        <span class="text-[10px] font-normal text-slate-400">{{ $bal < 0 ? 'CR' : 'DR' }}</span>
                                    @else
                                        <span class="text-slate-400 font-normal">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    @if($account->status === 'ACTIVE')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">ACTIVE</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200 dark:bg-slate-800 text-slate-500">INACTIVE</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        @if(! $account->is_header)
                                            <a
                                                href="{{ route('ledger.index', ['account_id' => $account->id]) }}"
                                                title="View Ledger"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-accent-500 hover:border-accent-500"
                                            >
                                                <i class="ri-book-open-line text-sm"></i>
                                            </a>
                                        @endif
                                        <button
                                            type="button"
                                            title="Edit Account"
                                            data-account="{{ json_encode($payload) }}"
                                            @click="openEdit($event.currentTarget.dataset.account)"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-accent-500 hover:border-accent-500"
                                        >
                                            <i class="ri-edit-line text-sm"></i>
                                        </button>
                                        <form
                                            method="POST"
                                            action="{{ route('accounts.destroy', $account->id) }}"
                                            onsubmit="return confirm('Delete account {{ $account->account_code }}?')"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Delete Account"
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
                                    No accounts found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Create / Edit Modal Drawer --}}
        <div
            x-show="modalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
        >
            <div @click.outside="modalOpen = false" class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-800 sticky top-0 bg-white dark:bg-slate-900 z-10">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="isEdit ? 'Edit Account' : 'Create Account'"></h2>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form :action="formAction" method="POST" class="p-5 space-y-5">
                    @csrf
                    <template x-if="isEdit">
                        <input type="hidden" name="_method" value="PUT" />
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Parent Account</label>
                            <select
                                name="parent_id"
                                x-model="form.parent_id"
                                @change="fetchNextCode()"
                                data-no-search="1"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                <option value="">-- Root (Level 1) --</option>
                                @foreach($parentOptions as $parent)
                                    <option value="{{ $parent->id }}">
                                        {{ $parent->account_code }} - {{ $parent->account_title }} (L{{ $parent->level }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Account Code</label>
                            <input
                                type="text"
                                name="account_code"
                                x-model="form.account_code"
                                placeholder="Auto-generated"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Account Title *</label>
                            <input
                                type="text"
                                name="account_title"
                                x-model="form.account_title"
                                required
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Account Type *</label>
                            <select
                                name="account_type"
                                x-model="form.account_type"
                                data-no-search="1"
                                required
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                @foreach(['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'] as $typeOpt)
                                    <option value="{{ $typeOpt }}">{{ $typeOpt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status</label>
                            <select
                                name="status"
                                x-model="form.status"
                                data-no-search="1"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="INACTIVE">INACTIVE</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Sort Position</label>
                            <input
                                type="number"
                                name="position"
                                x-model="form.position"
                                min="0"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>

                        <div class="flex items-center gap-5 pt-4">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" name="is_header" value="1" x-model="form.is_header" class="rounded border-slate-300 text-accent-500 focus:ring-accent-500" />
                                <span>Header Group</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" name="is_srb_party" value="1" x-model="form.is_srb_party" class="rounded border-slate-300 text-accent-500 focus:ring-accent-500" />
                                <span>SRB Party</span>
                            </label>
                        </div>
                    </div>

                    {{-- Tax & Opening Balance --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">SRB %</label>
                            <input type="number" step="0.01" min="0" max="100" name="srb_percentage" x-model="form.srb_percentage" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">WHT %</label>
                            <input type="number" step="0.01" min="0" max="100" name="wht_percentage" x-model="form.wht_percentage" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Opening Balance</label>
                            <input type="number" step="0.01" min="0" name="opening_balance" x-model="form.opening_balance" :disabled="form.is_header" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 disabled:opacity-50" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Opening DR/CR</label>
                            <select name="opening_type" x-model="form.opening_type" :disabled="form.is_header" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 disabled:opacity-50">
                                <option value="DR">DR (Debit)</option>
                                <option value="CR">CR (Credit)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Party Contact & Tax Info --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Sales Tax #</label>
                            <input type="text" name="s_tax_no" x-model="form.s_tax_no" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">NTN #</label>
                            <input type="text" name="ntn_no" x-model="form.ntn_no" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">CNIC #</label>
                            <input type="text" name="cnic_no" x-model="form.cnic_no" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Phone #</label>
                            <input type="text" name="phone_no" x-model="form.phone_no" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">SMS Cell #</label>
                            <input type="text" name="sms_cell_no" x-model="form.sms_cell_no" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Email</label>
                            <input type="email" name="mailing_email" x-model="form.mailing_email" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Address</label>
                            <input type="text" name="address" x-model="form.address" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <button
                            type="button"
                            @click="modalOpen = false"
                            class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-slate-400"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                        >
                            <i class="ri-save-line text-sm"></i>
                            <span x-text="isEdit ? 'Update Account' : 'Create Account'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('accountsManager', () => ({
        modalOpen: false,
        isEdit: false,
        formAction: '{{ route('accounts.store') }}',
        updateUrlTemplate: '{{ url('/accounts') }}/__ID__',
        nextCodeUrl: '{{ route('accounts.next-code') }}',
        form: {
            parent_id: '',
            account_code: '',
            account_title: '',
            account_type: 'ASSET',
            is_header: false,
            is_srb_party: false,
            srb_percentage: 0,
            wht_percentage: 7,
            position: 0,
            status: 'ACTIVE',
            s_tax_no: '',
            ntn_no: '',
            cnic_no: '',
            phone_no: '',
            sms_cell_no: '',
            mailing_email: '',
            address: '',
            opening_balance: 0,
            opening_type: 'DR',
        },
        resetForm() {
            this.form = {
                parent_id: '',
                account_code: '',
                account_title: '',
                account_type: 'ASSET',
                is_header: false,
                is_srb_party: false,
                srb_percentage: 0,
                wht_percentage: 7,
                position: 0,
                status: 'ACTIVE',
                s_tax_no: '',
                ntn_no: '',
                cnic_no: '',
                phone_no: '',
                sms_cell_no: '',
                mailing_email: '',
                address: '',
                opening_balance: 0,
                opening_type: 'DR',
            };
        },
        openCreate() {
            this.isEdit = false;
            this.formAction = '{{ route('accounts.store') }}';
            this.resetForm();
            this.modalOpen = true;
            this.fetchNextCode();
        },
        openEdit(jsonStr) {
            const data = JSON.parse(jsonStr);
            this.isEdit = true;
            this.formAction = this.updateUrlTemplate.replace('__ID__', data.id);
            this.form = {
                parent_id: data.parent_id ? String(data.parent_id) : '',
                account_code: data.account_code || '',
                account_title: data.account_title || '',
                account_type: data.account_type || 'ASSET',
                is_header: Boolean(data.is_header),
                is_srb_party: Boolean(data.is_srb_party),
                srb_percentage: data.srb_percentage ?? 0,
                wht_percentage: data.wht_percentage ?? 7,
                position: data.position ?? 0,
                status: data.status || 'ACTIVE',
                s_tax_no: data.s_tax_no || '',
                ntn_no: data.ntn_no || '',
                cnic_no: data.cnic_no || '',
                phone_no: data.phone_no || '',
                sms_cell_no: data.sms_cell_no || '',
                mailing_email: data.mailing_email || '',
                address: data.address || '',
                opening_balance: data.opening_balance ?? 0,
                opening_type: data.opening_type || 'DR',
            };
            this.modalOpen = true;
        },
        async fetchNextCode() {
            if (this.isEdit) return;
            try {
                const url = this.nextCodeUrl + (this.form.parent_id ? '?parent_id=' + encodeURIComponent(this.form.parent_id) : '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (json?.status && json?.data) {
                    this.form.account_code = json.data.code;
                    if (this.form.parent_id) {
                        this.form.account_type = json.data.account_type;
                    }
                }
            } catch (_) {}
        },
    }));
});
</script>
@endpush
