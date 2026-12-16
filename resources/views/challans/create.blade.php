@extends('layouts.dashboard')

@section('title', 'Create Challan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Create Challan</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Select a vehicle, filter available bilties, and create a new loading challan.</p>
        </div>
        <a
            href="{{ route('challans.index') }}"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
        >
            <i class="ri-arrow-left-line"></i>
            <span>Back to Challans</span>
        </a>
    </div>

    {{-- Filter Available Bilties --}}
    <form method="GET" action="{{ route('challans.create') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                <i class="ri-filter-3-line mr-1"></i>Filter Available Bilties
            </h2>
            @if(!empty($filters['from_date']) || !empty($filters['to_date']) || !empty($filters['city_ids']) || !empty($filters['search']))
                <a href="{{ route('challans.create') }}" class="text-xs text-accent-500 hover:underline">Clear Filters</a>
            @endif
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                <div class="relative">
                    <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Bilty #, sender, receiver..."
                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                <input
                    type="date"
                    name="from_date"
                    value="{{ $filters['from_date'] ?? '' }}"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                />
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                <input
                    type="date"
                    name="to_date"
                    value="{{ $filters['to_date'] ?? '' }}"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                />
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Cities (Ctrl+Click)</label>
                <select
                    name="city_ids[]"
                    multiple
                    size="2"
                    class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                >
                    @foreach($cities as $city)
                        <option value="{{ $city->id }}" @selected(in_array((int) $city->id, $filters['city_ids'] ?? [], true))>
                            {{ $city->city_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold">
                    <i class="ri-search-line"></i>
                    <span class="btn-label">Apply Filter</span>
                </button>
            </div>
        </div>
    </form>

    {{-- Create Challan Form --}}
    <form method="POST" action="{{ route('challans.store') }}" x-data="challanCreatePicker" class="space-y-5">
        @csrf

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100 mb-4">Challan Details</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        Vehicle <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="vehicle_id"
                        required
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                        <option value="">Select Vehicle</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id') === (string) $vehicle->id)>
                                {{ $vehicle->vehicle_number }}@if($vehicle->driver_name) — {{ $vehicle->driver_name }}@endif
                            </option>
                        @endforeach
                    </select>
                    @error('vehicle_id')
                        <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                        Challan Date <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="challan_date"
                        value="{{ old('challan_date', now()->format('Y-m-d')) }}"
                        required
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('challan_date')
                        <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Loading Clerk</label>
                    <input
                        type="text"
                        name="loading_clerk"
                        value="{{ old('loading_clerk') }}"
                        placeholder="Clerk name"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('loading_clerk')
                        <p class="mt-1 text-[11px] text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Destination Cities</label>
                    <select
                        name="city_ids[]"
                        multiple
                        size="2"
                        class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                        @php
                            $selectedCityIds = array_map('intval', (array) old('city_ids', $filters['city_ids'] ?? []));
                        @endphp
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected(in_array((int) $city->id, $selectedCityIds, true))>
                                {{ $city->city_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Special Notes</label>
                    <textarea
                        name="special_notes"
                        rows="2"
                        placeholder="Optional loading instructions or remarks..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >{{ old('special_notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Available Bilties Picker --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Available Bilties ({{ $availableBilties->count() }})
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-accent-soft text-accent-600 dark:text-accent-400">
                        Selected: <span x-text="selectedIds.length">0</span>
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="selectAll()"
                        class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:border-accent-500"
                    >
                        Select All
                    </button>
                    <button
                        type="button"
                        @click="clearAll()"
                        class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:border-accent-500"
                    >
                        Clear
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold"
                    >
                        <i class="ri-save-line"></i>
                        <span class="btn-label">Create Challan</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5 w-10 text-center">
                                <input type="checkbox" @change="toggleAll($event.target.checked)" class="rounded border-slate-300 dark:border-slate-600" />
                            </th>
                            <th class="px-4 py-2.5">Bilty #</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">City</th>
                            <th class="px-4 py-2.5">Sender / Receiver</th>
                            <th class="px-4 py-2.5 text-right">Qty</th>
                            <th class="px-4 py-2.5 text-center">Type</th>
                            <th class="px-4 py-2.5 text-right">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($availableBilties as $bilty)
                            @php
                                $qty = (float) $bilty->entries->sum('qty');
                                $isPaid = $bilty->bilty_status === 'PAID';
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2.5 text-center">
                                    <input
                                        type="checkbox"
                                        name="bilty_ids[]"
                                        value="{{ $bilty->id }}"
                                        x-model="selectedIds"
                                        class="bilty-checkbox rounded border-slate-300 dark:border-slate-600"
                                    />
                                </td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                    {{ $bilty->bilty_no }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                    {{ $bilty->bilty_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-700 dark:text-slate-300">
                                    {{ $bilty->city?->city_name ?? '-' }}
                                    @if($bilty->forwardedCity)
                                        <span class="text-slate-400">→ {{ $bilty->forwardedCity->city_name }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $bilty->sender?->sender_name ?? '-' }}</div>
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
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                    No unlinked bilties found matching the current filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('challanCreatePicker', () => ({
        selectedIds: @json(array_map('strval', (array) old('bilty_ids', []))),
        allIds: @json($availableBilties->pluck('id')->map(fn ($id) => (string) $id)->values()),
        selectAll() {
            this.selectedIds = [...this.allIds];
        },
        clearAll() {
            this.selectedIds = [];
        },
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.allIds] : [];
        },
    }));
});
</script>
@endpush
