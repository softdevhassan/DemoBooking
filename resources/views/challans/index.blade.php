@extends($isPrint ? 'layouts.print' : 'layouts.dashboard')

@section('title', 'Challans')

@section('content')
@if($isPrint)
    <x-brand.print-header title="Challans Register" />
    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100 text-slate-800">
                <th class="border border-slate-300 px-2 py-1.5 text-left">Challan #</th>
                <th class="border border-slate-300 px-2 py-1.5 text-left">Date</th>
                <th class="border border-slate-300 px-2 py-1.5 text-left">Vehicle</th>
                <th class="border border-slate-300 px-2 py-1.5 text-left">Loading Clerk</th>
                <th class="border border-slate-300 px-2 py-1.5 text-right">Bilties</th>
                <th class="border border-slate-300 px-2 py-1.5 text-right">Delivery</th>
                <th class="border border-slate-300 px-2 py-1.5 text-right">Challan Amt</th>
                <th class="border border-slate-300 px-2 py-1.5 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $challan)
                <tr>
                    <td class="border border-slate-300 px-2 py-1 font-semibold">#{{ $challan->challan_no }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $challan->challan_date?->format('d M Y') }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $challan->vehicle?->vehicle_number ?? '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1">{{ $challan->loading_clerk ?: '-' }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ $challan->bilties_count }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums">{{ number_format((float) $challan->delivery_amount, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-right tabular-nums font-semibold">{{ number_format((float) $challan->challan_amount, 2) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center">{{ $challan->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="border border-slate-300 px-2 py-4 text-center text-slate-500">No challans found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@else
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Challans</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Manage loading challans, linked bilties, and delivery settlements.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('challans.reverse') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
                >
                    <i class="ri-arrow-go-back-line"></i>
                    <span>Reverse Challan</span>
                </a>
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Challans Register')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
                >
                    <i class="ri-printer-line"></i>
                    <span>Print</span>
                </button>
                <a
                    href="{{ route('challans.create') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold"
                >
                    <i class="ri-add-line"></i>
                    <span>New Challan</span>
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('challans.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Challan #, clerk, vehicle..."
                            class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Statuses</option>
                        @foreach(['INCOMPLETE', 'COMPLETED', 'PENDING'] as $statusOption)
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
            </div>
            <div class="mt-3 flex items-center justify-end gap-2">
                @if(array_filter($filters))
                    <a href="{{ route('challans.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:border-accent-500">
                        Clear
                    </a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                    <i class="ri-filter-3-line"></i>
                    <span class="btn-label">Filter</span>
                </button>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase text-[11px] border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Challan #</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Vehicle</th>
                            <th class="px-4 py-3">Loading Clerk</th>
                            <th class="px-4 py-3 text-right">Bilties</th>
                            <th class="px-4 py-3 text-right">Delivery</th>
                            <th class="px-4 py-3 text-right">Challan Amt</th>
                            <th class="px-4 py-3 text-center">Dispatch</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($items as $challan)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                    <a href="{{ route('challans.edit', $challan->id) }}" class="text-accent-500 hover:underline">
                                        #{{ $challan->challan_no }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                    {{ $challan->challan_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">{{ $challan->vehicle?->vehicle_number ?? '-' }}</div>
                                    @if($challan->vehicle?->driver_name)
                                        <div class="text-[11px] text-slate-400">{{ $challan->vehicle->driver_name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $challan->loading_clerk ?: '-' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-medium">{{ $challan->bilties_count }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $challan->delivery_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100">
                                    {{ number_format((float) $challan->challan_amount, 2) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($challan->dispatch_id)
                                        <a href="{{ route('dispatches.edit', $challan->dispatch_id) }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">
                                            <i class="ri-truck-line"></i>
                                            #{{ $challan->dispatch_id }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @php
                                        $badgeClass = match ($challan->status) {
                                            'COMPLETED' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
                                            'PENDING' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30',
                                            default => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/30',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                        {{ $challan->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            onclick="window.openPrintModal('{{ route('challans.print', $challan->id) }}', 'Challan #{{ $challan->challan_no }}')"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            title="Print Challan"
                                        >
                                            <i class="ri-printer-line"></i>
                                        </button>
                                        <a
                                            href="{{ route('challans.edit', $challan->id) }}"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                            title="Edit Challan"
                                        >
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        @if($challan->status === 'INCOMPLETE' || auth()->user()?->is_super)
                                            <form
                                                method="POST"
                                                action="{{ route('challans.destroy', $challan->id) }}"
                                                onsubmit="return confirm('Delete Challan #{{ $challan->challan_no }} and detach all bilties?')"
                                                class="inline"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-500 hover:border-rose-500 hover:bg-rose-500/10"
                                                    title="Delete Challan"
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
                                    No challans found matching the current filters.
                                </td>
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
