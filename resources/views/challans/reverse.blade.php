@extends('layouts.dashboard')

@section('title', 'Reverse Challan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Reverse Completed Challans</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Revert COMPLETED challans (not yet assigned to a dispatch) back to INCOMPLETE for editing.</p>
        </div>
        <a
            href="{{ route('challans.index') }}"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-300 hover:border-accent-500"
        >
            <i class="ri-arrow-left-line"></i>
            <span>Back to Challans</span>
        </a>
    </div>

    <form method="GET" action="{{ route('challans.reverse') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Challan #, clerk, vehicle..."
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-accent-500"
                />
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
                <a href="{{ route('challans.reverse') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:border-accent-500">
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
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($items as $challan)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">
                                <a href="{{ route('challans.edit', $challan->id) }}" class="text-accent-500 hover:underline">#{{ $challan->challan_no }}</a>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $challan->challan_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $challan->vehicle?->vehicle_number ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $challan->loading_clerk ?: '-' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $challan->bilties_count }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $challan->delivery_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ number_format((float) $challan->challan_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <form
                                    method="POST"
                                    action="{{ route('challans.reverse.store', $challan->id) }}"
                                    onsubmit="return confirm('Revert Challan #{{ $challan->challan_no }} back to INCOMPLETE?')"
                                    class="inline"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium"
                                    >
                                        <i class="ri-arrow-go-back-line"></i>
                                        <span class="btn-label">Reverse to Incomplete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                No completed, non-dispatched challans available to reverse.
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
@endsection
