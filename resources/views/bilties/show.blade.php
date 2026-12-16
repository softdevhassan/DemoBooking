@extends('layouts.dashboard')

@section('title', 'Bilty ' . $bilty->bilty_no)

@section('content')
    @php
        $itemsTotal = $bilty->entries->sum(fn ($e): float => ((float) $e->qty * (float) $e->qty_rate) + ((float) $e->weight * (float) $e->weight_rate));
        $chargesTotal = (float) $bilty->lifter + (float) $bilty->mazdori + (float) $bilty->bilty + (float) $bilty->other_exp + (float) $bilty->home_delivery;
        $netTotal = max(0.0, (float) $bilty->sub_total - (float) $bilty->discount);
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $bilty->bilty_no }}</h1>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                            {{ $bilty->bilty_type }}
                        </span>
                        @if($bilty->is_cancelled)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/15 text-rose-600 dark:text-rose-400">Cancelled</span>
                        @elseif($bilty->bilty_status === 'PAID')
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Paid</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-600 dark:text-amber-400">To Pay</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Booked on {{ $bilty->bilty_date?->format('d M Y, h:i A') }}
                        @if($bilty->branch)
                            &middot; {{ $bilty->branch->name }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('bilties.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-arrow-left-line"></i>
                    <span>Back</span>
                </a>

                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('bilties.print', $bilty) }}', 'Bilty {{ $bilty->bilty_no }}')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line"></i>
                    <span>Print</span>
                </button>

                <a
                    href="{{ route('bilties.edit', $bilty) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-edit-line"></i>
                    <span>Edit</span>
                </a>

                @if($bilty->challan_id === null)
                    <form method="POST" action="{{ route('bilties.toggle-cancel', $bilty) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium {{ $bilty->is_cancelled ? 'text-emerald-600 hover:border-emerald-500' : 'text-amber-600 hover:border-amber-500' }}"
                        >
                            <i class="{{ $bilty->is_cancelled ? 'ri-arrow-go-back-line' : 'ri-close-circle-line' }}"></i>
                            <span>{{ $bilty->is_cancelled ? 'Restore' : 'Cancel' }}</span>
                        </button>
                    </form>
                @endif

                @if(auth()->user()?->is_super || $bilty->challan_id === null)
                    <form
                        method="POST"
                        action="{{ route('bilties.destroy', $bilty) }}"
                        onsubmit="return confirm('Delete bilty {{ $bilty->bilty_no }}? This cannot be undone.');"
                        class="inline"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-rose-600 hover:border-rose-500"
                        >
                            <i class="ri-delete-bin-line"></i>
                            <span>Delete</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Route & Party Details --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 space-y-1">
                <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Destination</div>
                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $bilty->city?->city_name ?? '-' }}</div>
                @if($bilty->forwardedCity)
                    <div class="text-xs text-slate-500 dark:text-slate-400">Forwarded to {{ $bilty->forwardedCity->city_name }}</div>
                @endif
                @if($bilty->dc_mark)
                    <div class="text-xs text-slate-500 dark:text-slate-400 pt-1">DC Mark: <span class="font-medium text-slate-700 dark:text-slate-200">{{ $bilty->dc_mark }}</span></div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 space-y-1">
                <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Sender</div>
                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $bilty->sender?->name ?? '-' }}</div>
                @if($bilty->sender?->phone)
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $bilty->sender->phone }}</div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 space-y-1">
                <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Receiver</div>
                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $bilty->receiver?->name ?? '-' }}</div>
                @if($bilty->receiver?->phone)
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $bilty->receiver->phone }}</div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 space-y-1">
                <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Party Account</div>
                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $bilty->account?->account_title ?? '-' }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $bilty->account?->account_code ?? '' }}</div>
            </div>
        </div>

        {{-- Cargo Items Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Cargo Items</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $bilty->entries->count() }} {{ $bilty->entries->count() === 1 ? 'item' : 'items' }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold w-10 text-center">#</th>
                            <th class="px-4 py-2.5 font-semibold">Item</th>
                            <th class="px-4 py-2.5 font-semibold">Packing</th>
                            <th class="px-4 py-2.5 font-semibold">Details</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Qty</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Qty Rate</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Weight</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Wt Rate</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($bilty->entries as $idx => $entry)
                            @php
                                $rowTotal = ((float) $entry->qty * (float) $entry->qty_rate) + ((float) $entry->weight * (float) $entry->weight_rate);
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5 text-center text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ $entry->item?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ $entry->packingUnit?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-slate-500 dark:text-slate-400">{{ $entry->details ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float) $entry->qty, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float) $entry->qty_rate, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float) $entry->weight, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float) $entry->weight_rate, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-900 dark:text-slate-100">{{ number_format($rowTotal, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-6 text-center text-slate-400">No items recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Charges, Totals & Dispatch Info --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 md:p-5 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Charges &amp; Dispatch Info</h2>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                    <div class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Lifter</div>
                        <div class="font-semibold tabular-nums mt-0.5">{{ number_format((float) $bilty->lifter, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Mazdori</div>
                        <div class="font-semibold tabular-nums mt-0.5">{{ number_format((float) $bilty->mazdori, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Bilty Fee</div>
                        <div class="font-semibold tabular-nums mt-0.5">{{ number_format((float) $bilty->bilty, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Other Exp</div>
                        <div class="font-semibold tabular-nums mt-0.5">{{ number_format((float) $bilty->other_exp, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Home Delivery</div>
                        <div class="font-semibold tabular-nums mt-0.5">{{ number_format((float) $bilty->home_delivery, 2) }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                    <div>
                        <div class="text-[11px] font-medium text-slate-400 uppercase tracking-wider mb-1">Remarks</div>
                        <p class="text-slate-700 dark:text-slate-300">{{ $bilty->bilty_remarks ?: 'None' }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-medium text-slate-400 uppercase tracking-wider mb-1">Linked Records</div>
                        <div>
                            <span class="text-slate-500 dark:text-slate-400">Challan:</span>
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $bilty->challan ? $bilty->challan->challan_no : 'Not assigned' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 dark:text-slate-400">Party Bill:</span>
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $bilty->partyBill ? $bilty->partyBill->bill_no : 'Not billed' }}</span>
                        </div>
                        @if($bilty->received_datetime)
                            <div>
                                <span class="text-slate-500 dark:text-slate-400">Received:</span>
                                <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ $bilty->received_datetime->format('d M Y, h:i A') }}</span>
                            </div>
                        @endif
                        @if($bilty->updater)
                            <div>
                                <span class="text-slate-500 dark:text-slate-400">Updated by:</span>
                                <span class="font-medium text-slate-700 dark:text-slate-300">{{ $bilty->updater->name }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Summary Box --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 md:p-5 space-y-2.5 text-xs">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100 mb-2">Settlement Summary</h2>
                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                    <span>Items Freight</span>
                    <span class="tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ number_format($itemsTotal, 2) }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                    <span>Additional Charges</span>
                    <span class="tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ number_format($chargesTotal, 2) }}</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 font-semibold text-slate-900 dark:text-slate-100">
                    <span>Sub Total</span>
                    <span class="tabular-nums text-sm">{{ number_format((float) $bilty->sub_total, 2) }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                    <span>Discount</span>
                    <span class="tabular-nums font-medium">{{ number_format((float) $bilty->discount, 2) }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                    <span>Net Total</span>
                    <span class="tabular-nums font-medium text-slate-900 dark:text-slate-100">{{ number_format($netTotal, 2) }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                    <span>Paid</span>
                    <span class="tabular-nums font-medium text-emerald-600 dark:text-emerald-400">{{ number_format((float) $bilty->paid, 2) }}</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
                    <span class="font-bold text-slate-900 dark:text-slate-100">Balance Due</span>
                    <span class="text-base font-bold tabular-nums {{ (float) $bilty->due > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                        {{ number_format((float) $bilty->due, 2) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
@endsection
