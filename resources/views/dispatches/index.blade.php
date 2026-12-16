@extends($isPrint ? 'layouts.print' : 'layouts.dashboard')

@section('title', 'Truck Dispatches')

@section('content')
@if($isPrint)
    <x-brand.print-header title="Truck Dispatches Register" />
    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-slate-800">
                <th class="border border-slate-300 px-2 py-1.5 text-left">Dispatch #</th>
                <th class="border border-slate-300 px-2 py-1.5 text-left">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 text-left">Vehicle</th>
                <th class="border border-slate-300 px-2 py-1.5 text-right">Challans</th>
                <th class="border border-slate-300 px-2 py-1.5 text-right">Challan Total</th>
                <th class="border border-slate-300 px-2 py-1.5 text-right">Net Payable</th>
                <th class="border border-slate-300 px-2 py-1.5 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $dispatch)
                @php
                    $col = (array) ($dispatch->json_values['collective'] ?? []);
                @endphp
                <tr>
                    <td class="border border-slate-300 px-2 py-1 font-semibold">#{{ $dispatch->id }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $dispatch->dispatch_date?->format('d M Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $dispatch->vehicle?->vehicle_number ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ $dispatch->challans_count }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) ($col['challan_ki_raqam'] ?? 0), 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format((float) ($col['kabil_ada_raqam'] ?? 0), 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center">{{ $dispatch->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No dispatches found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@else
    <div class="space-y-5" x-data="dispatchIndex">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Truck Dispatches</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Group completed challans by vehicle and manage 2-panel collective settlements.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Truck Dispatches Register')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
                >
                    <i class="ri-printer-line"></i>
                    <span>Print</span>
                </button>
                <button
                    type="button"
                    @click="showNewForm = !showNewForm"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold"
                >
                    <i class="ri-add-line"></i>
                    <span>New Dispatch</span>
                </button>
            </div>
        </div>

        {{-- New Blank Dispatch Form --}}
        <form
            x-show="showNewForm"
            x-cloak
            method="POST"
            action="{{ route('dispatches.store') }}"
            class="rounded-xl border border-accent-500/40 bg-white dark:bg-slate-900 p-4"
        >
            @csrf
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-accent-500">Create New Dispatch</h2>
                <button type="button" @click="showNewForm = false" class="text-slate-400 hover:text-slate-600">
                    <i class="ri-close-line"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Vehicle <span class="text-rose-500">*</span></label>
                    <select name="vehicle_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">Select Vehicle</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}">
                                {{ $vehicle->vehicle_number }}@if($vehicle->driver_name) — {{ $vehicle->driver_name }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Dispatch Date</label>
                    <input type="date" name="dispatch_date" value="{{ now()->format('Y-m-d') }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Remarks</label>
                    <input type="text" name="remarks" placeholder="Optional remarks..." class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500" />
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold">
                        <i class="ri-save-line"></i>
                        <span class="btn-label">Create Dispatch</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Pending Completed Challans by Vehicle --}}
        @if($pendingGroups->isNotEmpty())
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <i class="ri-truck-line mr-1 text-accent-500"></i>Completed Challans Ready for Dispatch
                    </h2>
                    <span class="text-[11px] text-slate-400">{{ $pendingGroups->count() }} vehicle(s) waiting</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($pendingGroups as $group)
                        <div class="rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-3 flex flex-col justify-between gap-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                        {{ $group['vehicle']?->vehicle_number ?? 'Vehicle #' . $group['vehicle_id'] }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $group['vehicle']?->driver_name ?: 'No driver listed' }}
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30">
                                    {{ $group['challans_count'] }} Challan(s)
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs border-t border-slate-200 dark:border-slate-700 pt-2">
                                <span class="text-slate-500">Challan Total:</span>
                                <span class="font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format((float) $group['total_challan_amount'], 2) }}</span>
                            </div>
                            <form method="POST" action="{{ route('dispatches.store') }}">
                                @csrf
                                <input type="hidden" name="vehicle_id" value="{{ $group['vehicle_id'] }}" />
                                <input type="hidden" name="dispatch_date" value="{{ now()->format('Y-m-d') }}" />
                                @foreach($group['challans'] as $c)
                                    <input type="hidden" name="challan_ids[]" value="{{ $c->id }}" />
                                @endforeach
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold">
                                    <i class="ri-send-plane-line"></i>
                                    <span class="btn-label">Dispatch {{ $group['challans_count'] }} Challan(s)</span>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Filters --}}
        <form method="GET" action="{{ route('dispatches.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Dispatch #, challan #, vehicle..."
                            class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Statuses</option>
                        @foreach(['DRAFT', 'PENDING', 'DISPATCHED'] as $statusOption)
                            <option value="{{ $statusOption }}" @selected(($filters['status'] ?? '') === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Vehicle</label>
                    <select name="vehicle_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Vehicles</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((string) ($filters['vehicle_id'] ?? '') === (string) $vehicle->id)>{{ $vehicle->vehicle_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500" />
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500" />
                </div>
            </div>
            <div class="mt-3 flex items-center justify-end gap-2">
                @if(array_filter($filters))
                    <a href="{{ route('dispatches.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:border-accent-500">Clear</a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                    <i class="ri-filter-3-line"></i>
                    <span class="btn-label">Filter</span>
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Dispatch #</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Vehicle</th>
                            <th class="px-4 py-3 text-right">Challans</th>
                            <th class="px-4 py-3 text-right">Challan Total</th>
                            <th class="px-4 py-3 text-right">Net Payable</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($items as $dispatch)
                            @php
                                $col = (array) ($dispatch->json_values['collective'] ?? []);
                                $badgeClass = match ($dispatch->status) {
                                    'DISPATCHED' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
                                    'PENDING' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30',
                                    default => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/30',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                    <a href="{{ route('dispatches.edit', $dispatch->id) }}" class="text-accent-500 hover:underline">#{{ $dispatch->id }}</a>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $dispatch->dispatch_date?->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $dispatch->vehicle?->vehicle_number ?? '-' }}</div>
                                    @if($dispatch->vehicle?->driver_name)
                                        <div class="text-[11px] text-slate-400">{{ $dispatch->vehicle->driver_name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-medium">{{ $dispatch->challans_count }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) ($col['challan_ki_raqam'] ?? 0), 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100">
                                    {{ number_format((float) ($col['kabil_ada_raqam'] ?? 0), 2) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                        {{ $dispatch->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            onclick="window.openPrintModal('{{ route('dispatches.print', $dispatch->id) }}', 'Dispatch #{{ $dispatch->id }}')"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            title="Print Dispatch"
                                        >
                                            <i class="ri-printer-line"></i>
                                        </button>
                                        <a
                                            href="{{ route('dispatches.edit', $dispatch->id) }}"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            title="Edit Dispatch"
                                        >
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        @if($dispatch->status !== 'DISPATCHED' || auth()->user()?->is_super)
                                            <form
                                                method="POST"
                                                action="{{ route('dispatches.destroy', $dispatch->id) }}"
                                                onsubmit="return confirm('Delete Dispatch #{{ $dispatch->id }} and detach all challans?')"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-500 hover:border-rose-500 hover:bg-rose-500/10"
                                                    title="Delete Dispatch"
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
                                <td colspan="8" class="px-4 py-10 text-center text-slate-400">No dispatches found matching the current filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('dispatchIndex', () => ({
        showNewForm: false,
    }));
});
</script>
@endpush
