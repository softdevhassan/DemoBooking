@extends('layouts.dashboard')

@section('title', 'Edit Dispatch #' . $dispatch->id)

@section('content')
<div class="space-y-5" x-data="dispatchSettlement">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Truck Dispatch #{{ $dispatch->id }}</h1>
                @php
                    $badgeClass = match ($dispatch->status) {
                        'DISPATCHED' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
                        'PENDING' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30',
                        default => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/30',
                    };
                @endphp
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                    {{ $dispatch->status }}
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Vehicle: {{ $dispatch->vehicle?->vehicle_number ?? '-' }} &middot; Date: {{ $dispatch->dispatch_date?->format('d M Y') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('dispatches.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back</span>
            </a>
            <button
                type="button"
                onclick="window.openPrintModal('{{ route('dispatches.print', $dispatch->id) }}', 'Dispatch #{{ $dispatch->id }}')"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
            >
                <i class="ri-printer-line"></i>
                <span>Print Dispatch</span>
            </button>
        </div>
    </div>

    {{-- Main Dispatch & 2-Panel Settlement Form --}}
    <form method="POST" action="{{ route('dispatches.update', $dispatch->id) }}" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- Dispatch Header Details --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Dispatch Details</h2>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold">
                    <i class="ri-save-line"></i>
                    <span class="btn-label">Save Dispatch</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Dispatch Date <span class="text-rose-500">*</span></label>
                    <input
                        type="date"
                        name="dispatch_date"
                        value="{{ old('dispatch_date', $dispatch->dispatch_date?->format('Y-m-d')) }}"
                        required
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Vehicle <span class="text-rose-500">*</span></label>
                    <select name="vehicle_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id', $dispatch->vehicle_id) === (int) $vehicle->id)>
                                {{ $vehicle->vehicle_number }}@if($vehicle->driver_name) — {{ $vehicle->driver_name }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        @foreach(['DRAFT', 'PENDING', 'DISPATCHED'] as $statusOpt)
                            <option value="{{ $statusOpt }}" @selected(old('status', $dispatch->status) === $statusOpt)>{{ $statusOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Remarks</label>
                    <input
                        type="text"
                        name="remarks"
                        value="{{ old('remarks', $dispatch->remarks) }}"
                        placeholder="Optional remarks..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
            </div>
        </div>

        {{-- Attached Challans (Editable Amounts) --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                    Attached Challans ({{ $dispatch->challans->count() }})
                </h2>
                <button
                    type="button"
                    @click="syncChallanSum()"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                >
                    <i class="ri-refresh-line"></i>
                    <span>Sync Challan Total</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5">Challan #</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">Vehicle</th>
                            <th class="px-4 py-2.5 text-right">Bilties</th>
                            <th class="px-4 py-2.5 text-right w-40">Delivery Amount</th>
                            <th class="px-4 py-2.5 text-right w-40">Challan Amount</th>
                            <th class="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($dispatch->challans as $challan)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2.5 font-semibold">
                                    <a href="{{ route('challans.edit', $challan->id) }}" class="text-accent-500 hover:underline">#{{ $challan->challan_no }}</a>
                                </td>
                                <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">{{ $challan->challan_date?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5">{{ $challan->vehicle?->vehicle_number ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ $challan->bilties->count() }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="challans[{{ $challan->id }}][delivery_amount]"
                                        value="{{ old("challans.{$challan->id}.delivery_amount", $challan->delivery_amount) }}"
                                        class="w-full px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="challans[{{ $challan->id }}][challan_amount]"
                                        value="{{ old("challans.{$challan->id}.challan_amount", $challan->challan_amount) }}"
                                        data-challan-amount="1"
                                        @input="syncChallanSum()"
                                        class="w-full px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums font-semibold focus:outline-none focus:ring-2 focus:ring-accent-500"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <button
                                        type="submit"
                                        form="detach-challan-{{ $challan->id }}"
                                        onclick="return confirm('Detach Challan #{{ $challan->challan_no }} from this dispatch?')"
                                        class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-500 hover:border-rose-500 hover:bg-rose-500/10 text-[11px]"
                                    >
                                        <i class="ri-link-unlink"></i> Detach
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-400">No challans attached to this dispatch yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 2-Panel Collective Settlement Calculator --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {{-- Panel 1: Current Challan Deductions --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-2.5">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Panel 1: Current Settlement</h3>
                    <span class="text-[11px] text-slate-400">Challan deductions</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Challan Total Amount</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[challan_ki_raqam]"
                        x-model.number="c.challan_ki_raqam"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums font-semibold focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">(-) Vehicle Expenses</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[gariyon_ka_kharcha]"
                        x-model.number="c.gariyon_ka_kharcha"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">(-) Previous Custom Expenses</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[sabka_custom_akhrajaat]"
                        x-model.number="c.sabka_custom_akhrajaat"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">(-) Current Custom Expenses</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[mojuda_custom_akhrajaat]"
                        x-model.number="c.mojuda_custom_akhrajaat"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">(-) Current Vehicle Commission</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[mojuda_gari_commission]"
                        x-model.number="c.mojuda_gari_commission"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Net Payable (Panel 1)</span>
                    <span class="text-base font-bold tabular-nums text-accent-600 dark:text-accent-400" x-text="fmt(kabilAdaRaqam)"></span>
                </div>
            </div>

            {{-- Panel 2: Previous Balances & City Narration --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-2.5">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Panel 2: Previous &amp; City Adjustments</h3>
                    <span class="text-[11px] text-slate-400">Deducted from Net Payable</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-300">Narration City</label>
                    <select
                        name="collective[selected_city_id]"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                        <option value="">Select City (Optional)</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected((int) old('collective.selected_city_id', $collective['selected_city_id'] ?? 0) === (int) $city->id)>
                                {{ $city->city_name }}
                            </option>
                        @endforeach
                    </select>

                    <label class="text-xs text-slate-600 dark:text-slate-300">Previous Vehicle Commission</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[sabka_gari_commission]"
                        x-model.number="c.sabka_gari_commission"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">Munshiana Commission</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[manshiyana_commission]"
                        x-model.number="c.manshiyana_commission"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">Other Deductions</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[deegar_katoti]"
                        x-model.number="c.deegar_katoti"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">Other City Advance</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[deegar_shehr_peshgi]"
                        x-model.number="c.deegar_shehr_peshgi"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">Previous Cut Expenses</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[sabka_kat_akhrajaat]"
                        x-model.number="c.sabka_kat_akhrajaat"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />

                    <label class="text-xs text-slate-600 dark:text-slate-300">Previous Vehicle Bohnj</label>
                    <input
                        type="number"
                        step="0.01"
                        name="collective[sabka_gari_bohnj]"
                        x-model.number="c.sabka_gari_bohnj"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-right tabular-nums focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-1.5">
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>Panel 2 Total Deductions</span>
                        <span class="font-semibold tabular-nums" x-text="fmt(panel2Total)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Final Balance Difference</span>
                        <span
                            class="text-base font-bold tabular-nums"
                            :class="groupDiff >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500'"
                            x-text="fmt(groupDiff)"
                        ></span>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Hidden Detach Forms --}}
    @foreach($dispatch->challans as $challan)
        <form id="detach-challan-{{ $challan->id }}" method="POST" action="{{ route('dispatches.detach-challan', [$dispatch->id, $challan->id]) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    {{-- Attach Additional Completed Challans --}}
    @if($availableChallans->isNotEmpty())
        <form method="POST" action="{{ route('dispatches.attach-challans', $dispatch->id) }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            @csrf
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                    Attach Available Completed Challans ({{ $availableChallans->count() }})
                </h2>
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold">
                    <i class="ri-add-line"></i>
                    <span class="btn-label">Attach Selected</span>
                </button>
            </div>
            <div class="overflow-x-auto max-h-72 overflow-y-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5 w-10 text-center">Pick</th>
                            <th class="px-4 py-2.5">Challan #</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">Vehicle</th>
                            <th class="px-4 py-2.5 text-right">Bilties</th>
                            <th class="px-4 py-2.5 text-right">Challan Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($availableChallans as $avail)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-2 text-center">
                                    <input type="checkbox" name="challan_ids[]" value="{{ $avail->id }}" class="rounded border-slate-300 dark:border-slate-600" />
                                </td>
                                <td class="px-4 py-2 font-semibold">#{{ $avail->challan_no }}</td>
                                <td class="px-4 py-2 text-slate-500">{{ $avail->challan_date?->format('d M Y') }}</td>
                                <td class="px-4 py-2">{{ $avail->vehicle?->vehicle_number ?? '-' }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $avail->bilties_count }}</td>
                                <td class="px-4 py-2 text-right tabular-nums font-semibold">{{ number_format((float) $avail->challan_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('dispatchSettlement', () => ({
        c: {
            challan_ki_raqam: {{ (float) old('collective.challan_ki_raqam', $collective['challan_ki_raqam'] ?? 0) }},
            gariyon_ka_kharcha: {{ (float) old('collective.gariyon_ka_kharcha', $collective['gariyon_ka_kharcha'] ?? 0) }},
            sabka_custom_akhrajaat: {{ (float) old('collective.sabka_custom_akhrajaat', $collective['sabka_custom_akhrajaat'] ?? 0) }},
            mojuda_custom_akhrajaat: {{ (float) old('collective.mojuda_custom_akhrajaat', $collective['mojuda_custom_akhrajaat'] ?? 0) }},
            mojuda_gari_commission: {{ (float) old('collective.mojuda_gari_commission', $collective['mojuda_gari_commission'] ?? 0) }},
            sabka_gari_commission: {{ (float) old('collective.sabka_gari_commission', $collective['sabka_gari_commission'] ?? 0) }},
            manshiyana_commission: {{ (float) old('collective.manshiyana_commission', $collective['manshiyana_commission'] ?? 0) }},
            deegar_katoti: {{ (float) old('collective.deegar_katoti', $collective['deegar_katoti'] ?? 0) }},
            deegar_shehr_peshgi: {{ (float) old('collective.deegar_shehr_peshgi', $collective['deegar_shehr_peshgi'] ?? 0) }},
            sabka_kat_akhrajaat: {{ (float) old('collective.sabka_kat_akhrajaat', $collective['sabka_kat_akhrajaat'] ?? 0) }},
            sabka_gari_bohnj: {{ (float) old('collective.sabka_gari_bohnj', $collective['sabka_gari_bohnj'] ?? 0) }},
        },
        get panel1Deductions() {
            return (Number(this.c.gariyon_ka_kharcha) || 0)
                + (Number(this.c.sabka_custom_akhrajaat) || 0)
                + (Number(this.c.mojuda_custom_akhrajaat) || 0)
                + (Number(this.c.mojuda_gari_commission) || 0);
        },
        get kabilAdaRaqam() {
            return (Number(this.c.challan_ki_raqam) || 0) - this.panel1Deductions;
        },
        get panel2Total() {
            return (Number(this.c.sabka_gari_commission) || 0)
                + (Number(this.c.manshiyana_commission) || 0)
                + (Number(this.c.deegar_katoti) || 0)
                + (Number(this.c.deegar_shehr_peshgi) || 0)
                + (Number(this.c.sabka_kat_akhrajaat) || 0)
                + (Number(this.c.sabka_gari_bohnj) || 0);
        },
        get groupDiff() {
            return this.kabilAdaRaqam - this.panel2Total;
        },
        syncChallanSum() {
            let sum = 0;
            document.querySelectorAll('input[data-challan-amount="1"]').forEach((el) => {
                sum += Number(el.value) || 0;
            });
            this.c.challan_ki_raqam = Math.round(sum * 100) / 100;
        },
        fmt(v) {
            return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    }));
});
</script>
@endpush
