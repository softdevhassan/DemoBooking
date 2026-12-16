@extends('layouts.dashboard')

@section('title', 'Vehicles & Drivers')

@php
    $crudConfig = [
        'storeUrl' => route('vehicles.store'),
        'baseUrl' => url('vehicles'),
        'defaults' => [
            'vehicle_number' => '',
            'driver_name' => '',
            'driver_phone' => '',
        ],
    ];
@endphp

@section('content')
    <div x-data="masterCrud(@js($crudConfig))" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Vehicles &amp; Drivers</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage fleet registration numbers and driver contact details.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Vehicles & Drivers Directory')"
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
                    <span>Add Vehicle</span>
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('vehicles.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Vehicle number, driver name, driver phone..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">Filter</button>
                    <a href="{{ route('vehicles.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Clear</a>
                </div>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 font-semibold">#</th>
                            <th class="px-4 py-3 font-semibold">Vehicle Number</th>
                            <th class="px-4 py-3 font-semibold">Driver Name</th>
                            <th class="px-4 py-3 font-semibold">Driver Phone</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($vehicles as $idx => $vehicle)
                            @php
                                $rowPayload = [
                                    'id' => $vehicle->id,
                                    'vehicle_number' => $vehicle->vehicle_number,
                                    'driver_name' => $vehicle->driver_name ?? '',
                                    'driver_phone' => $vehicle->driver_phone ?? '',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 text-slate-500 tabular-nums">{{ ($vehicles->firstItem() ?? 1) + $idx }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900 dark:text-slate-100">{{ $vehicle->vehicle_number }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $vehicle->driver_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $vehicle->driver_phone ?? '-' }}</td>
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
                                            @click="confirmDelete('{{ route('vehicles.destroy', $vehicle) }}', '{{ addslashes($vehicle->vehicle_number) }}')"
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
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">
                                    <i class="ri-inbox-line text-2xl block mb-1"></i>
                                    Nothing found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($vehicles->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $vehicles->links() }}
                </div>
            @endif
        </div>

        <div x-show="formOpen" x-cloak @keydown.escape.window="formOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60">
            <div @click.outside="formOpen = false" class="w-full max-w-lg rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="editing ? 'Edit Vehicle' : 'New Vehicle'"></h2>
                    <button type="button" @click="formOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form method="POST" :action="formAction" class="p-5 space-y-4">
                    @csrf
                    <template x-if="editing">
                        <input type="hidden" name="_method" value="PUT" />
                    </template>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Vehicle Number <span class="text-rose-500">*</span></label>
                        <input type="text" name="vehicle_number" x-model="form.vehicle_number" required placeholder="e.g. LEA-1234" class="w-full px-3 py-2 text-sm uppercase rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        @error('vehicle_number')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Driver Name</label>
                            <input type="text" name="driver_name" x-model="form.driver_name" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('driver_name')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Driver Phone</label>
                            <input type="text" name="driver_phone" x-model="form.driver_phone" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                            @error('driver_phone')<p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="formOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">Save Vehicle</button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="deleteOpen" x-cloak @keydown.escape.window="deleteOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60">
            <div @click.outside="deleteOpen = false" class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="ri-alarm-warning-line text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Delete Vehicle</h3>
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
        },
        openEdit(el) {
            const row = JSON.parse(el.dataset.row || '{}');
            this.editing = true;
            this.editId = row.id;
            this.form = { ...config.defaults, ...row };
            this.formOpen = true;
        },
        confirmDelete(url, label) {
            this.deleteUrl = url;
            this.deleteLabel = label;
            this.deleteOpen = true;
        },
    }));
});
</script>
@endpush
