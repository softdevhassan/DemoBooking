@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-5">
        {{-- Header, Quick Actions & Period Filters --}}
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 md:p-5 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Dashboard</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Freight operations from {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} to {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}.
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 lg:max-w-[72%]">
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2 w-full">
                    <input type="hidden" id="dashboard-preset" name="preset" value="{{ $preset }}" />
                    <div class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 p-1" role="tablist" aria-label="Dashboard period">
                        @foreach(['today' => 'Today', '7d' => '7 Days', '14d' => '14 Days', 'custom' => 'Custom'] as $tabValue => $tabLabel)
                            <button type="button" data-dashboard-preset="{{ $tabValue }}" class="dashboard-preset-tab px-3 py-1.5 rounded-md text-xs font-medium transition-colors {{ $preset === $tabValue ? 'bg-accent-soft text-accent-600 dark:text-accent-400' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}" aria-selected="{{ $preset === $tabValue ? 'true' : 'false' }}">{{ $tabLabel }}</button>
                        @endforeach
                    </div>

                    <input
                        type="date"
                        name="from_date"
                        value="{{ $fromDate }}"
                        id="dashboard-from-date" class="px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 {{ $preset === 'custom' ? '' : 'hidden' }}"
                    />
                    <input
                        type="date"
                        name="to_date"
                        value="{{ $toDate }}"
                        id="dashboard-to-date" class="px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 {{ $preset === 'custom' ? '' : 'hidden' }}"
                    />

                    <input type="hidden" name="trend_days" value="14" />

                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 hover:opacity-90 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-filter-3-line text-sm"></i>
                        <span>Apply</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Operational overview --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @php
                $dashboardKpis = [
                    ['label' => 'Total Bilties', 'value' => (int) ($kpis['total_shipments'] ?? 0), 'icon' => 'ri-file-list-3-line', 'tone' => 'bg-accent-soft text-accent-600 dark:text-accent-400'],
                    ['label' => 'Freight Billed', 'value' => 'PKR '.number_format((float) ($kpis['freight_billed'] ?? 0), 0), 'icon' => 'ri-money-rupee-circle-line', 'tone' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/30 dark:text-emerald-400'],
                    ['label' => 'Cash Collected', 'value' => 'PKR '.number_format((float) ($kpis['spot_cash_collected'] ?? 0), 0), 'icon' => 'ri-hand-coin-line', 'tone' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/30 dark:text-amber-400'],
                    ['label' => 'Receivables', 'value' => 'PKR '.number_format((float) ($kpis['receivables'] ?? 0), 0), 'icon' => 'ri-bank-card-line', 'tone' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/30 dark:text-rose-400'],
                ];
            @endphp
            @foreach($dashboardKpis as $kpi)
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $kpi['label'] }}</div>
                        <div class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100 tabular-nums truncate">{{ $kpi['value'] }}</div>
                        <div class="mt-1 text-[11px] text-slate-400">Selected period</div>
                    </div>
                    <span class="h-11 w-11 rounded-xl {{ $kpi['tone'] }} flex items-center justify-center shrink-0">
                        <i class="{{ $kpi['icon'] }} text-xl"></i>
                    </span>
                </div>
            @endforeach
        </div>

        @if((int) ($kpis['total_shipments'] ?? 0) === 0)
            <div class="rounded-xl border border-accent-500/25 bg-accent-soft/40 dark:bg-accent-500/10 p-5 md:p-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex items-start gap-3">
                    <span class="h-10 w-10 rounded-xl bg-accent-soft text-accent-600 dark:text-accent-400 flex items-center justify-center shrink-0">
                        <i class="ri-sparkling-2-line text-xl"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Your workspace is ready</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400 max-w-2xl">Start with a bilty to populate this dashboard. Add your senders, receivers and cities as you go — the overview will update automatically.</p>
                    </div>
                </div>
                <a href="{{ route('bilties.create') }}" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shrink-0 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500">
                    <i class="ri-add-line"></i>
                    <span>Create your first Bilty</span>
                </a>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        @if(!empty($settlementDoughnutChart['datasets'][0]['data']) && max(array_map('floatval', $settlementDoughnutChart['datasets'][0]['data'])) > 0)
            {{-- Settlement mix --}}
            <div class="min-w-0 xl:col-span-1"><x-chart-card title="Settlement mix" :chart="$settlementDoughnutChart" /></div>
        @endif

        @if(!empty($revenueBarChart['datasets'][0]['data']) && max(array_map('floatval', $revenueBarChart['datasets'][0]['data'])) > 0)
            {{-- Bilty freight revenue trend --}}
            <div class="min-w-0 xl:col-span-2"><x-chart-card title="Freight revenue trend" :chart="$revenueBarChart" /></div>
        @endif
        </div>

        {{-- Latest 10 Bilties --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Latest Bilties</h2>
                <a
                    href="{{ route('bilties.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-accent-600 dark:text-accent-400 hover:underline"
                >
                    <span>View All</span>
                    <i class="ri-arrow-right-line text-sm"></i>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Bilty #</th>
                            <th class="px-4 py-2.5 font-semibold">Date</th>
                            <th class="px-4 py-2.5 font-semibold">City</th>
                            <th class="px-4 py-2.5 font-semibold">Sender</th>
                            <th class="px-4 py-2.5 font-semibold">Receiver</th>
                            <th class="px-4 py-2.5 font-semibold">Status</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Sub Total</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Paid</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Due</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse($latestBilties as $b)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 {{ $b->is_cancelled ? 'opacity-60 line-through' : '' }}">
                                <td class="px-4 py-2.5 font-semibold">
                                    <a href="{{ route('bilties.show', $b) }}" class="text-accent-600 dark:text-accent-400 hover:underline">
                                        {{ $b->bilty_no }}
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ $b->bilty_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-700 dark:text-slate-200">{{ $b->city?->city_name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700 dark:text-slate-200">{{ $b->sender?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-700 dark:text-slate-200">{{ $b->receiver?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5">
                                    @if($b->is_cancelled)
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300">Cancelled</span>
                                    @elseif($b->bilty_status === 'PAID')
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">Paid</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300">To Pay</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-800 dark:text-slate-200">{{ number_format((float) $b->sub_total, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-800 dark:text-slate-200">{{ number_format((float) $b->paid, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100">{{ number_format((float) $b->due, 2) }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a
                                            href="{{ route('bilties.show', $b) }}"
                                            title="View"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-600"
                                        >
                                            <i class="ri-eye-line text-sm"></i>
                                        </a>
                                        <button
                                            type="button"
                                            title="Print"
                                            onclick="window.openPrintModal('{{ route('bilties.print', $b->id) }}', 'Bilty {{ $b->bilty_no }}')"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-600"
                                        >
                                            <i class="ri-printer-line text-sm"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                    Nothing here yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[action="{{ route('dashboard') }}"]');
    const preset = document.getElementById('dashboard-preset');
    const from = document.getElementById('dashboard-from-date');
    const to = document.getElementById('dashboard-to-date');
    if (!form || !preset || !from || !to) return;
    document.querySelectorAll('[data-dashboard-preset]').forEach((tab) => tab.addEventListener('click', () => {
        const value = tab.dataset.dashboardPreset;
        preset.value = value;
        document.querySelectorAll('[data-dashboard-preset]').forEach((item) => {
            const active = item.dataset.dashboardPreset === value;
            item.classList.toggle('bg-accent-soft', active);
            item.classList.toggle('text-accent-600', active);
            item.classList.toggle('dark:text-accent-400', active);
            item.classList.toggle('text-slate-600', !active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        const custom = value === 'custom';
        from.classList.toggle('hidden', !custom);
        to.classList.toggle('hidden', !custom);
        if (!custom) form.submit();
    }));
});
</script>
@endpush
