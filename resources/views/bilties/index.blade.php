@extends(($printMode ?? false) ? 'layouts.print' : 'layouts.dashboard')

@if($printMode ?? false)
    @section('title', 'Bilties Register')

    @section('content')
        <x-brand.print-header title="Bilties Register" :number="$bilties->count() . ' Records'" />

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Bilty #</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Date</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Type</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">City</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Sender</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Receiver</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Party</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Status</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Sub Total</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Paid</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold text-right">Due</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bilties as $b)
                    <tr class="{{ $b->is_cancelled ? 'opacity-50 line-through' : '' }}">
                        <td class="border border-slate-300 px-2 py-1.5 font-semibold">{{ $b->bilty_no }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 tabular-nums">{{ $b->bilty_date?->format('d M Y') }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $b->bilty_type }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">
                            {{ $b->city?->city_name }}
                            @if($b->forwardedCity)
                                <span class="text-slate-500"> &rarr; {{ $b->forwardedCity->city_name }}</span>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $b->sender?->name }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $b->receiver?->name }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $b->account?->account_title }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">
                            @if($b->is_cancelled)
                                CANCELLED
                            @elseif($b->not_pay)
                                MONTHLY CREDIT
                            @else
                                {{ $b->bilty_status }}
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $b->sub_total, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums">{{ number_format((float) $b->paid, 2) }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 text-right tabular-nums font-semibold">{{ number_format((float) $b->due, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No bilties found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endsection
@else

    @section('title', 'Bilties')

    @section('content')
        <div class="space-y-5">
            {{-- Header --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Bilties</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage automatic &amp; manual freight bilties, settlements, and prints.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onclick="window.openCurrentPrintModal('Bilties')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print</span>
                    </button>
                    <a
                        href="{{ route('bilties.create', ['type' => 'manual']) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-file-edit-line text-sm"></i>
                        <span>Manual Bilty</span>
                    </a>
                    <a
                        href="{{ route('bilties.create', ['type' => 'automatic']) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-add-line text-sm"></i>
                        <span>Automatic Bilty</span>
                    </a>
                </div>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('bilties.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-12 gap-3 items-end">
                    <div class="xl:col-span-3">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                        <div class="relative">
                            <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input
                                type="text"
                                name="search"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="Bilty #, DC Mark, Sender, Receiver..."
                                class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>

                    <div class="xl:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Settlement</label>
                        <select name="bilty_status" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Statuses</option>
                            <option value="TO_PAY" @selected(($filters['bilty_status'] ?? '') === 'TO_PAY')>To Pay</option>
                            <option value="PAID" @selected(($filters['bilty_status'] ?? '') === 'PAID')>Paid</option>
                        </select>
                    </div>

                    <div class="xl:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Type</label>
                        <select name="bilty_type" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Types</option>
                            <option value="AUTOMATIC" @selected(($filters['bilty_type'] ?? '') === 'AUTOMATIC')>Automatic</option>
                            <option value="MANUAL" @selected(($filters['bilty_type'] ?? '') === 'MANUAL')>Manual</option>
                        </select>
                    </div>

                    <div class="xl:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">City</label>
                        <select name="city_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            <option value="">All Cities</option>
                            @foreach($options['cities'] as $city)
                                <option value="{{ $city->id }}" @selected((string) ($filters['city_id'] ?? '') === (string) $city->id)>{{ $city->city_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="xl:col-span-3">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Party Account</label>
                        <select name="account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            <option value="">All Accounts</option>
                            @foreach($options['accounts'] as $acc)
                                <option value="{{ $acc->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $acc->id)>{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="xl:col-span-2 xl:col-start-1">
                        <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                        <input
                            type="date"
                            name="from_date"
                            value="{{ $filters['from_date'] ?? '' }}"
                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>

                    <div class="xl:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                            <input
                                type="date"
                                name="to_date"
                                value="{{ $filters['to_date'] ?? '' }}"
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                    </div>
                    <div class="flex items-end gap-2 xl:col-span-8">
                        <button
                            type="submit"
                            class="px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium shrink-0"
                        >
                            Filter
                        </button>
                        <a
                            href="{{ route('bilties.index') }}"
                            class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 shrink-0"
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
                                <th class="px-4 py-3 font-semibold">Bilty #</th>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold">Destination</th>
                                <th class="px-4 py-3 font-semibold">Sender / Receiver</th>
                                <th class="px-4 py-3 font-semibold">Party</th>
                                <th class="px-4 py-3 font-semibold text-center">Items</th>
                                <th class="px-4 py-3 font-semibold text-right">Sub Total</th>
                                <th class="px-4 py-3 font-semibold text-right">Due</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($bilties as $b)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 {{ $b->is_cancelled ? 'opacity-60' : '' }}">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="{{ route('bilties.show', $b) }}" class="font-bold text-accent-600 dark:text-accent-400 hover:underline">
                                            {{ $b->bilty_no }}
                                        </a>
                                        <div class="text-[10px] text-slate-400 uppercase mt-0.5">
                                            {{ $b->bilty_type }}
                                            @if($b->dc_mark)
                                                &middot; DC: {{ $b->dc_mark }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-600 dark:text-slate-300">
                                        {{ $b->bilty_date?->format('d M Y') }}
                                        <div class="text-[10px] text-slate-400">{{ $b->bilty_date?->format('h:i A') }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $b->city?->city_name }}</div>
                                        @if($b->forwardedCity)
                                            <div class="text-[11px] text-slate-400">&rarr; {{ $b->forwardedCity->city_name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-800 dark:text-slate-200 truncate max-w-[180px]" title="{{ $b->sender?->name }}">
                                            {{ $b->sender?->name }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-[180px]" title="{{ $b->receiver?->name }}">
                                            &rarr; {{ $b->receiver?->name }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-slate-700 dark:text-slate-300 truncate max-w-[170px]" title="{{ $b->account?->account_title }}">
                                            {{ $b->account?->account_title }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">{{ $b->account?->account_code }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center tabular-nums">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-medium">
                                            {{ $b->entries_count }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums font-medium text-slate-900 dark:text-slate-100">
                                        {{ number_format((float) $b->sub_total, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums font-semibold {{ (float) $b->due > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ number_format((float) $b->due, 2) }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-1">
                                            @if($b->is_cancelled)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/15 text-rose-600 dark:text-rose-400">Cancelled</span>
                                            @elseif($b->bilty_status === 'PAID')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Paid</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/15 text-amber-600 dark:text-amber-400">To Pay</span>
                                            @endif

                                            @if($b->challan)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                    CH#{{ $b->challan->challan_no }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <a
                                                href="{{ route('bilties.show', $b) }}"
                                                title="View"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-eye-line"></i>
                                            </a>
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('bilties.print', $b->id) }}', 'Bilty {{ $b->bilty_no }}')"
                                                title="Print Bilty"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-printer-line"></i>
                                            </button>
                                            <a
                                                href="{{ route('bilties.edit', $b) }}"
                                                title="Edit"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            >
                                                <i class="ri-edit-line"></i>
                                            </a>
                                            @if($b->challan_id === null)
                                                <form method="POST" action="{{ route('bilties.toggle-cancel', $b) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        title="{{ $b->is_cancelled ? 'Restore Bilty' : 'Cancel Bilty' }}"
                                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 {{ $b->is_cancelled ? 'text-emerald-600 hover:border-emerald-500' : 'text-amber-600 hover:border-amber-500' }}"
                                                    >
                                                        <i class="{{ $b->is_cancelled ? 'ri-arrow-go-back-line' : 'ri-close-circle-line' }}"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            @if(auth()->user()?->is_super || $b->challan_id === null)
                                                <form
                                                    method="POST"
                                                    action="{{ route('bilties.destroy', $b) }}"
                                                    onsubmit="return confirm('Delete bilty {{ $b->bilty_no }}? This cannot be undone.');"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        title="Delete"
                                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-600 hover:border-rose-500"
                                                    >
                                                        <i class="ri-delete-bin-line"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-10 text-center text-slate-400">
                                        <i class="ri-inbox-line text-2xl block mb-1"></i>
                                        No bilties match your filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($bilties->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                        {{ $bilties->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endsection
@endif
