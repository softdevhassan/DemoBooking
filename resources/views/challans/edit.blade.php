@extends('layouts.dashboard')

@section('title', 'Edit Challan #' . $challan->challan_no)

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Challan #{{ $challan->challan_no }}</h1>
                    @php
                        $badgeClass = match ($challan->status) {
                            'COMPLETED' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
                            'PENDING' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30',
                            default => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/30',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                        {{ $challan->status }}
                    </span>
                    @if($challan->dispatch_id)
                        <a href="{{ route('dispatches.edit', $challan->dispatch_id) }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-accent-soft text-accent-600 dark:text-accent-400">
                            <i class="ri-truck-line"></i>
                            Dispatch #{{ $challan->dispatch_id }}
                        </a>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Vehicle: {{ $challan->vehicle?->vehicle_number ?? '-' }} &middot; Date: {{ $challan->challan_date?->format('d M Y') }}
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('challans.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back</span>
            </a>
            <button
                type="button"
                onclick="window.openPrintModal('{{ route('challans.print', $challan->id) }}', 'Challan #{{ $challan->challan_no }}')"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
            >
                <i class="ri-printer-line"></i>
                <span>Print Challan</span>
            </button>
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4" x-data="challanEditCalc">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">Bilties / Qty</div>
            <div class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                {{ $breakdown['paid_count'] + $breakdown['to_pay_count'] }}
                <span class="text-xs font-normal text-slate-400">({{ $breakdown['to_pay_count'] }} To-Pay, {{ $breakdown['paid_count'] }} Paid)</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                Qty: {{ number_format((float) $breakdown['total_qty'], 0) }} &middot; Wt: {{ number_format((float) $breakdown['total_weight'], 2) }}
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">To-Pay Balance</div>
            <div class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                {{ number_format((float) $breakdown['to_pay_balance'], 2) }}
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                Sub: {{ number_format((float) $breakdown['to_pay_sub_total'], 2) }}
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">Delivery Deduction</div>
            <div class="mt-1 text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums" x-text="formatNum(deliveryAmount)">
                {{ number_format((float) $breakdown['delivery_amount'], 2) }}
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">Deducted from To-Pay</div>
        </div>
        <div class="rounded-xl border border-accent-500/40 bg-accent-soft p-4">
            <div class="text-[11px] uppercase tracking-wider text-accent-600 dark:text-accent-400 font-semibold">Net Challan Amount</div>
            <div class="mt-1 text-lg font-bold text-accent-600 dark:text-accent-400 tabular-nums" x-text="formatNum(netChallan)">
                {{ number_format((float) $breakdown['challan_amount'], 2) }}
            </div>
            <div class="text-[11px] text-accent-600/80 dark:text-accent-400/80 mt-0.5">To-Pay Minus Delivery</div>
        </div>

        {{-- Update Form --}}
        <form method="POST" action="{{ route('challans.update', $challan->id) }}" class="col-span-2 lg:col-span-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Challan Details &amp; Settlement</h2>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold">
                    <i class="ri-save-line"></i>
                    <span class="btn-label">Save Changes</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Vehicle <span class="text-rose-500">*</span></label>
                    <select name="vehicle_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id', $challan->vehicle_id) === (int) $vehicle->id)>
                                {{ $vehicle->vehicle_number }}@if($vehicle->driver_name) — {{ $vehicle->driver_name }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Challan Date <span class="text-rose-500">*</span></label>
                    <input
                        type="date"
                        name="challan_date"
                        value="{{ old('challan_date', $challan->challan_date?->format('Y-m-d')) }}"
                        required
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Loading Clerk</label>
                    <input
                        type="text"
                        name="loading_clerk"
                        value="{{ old('loading_clerk', $challan->loading_clerk) }}"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Delivery Amount</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="delivery_amount"
                        x-model.number="deliveryAmount"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="INCOMPLETE" @selected(old('status', $challan->status) === 'INCOMPLETE')>INCOMPLETE</option>
                        <option value="COMPLETED" @selected(old('status', $challan->status) === 'COMPLETED')>COMPLETED</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Destination Cities</label>
                    <select name="city_ids[]" multiple size="2" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        @php $selectedCityIds = array_map('intval', (array) old('city_ids', $challan->city_ids ?? [])); @endphp
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected(in_array((int) $city->id, $selectedCityIds, true))>{{ $city->city_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Special Notes</label>
                    <textarea name="special_notes" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">{{ old('special_notes', $challan->special_notes) }}</textarea>
                </div>
            </div>

            @php
                $selectedCities = $cities->whereIn('id', $selectedCityIds);
                $savedRates = (array) ($challan->station_delivery_rates ?? []);
            @endphp
            @if($selectedCities->isNotEmpty())
                <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Station Delivery Rates (Optional)</div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        @foreach($selectedCities as $city)
                            <div>
                                <label class="block text-[11px] text-slate-500 dark:text-slate-400 mb-1 truncate">{{ $city->city_name }}</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    name="station_delivery_rates[{{ $city->city_name }}]"
                                    value="{{ old('station_delivery_rates.' . $city->city_name, $savedRates[$city->city_name] ?? 0) }}"
                                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                                />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </form>
    </div>

    {{-- Attached Bilties --}}
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                Attached Bilties ({{ $challan->bilties->count() }})
            </h2>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">PAID bilties are zeroed out in challan totals.</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-2.5">Bilty #</th>
                        <th class="px-4 py-2.5">Date</th>
                        <th class="px-4 py-2.5">City</th>
                        <th class="px-4 py-2.5">Sender / Receiver</th>
                        <th class="px-4 py-2.5 text-right">Qty</th>
                        <th class="px-4 py-2.5 text-center">Status</th>
                        <th class="px-4 py-2.5 text-right">Challan Due</th>
                        @if($challan->dispatch_id === null)
                            <th class="px-4 py-2.5 text-right">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($challan->bilties as $bilty)
                        @php
                            $isPaid = $bilty->bilty_status === 'PAID';
                            $qty = (float) $bilty->entries->sum('qty');
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{{ $bilty->bilty_no }}</td>
                            <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $bilty->bilty_date?->format('d M Y') }}</td>
                            <td class="px-4 py-2.5">
                                {{ $bilty->city?->city_name ?? '-' }}
                                @if($bilty->forwardedCity)
                                    <span class="text-slate-400">→ {{ $bilty->forwardedCity->city_name }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium">{{ $bilty->sender?->sender_name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">To: {{ $bilty->receiver?->receiver_name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($qty, 0) }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $isPaid ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30' }}">
                                    {{ $bilty->bilty_status }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums font-semibold {{ $isPaid ? 'text-slate-400' : 'text-slate-900 dark:text-slate-100' }}">
                                {{ $isPaid ? '0.00' : number_format(max(0.0, (float) $bilty->due), 2) }}
                            </td>
                            @if($challan->dispatch_id === null)
                                <td class="px-4 py-2.5 text-right">
                                    <form
                                        method="POST"
                                        action="{{ route('challans.detach-bilty', [$challan->id, $bilty->id]) }}"
                                        onsubmit="return confirm('Detach Bilty {{ $bilty->bilty_no }} from this challan?')"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-500 hover:border-rose-500 hover:bg-rose-500/10 text-[11px]">
                                            <i class="ri-link-unlink"></i> Detach
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $challan->dispatch_id === null ? 8 : 7 }}" class="px-4 py-8 text-center text-slate-400">
                                No bilties attached to this challan yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Attach More Bilties --}}
    @if($challan->dispatch_id === null)
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Attach More Bilties ({{ $availableBilties->count() }})</h2>
                    @if(!empty($pickerFilters['from_date']) || !empty($pickerFilters['to_date']) || !empty($pickerFilters['search']) || request()->filled('picker_city_id'))
                        <a href="{{ route('challans.edit', $challan->id) }}" class="text-xs text-accent-500 hover:underline">Reset Picker Filters</a>
                    @endif
                </div>
                <form method="GET" action="{{ route('challans.edit', $challan->id) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <input
                        type="text"
                        name="picker_search"
                        value="{{ $pickerFilters['search'] ?? '' }}"
                        placeholder="Search bilty #, sender..."
                        class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    <select name="picker_city_id" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">Challan Cities / All</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected((string) request('picker_city_id') === (string) $city->id)>{{ $city->city_name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="picker_from_date" value="{{ $pickerFilters['from_date'] ?? '' }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500" />
                    <input type="date" name="picker_to_date" value="{{ $pickerFilters['to_date'] ?? '' }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500" />
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-accent-500 text-xs font-medium">
                        <i class="ri-filter-3-line"></i>
                        <span>Filter Picker</span>
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('challans.attach-bilties', $challan->id) }}" x-data="challanAttachPicker">
                @csrf
                <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-xs text-slate-600 dark:text-slate-300">
                        Selected: <strong x-text="selectedIds.length">0</strong>
                    </span>
                    <button
                        type="submit"
                        :disabled="selectedIds.length === 0"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 disabled:opacity-50 text-white text-xs font-semibold"
                    >
                        <i class="ri-add-line"></i>
                        <span class="btn-label">Attach Selected</span>
                    </button>
                </div>
                <div class="overflow-x-auto max-h-96 overflow-y-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800 sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 w-10 text-center">
                                    <input type="checkbox" @change="toggleAll($event.target.checked)" class="rounded border-slate-300 dark:border-slate-600" />
                                </th>
                                <th class="px-4 py-2.5">Bilty #</th>
                                <th class="px-4 py-2.5">Date</th>
                                <th class="px-4 py-2.5">City</th>
                                <th class="px-4 py-2.5">Sender / Receiver</th>
                                <th class="px-4 py-2.5 text-center">Type</th>
                                <th class="px-4 py-2.5 text-right">Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($availableBilties as $bilty)
                                @php $isPaid = $bilty->bilty_status === 'PAID'; @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-2 text-center">
                                        <input type="checkbox" name="bilty_ids[]" value="{{ $bilty->id }}" x-model="selectedIds" class="rounded border-slate-300 dark:border-slate-600" />
                                    </td>
                                    <td class="px-4 py-2 font-semibold">{{ $bilty->bilty_no }}</td>
                                    <td class="px-4 py-2 text-slate-500 whitespace-nowrap">{{ $bilty->bilty_date?->format('d M Y') }}</td>
                                    <td class="px-4 py-2">{{ $bilty->city?->city_name ?? '-' }}</td>
                                    <td class="px-4 py-2">
                                        <div>{{ $bilty->sender?->sender_name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">To: {{ $bilty->receiver?->receiver_name ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $isPaid ? 'bg-emerald-500/15 text-emerald-600 border-emerald-500/30' : 'bg-amber-500/15 text-amber-600 border-amber-500/30' }}">
                                            {{ $bilty->bilty_status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ $isPaid ? '0.00' : number_format(max(0.0, (float) $bilty->due), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">No unlinked bilties available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('challanEditCalc', () => ({
        toPayBalance: {{ (float) $breakdown['to_pay_balance'] }},
        deliveryAmount: {{ (float) old('delivery_amount', $challan->delivery_amount) }},
        get netChallan() {
            const val = this.toPayBalance - (Number(this.deliveryAmount) || 0);
            return Math.max(0, val);
        },
        formatNum(v) {
            return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    }));

    Alpine.data('challanAttachPicker', () => ({
        selectedIds: [],
        allIds: @json($availableBilties->pluck('id')->map(fn ($id) => (string) $id)->values()),
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.allIds] : [];
        },
    }));
});
</script>
@endpush
