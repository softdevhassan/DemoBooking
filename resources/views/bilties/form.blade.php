@extends('layouts.dashboard')

@section('title', $bilty ? 'Edit Bilty ' . $bilty->bilty_no : 'New Bilty')

@php
    $isEdit = $bilty !== null;

    $initialSettlement = 'TO_PAY';
    if ($isEdit) {
        if ($bilty->not_pay) {
            $initialSettlement = 'TO_PAY';
        } elseif ($bilty->bilty_status === 'PAID') {
            $initialSettlement = 'PAID';
        } else {
            $initialSettlement = 'TO_PAY';
        }
    }

    $initialDate = old('bilty_date');
    if (! $initialDate) {
        if ($isEdit && $bilty->bilty_date) {
            $initialDate = $bilty->bilty_date->format('Y-m-d\TH:i');
        } elseif ($defaultType === 'MANUAL' && ! empty($fixedDate)) {
            $initialDate = $fixedDate;
        } else {
            $initialDate = now()->format('Y-m-d\TH:i');
        }
    }

    $initialEntries = old('entries');
    if (! is_array($initialEntries) || count($initialEntries) === 0) {
        if ($isEdit && $bilty->entries->isNotEmpty()) {
            $initialEntries = $bilty->entries->map(fn ($e): array => [
                'item_id' => (string) $e->item_id,
                'packing_unit_id' => (string) $e->packing_unit_id,
                'custom_packing_unit_name' => '',
                'qty' => (float) $e->qty,
                'qty_rate' => (float) $e->qty_rate,
                'weight' => (float) $e->weight,
                'weight_rate' => (float) $e->weight_rate,
                'details' => (string) ($e->details ?? ''),
            ])->values()->all();
        } else {
            $initialEntries = [[
                'item_id' => '',
                'packing_unit_id' => (string) ($packingUnits->first()?->id ?? ''),
                'custom_packing_unit_name' => '',
                'qty' => 0,
                'qty_rate' => 0,
                'weight' => 0,
                'weight_rate' => 0,
                'details' => '',
            ]];
        }
    }

    $initialAccountId = (string) old('account_id', $isEdit ? $bilty->account_id : ($defaultToPayAccountId ?? ''));

    $formConfig = [
        'isEdit' => $isEdit,
        'biltyType' => old('bilty_type', $defaultType),
        'nextAutoNo' => $nextAutoNo,
        'lastManualNo' => $lastManualNo,
        'biltyNo' => old('bilty_no', $isEdit ? $bilty->bilty_no : ($defaultType === 'AUTOMATIC' ? $nextAutoNo : '')),
        'biltyDate' => $initialDate,
        'fixDate' => (bool) old('fix_date', ! empty($fixedDate)),
        'settlementMode' => old('settlement_mode', $initialSettlement),
        'defaultToPayAccountId' => $defaultToPayAccountId ? (string) $defaultToPayAccountId : '',
        'cityId' => (string) old('city_id', $isEdit ? $bilty->city_id : ''),
        'customCity' => (bool) old('custom_city_name'),
        'customForwardedCity' => (bool) old('custom_forwarded_city_name'),
        'accountId' => $initialAccountId,
        'customSender' => (bool) old('custom_sender_name'),
        'customReceiver' => (bool) old('custom_receiver_name'),
        'lifter' => (float) old('lifter', $isEdit ? $bilty->lifter : 0),
        'mazdori' => (float) old('mazdori', $isEdit ? $bilty->mazdori : 0),
        'biltyFee' => (float) old('bilty', $isEdit ? $bilty->bilty : 0),
        'otherExp' => (float) old('other_exp', $isEdit ? $bilty->other_exp : 0),
        'homeDelivery' => (float) old('home_delivery', $isEdit ? $bilty->home_delivery : 0),
        'discount' => (float) old('discount', $isEdit ? $bilty->discount : 0),
        'paid' => (float) old('paid', $isEdit ? $bilty->paid : 0),
        'entries' => array_values($initialEntries),
        'items' => $items->map(fn ($item): array => [
            'id' => (string) $item->id,
            'name' => $item->name,
        ])->values()->all(),
        'defaultPackingUnitId' => (string) ($packingUnits->first()?->id ?? ''),
        'lookupUrl' => route('item-rates.lookup'),
        'fixDateUrl' => route('bilties.fix-date'),
        'csrfToken' => csrf_token(),
    ];
@endphp

@section('content')
    <div x-data="biltyForm(@js($formConfig))" @keydown.window="handleGlobalKey($event)" class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                    {{ $isEdit ? 'Edit Bilty ' . $bilty->bilty_no : 'New Bilty' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Shortcuts: <kbd class="px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-700 text-[10px]">Alt+A</kbd> or
                    <kbd class="px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-700 text-[10px]">F2</kbd> to add row,
                    <kbd class="px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-700 text-[10px]">Enter</kbd> on last row for new row.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ $isEdit ? route('bilties.show', $bilty) : route('bilties.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-arrow-left-line"></i>
                    <span>Back</span>
                </a>
            </div>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('bilties.update', $bilty) : route('bilties.store') }}"
            @submit="onFormSubmit($event)"
            class="space-y-5"
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            {{-- Top Card: Numbering, Date, Settlement Mode --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 md:p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                    {{-- Auto / Manual Toggle --}}
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Bilty Type</label>
                        <input type="hidden" name="bilty_type" x-model="biltyType">
                        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60">
                            <button
                                type="button"
                                @click="setBiltyType('AUTOMATIC')"
                                :class="biltyType === 'AUTOMATIC' ? 'bg-accent-500 text-white font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800'"
                                class="px-2.5 py-1.5 rounded-md text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                Auto ({{ $nextAutoNo }})
                            </button>
                            <button
                                type="button"
                                @click="setBiltyType('MANUAL')"
                                :class="biltyType === 'MANUAL' ? 'bg-accent-500 text-white font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800'"
                                class="px-2.5 py-1.5 rounded-md text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                Manual
                            </button>
                        </div>
                    </div>

                    {{-- Bilty Number --}}
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                            Bilty #
                            <span x-show="biltyType === 'MANUAL' && lastManualNo" class="text-[11px] font-normal text-slate-400">
                                (Last: <span x-text="lastManualNo"></span>)
                            </span>
                        </label>
                        <input
                            type="text"
                            name="bilty_no"
                            x-model="biltyNo"
                            :readonly="biltyType === 'AUTOMATIC'"
                            :required="biltyType === 'MANUAL'"
                            placeholder="Enter manual bilty #"
                            class="w-full px-3 py-2 text-sm rounded-lg border @error('bilty_no') border-rose-500 @else border-slate-300 dark:border-slate-700 @enderror bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 read-only:bg-slate-50 dark:read-only:bg-slate-800/60 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('bilty_no')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Bilty Date + Fix Date --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Date &amp; Time</label>
                            <label x-show="biltyType === 'MANUAL'" class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="fix_date"
                                    value="1"
                                    x-model="fixDate"
                                    @change="syncFixedDate()"
                                    class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                                />
                                <span>Fix Date</span>
                            </label>
                        </div>
                        <input
                            type="datetime-local"
                            name="bilty_date"
                            x-model="biltyDate"
                            required
                            class="w-full px-3 py-2 text-sm rounded-lg border @error('bilty_date') border-rose-500 @else border-slate-300 dark:border-slate-700 @enderror bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('bilty_date')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Settlement Mode --}}
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Settlement Mode</label>
                        <input type="hidden" name="settlement_mode" x-model="settlementMode">
                        <div class="grid grid-cols-2 gap-1 p-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60">
                            <button
                                type="button"
                                @click="setSettlementMode('TO_PAY')"
                                :class="settlementMode === 'TO_PAY' ? 'bg-amber-500 text-white font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800'"
                                class="px-2 py-1.5 rounded-md text-[11px] transition-colors focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                To Pay
                            </button>
                            <button
                                type="button"
                                @click="setSettlementMode('PAID')"
                                :class="settlementMode === 'PAID' ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800'"
                                class="px-2 py-1.5 rounded-md text-[11px] transition-colors focus:outline-none focus:ring-2 focus:ring-accent-500"
                            >
                                Paid
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Route, Branch, Party Account --}}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Destination City <span class="text-rose-500">*</span></label>
                            <button
                                type="button"
                                @click="customCity = !customCity"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-medium text-accent-600 dark:text-accent-400 hover:border-accent-500"
                            >
                                <i :class="customCity ? 'ri-list-check' : 'ri-add-line'"></i>
                                <span x-text="customCity ? 'Select Saved' : 'Custom City'"></span>
                            </button>
                        </div>
                        <div x-show="!customCity">
                            <select
                                name="city_id"
                                x-model="cityId"
                                x-ref="citySelect"
                                :disabled="customCity"
                                :required="!customCity"
                                @change="refreshAllRates()"
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                            >
                                <option value="">Select City</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}">{{ $city->city_name }}</option>
                                @endforeach
                            </select>
                            @error('city_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div x-show="customCity" x-cloak>
                            <input
                                type="text"
                                name="custom_city_name"
                                :disabled="!customCity"
                                :required="customCity"
                                value="{{ old('custom_city_name') }}"
                                placeholder="Enter custom city name"
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                            @error('custom_city_name')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Forwarded City</label>
                            <button
                                type="button"
                                @click="customForwardedCity = !customForwardedCity"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-medium text-accent-600 dark:text-accent-400 hover:border-accent-500"
                            >
                                <i :class="customForwardedCity ? 'ri-list-check' : 'ri-add-line'"></i>
                                <span x-text="customForwardedCity ? 'Select Saved' : 'Custom City'"></span>
                            </button>
                        </div>
                        <div x-show="!customForwardedCity">
                            <select
                                name="forwarded_city_id"
                                :disabled="customForwardedCity"
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                            >
                                <option value="">Direct (None)</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" @selected((string) old('forwarded_city_id', $isEdit ? $bilty->forwarded_city_id : '') === (string) $city->id)>
                                        {{ $city->city_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('forwarded_city_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div x-show="customForwardedCity" x-cloak>
                            <input
                                type="text"
                                name="custom_forwarded_city_name"
                                :disabled="!customForwardedCity"
                                value="{{ old('custom_forwarded_city_name') }}"
                                placeholder="Enter custom forwarded city"
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                            @error('custom_forwarded_city_name')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Party Account <span class="text-rose-500">*</span></label>
                        <select
                            name="account_id"
                            x-model="accountId"
                            x-ref="accountSelect"
                            @change="refreshAllRates()"
                            required
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                        >
                            <option value="">Select Party Account</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->account_code }} - {{ $acc->account_title }}</option>
                            @endforeach
                        </select>
                        @error('account_id')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Branch</label>
                        <select
                            name="branch_id"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                        >
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('branch_id', $isEdit ? $bilty->branch_id : ($branches->first()?->id ?? 1)) === (string) $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('branch_id')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Sender & Receiver with Inline + Custom --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                    {{-- Sender --}}
                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3 space-y-2.5 bg-slate-50/40 dark:bg-slate-800/20">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Sender <span class="text-rose-500">*</span></label>
                            <button
                                type="button"
                                @click="customSender = !customSender"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-medium text-accent-600 dark:text-accent-400 hover:border-accent-500"
                            >
                                <i :class="customSender ? 'ri-list-check' : 'ri-add-line'"></i>
                                <span x-text="customSender ? 'Select Saved' : 'Custom'"></span>
                            </button>
                        </div>

                        <div x-show="!customSender">
                            <select
                                name="sender_id"
                                :disabled="customSender"
                                :required="!customSender"
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                            >
                                <option value="">Select Sender</option>
                                @foreach($senders as $sender)
                                    <option value="{{ $sender->id }}" @selected((string) old('sender_id', $isEdit ? $bilty->sender_id : '') === (string) $sender->id)>
                                        {{ $sender->name }}{{ $sender->phone ? ' (' . $sender->phone . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('sender_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="customSender" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <input
                                    type="text"
                                    name="custom_sender_name"
                                    :disabled="!customSender"
                                    :required="customSender"
                                    value="{{ old('custom_sender_name') }}"
                                    placeholder="Sender name"
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                />
                                @error('custom_sender_name')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <input
                                    type="text"
                                    name="custom_sender_phone"
                                    :disabled="!customSender"
                                    value="{{ old('custom_sender_phone') }}"
                                    placeholder="Sender phone (optional)"
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                />
                            </div>
                        </div>
                    </div>

                    {{-- Receiver --}}
                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3 space-y-2.5 bg-slate-50/40 dark:bg-slate-800/20">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">Receiver <span class="text-rose-500">*</span></label>
                            <button
                                type="button"
                                @click="customReceiver = !customReceiver"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-medium text-accent-600 dark:text-accent-400 hover:border-accent-500"
                            >
                                <i :class="customReceiver ? 'ri-list-check' : 'ri-add-line'"></i>
                                <span x-text="customReceiver ? 'Select Saved' : 'Custom'"></span>
                            </button>
                        </div>

                        <div x-show="!customReceiver">
                            <select
                                name="receiver_id"
                                :disabled="customReceiver"
                                :required="!customReceiver"
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                            >
                                <option value="">Select Receiver</option>
                                @foreach($receivers as $receiver)
                                    <option value="{{ $receiver->id }}" @selected((string) old('receiver_id', $isEdit ? $bilty->receiver_id : '') === (string) $receiver->id)>
                                        {{ $receiver->name }}{{ $receiver->phone ? ' (' . $receiver->phone . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('receiver_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="customReceiver" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <input
                                    type="text"
                                    name="custom_receiver_name"
                                    :disabled="!customReceiver"
                                    :required="customReceiver"
                                    value="{{ old('custom_receiver_name') }}"
                                    placeholder="Receiver name"
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                />
                                @error('custom_receiver_name')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <input
                                    type="text"
                                    name="custom_receiver_phone"
                                    :disabled="!customReceiver"
                                    value="{{ old('custom_receiver_phone') }}"
                                    placeholder="Receiver phone (optional)"
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DC Mark & Remarks --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">DC / Gate Pass Mark</label>
                        <input
                            type="text"
                            name="dc_mark"
                            value="{{ old('dc_mark', $isEdit ? $bilty->dc_mark : '') }}"
                            placeholder="Optional DC mark"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Remarks</label>
                        <input
                            type="text"
                            name="bilty_remarks"
                            value="{{ old('bilty_remarks', $isEdit ? $bilty->bilty_remarks : '') }}"
                            placeholder="Special instructions or notes"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>
            </div>

            {{-- Cargo Items Table --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Cargo Items</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Item rates auto-fill when Party, City, and Item match saved rates.</p>
                    </div>
                    <button
                        type="button"
                        @click="addRow(true)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                    >
                        <i class="ri-add-line"></i>
                        <span>Add Row</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="px-3 py-2.5 font-semibold w-8 text-center">#</th>
                                <th class="px-3 py-2.5 font-semibold min-w-[180px]">Item</th>
                                <th class="px-3 py-2.5 font-semibold min-w-[140px]">Packing</th>
                                <th class="px-3 py-2.5 font-semibold w-24">Qty</th>
                                <th class="px-3 py-2.5 font-semibold w-28">Qty Rate</th>
                                <th class="px-3 py-2.5 font-semibold w-24">Weight</th>
                                <th class="px-3 py-2.5 font-semibold w-28">Wt Rate</th>
                                <th class="px-3 py-2.5 font-semibold min-w-[140px]">Details</th>
                                <th class="px-3 py-2.5 font-semibold text-right w-28">Row Total</th>
                                <th class="px-3 py-2.5 font-semibold w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="(row, idx) in entries" :key="idx">
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <td class="px-3 py-2 text-center text-slate-400 tabular-nums" x-text="idx + 1"></td>
                                    <td class="px-3 py-2">
                                        <div class="flex items-center gap-1">
                                        <select
                                            :name="`entries[${idx}][item_id]`"
                                            x-model="row.item_id"
                                            @change="syncRowItem(idx)"
                                            :data-row-item="idx"
                                            required
                                            class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        >
                                            <option value="">Select item</option>
                                            @foreach($items as $item)
                                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <select
                                            :name="`entries[${idx}][packing_unit_id]`"
                                            x-model="row.packing_unit_id"
                                            required
                                            class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"
                                        >
                                            <option value="">Unit</option>
                                            @foreach($packingUnits as $unit)
                                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" @click="row.customUnit = !row.customUnit" class="shrink-0 h-8 px-2 rounded-lg border border-slate-300 dark:border-slate-700 text-[11px] font-semibold text-accent-600 hover:bg-accent-soft" title="Add custom unit"><i class="ri-add-line mr-0.5"></i>Custom</button>
                                        </div>
                                        <input x-show="row.customUnit" x-cloak type="text" :name="`entries[${idx}][custom_packing_unit_name]`" x-model="row.custom_packing_unit_name" placeholder="Custom unit" class="mt-1 w-full px-2.5 py-1.5 text-xs rounded-lg border border-accent-500 bg-white dark:bg-slate-900" />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :name="`entries[${idx}][qty]`"
                                            x-model.number="row.qty"
                                            @keydown.enter="handleRowEnter($event, idx)"
                                            class="w-full px-2.5 py-1.5 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :name="`entries[${idx}][qty_rate]`"
                                            x-model.number="row.qty_rate"
                                            @keydown.enter="handleRowEnter($event, idx)"
                                            class="w-full px-2.5 py-1.5 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :name="`entries[${idx}][weight]`"
                                            x-model.number="row.weight"
                                            @keydown.enter="handleRowEnter($event, idx)"
                                            class="w-full px-2.5 py-1.5 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :name="`entries[${idx}][weight_rate]`"
                                            x-model.number="row.weight_rate"
                                            @keydown.enter="handleRowEnter($event, idx)"
                                            class="w-full px-2.5 py-1.5 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        />
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="text"
                                            :name="`entries[${idx}][details]`"
                                            x-model="row.details"
                                            @keydown.enter="handleRowEnter($event, idx)"
                                            placeholder="Mark / note"
                                            class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                        />
                                    </td>
                                    <td class="px-3 py-2 text-right font-semibold tabular-nums text-slate-900 dark:text-slate-100" x-text="formatMoney(rowTotal(row))"></td>
                                    <td class="px-3 py-2 text-center">
                                        <button
                                            type="button"
                                            @click="removeRow(idx)"
                                            :disabled="entries.length <= 1"
                                            title="Remove row"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-600 hover:border-rose-500 disabled:opacity-40"
                                        >
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                @error('entries')
                    <p class="px-4 py-2 text-xs text-rose-600 dark:text-rose-400 border-t border-slate-100 dark:border-slate-800">{{ $message }}</p>
                @enderror
            </div>

            {{-- Bottom Grid: Charges & Totals --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                {{-- Charges --}}
                <div class="lg:col-span-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 md:p-5">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100 mb-3">Additional Charges</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Lifter</label>
                            <input type="number" step="0.01" min="0" name="lifter" x-model.number="lifter" class="w-full px-3 py-2 text-sm text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Mazdori</label>
                            <input type="number" step="0.01" min="0" name="mazdori" x-model.number="mazdori" class="w-full px-3 py-2 text-sm text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Bilty Fee</label>
                            <input type="number" step="0.01" min="0" name="bilty" x-model.number="biltyFee" class="w-full px-3 py-2 text-sm text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Other Exp</label>
                            <input type="number" step="0.01" min="0" name="other_exp" x-model.number="otherExp" class="w-full px-3 py-2 text-sm text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Home Delivery</label>
                            <input type="number" step="0.01" min="0" name="home_delivery" x-model.number="homeDelivery" class="w-full px-3 py-2 text-sm text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                        </div>
                    </div>
                </div>

                {{-- Summary & Payment --}}
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 md:p-5 space-y-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Totals &amp; Settlement</h2>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span>Items Freight</span>
                            <span class="font-medium tabular-nums text-slate-900 dark:text-slate-100" x-text="formatMoney(itemsTotal())"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span>Extra Charges</span>
                            <span class="font-medium tabular-nums text-slate-900 dark:text-slate-100" x-text="formatMoney(chargesTotal())"></span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 font-semibold text-slate-900 dark:text-slate-100">
                            <span>Sub Total</span>
                            <span class="tabular-nums text-sm" x-text="formatMoney(subTotal())"></span>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1">
                            <label class="text-slate-600 dark:text-slate-400">Discount</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="discount"
                                x-model.number="discount"
                                class="w-32 px-2.5 py-1.5 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <label class="text-slate-600 dark:text-slate-400">
                                Paid
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="paid"
                                x-model.number="paid"
                                class="w-32 px-2.5 py-1.5 text-xs text-right tabular-nums rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 read-only:bg-slate-100 dark:read-only:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
                            <span class="font-bold text-slate-900 dark:text-slate-100">Balance Due</span>
                            <span
                                class="text-base font-bold tabular-nums"
                                :class="dueAmount() > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'"
                                x-text="formatMoney(dueAmount())"
                            ></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-end gap-2">
                        @if(! $isEdit)
                            <button
                                type="submit"
                                name="save_and_new"
                                value="1"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-lg border border-accent-500 text-accent-600 dark:text-accent-400 hover:bg-accent-soft text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                            >
                                <span class="btn-label inline-flex items-center gap-1.5">
                                    <i class="ri-add-circle-line"></i>
                                    <span>Save &amp; New</span>
                                </span>
                            </button>
                        @endif
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                        >
                            <span class="btn-label inline-flex items-center gap-1.5">
                                <i class="ri-save-line"></i>
                                <span>{{ $isEdit ? 'Update Bilty' : 'Save Bilty' }}</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    window.Alpine.data('biltyForm', (config) => ({
        isEdit: Boolean(config.isEdit),
        biltyType: config.biltyType || 'AUTOMATIC',
        nextAutoNo: config.nextAutoNo || '',
        lastManualNo: config.lastManualNo || '',
        biltyNo: config.biltyNo || '',
        biltyDate: config.biltyDate || '',
        fixDate: Boolean(config.fixDate),
        settlementMode: config.settlementMode || 'TO_PAY',
        defaultToPayAccountId: config.defaultToPayAccountId || '',
        cityId: config.cityId || '',
        customCity: Boolean(config.customCity),
        customForwardedCity: Boolean(config.customForwardedCity),
        accountId: config.accountId || '',
        customSender: Boolean(config.customSender),
        customReceiver: Boolean(config.customReceiver),
        lifter: Number(config.lifter || 0),
        mazdori: Number(config.mazdori || 0),
        biltyFee: Number(config.biltyFee || 0),
        otherExp: Number(config.otherExp || 0),
        homeDelivery: Number(config.homeDelivery || 0),
        discount: Number(config.discount || 0),
        paid: Number(config.paid || 0),
        entries: Array.isArray(config.entries) && config.entries.length ? config.entries : [],
        items: Array.isArray(config.items) ? config.items : [],
        defaultPackingUnitId: config.defaultPackingUnitId || '',
        lookupUrl: config.lookupUrl,
        fixDateUrl: config.fixDateUrl,
        csrfToken: config.csrfToken,

        setBiltyType(type) {
            this.biltyType = type;
            if (type === 'AUTOMATIC') {
                this.biltyNo = this.isEdit ? this.biltyNo : this.nextAutoNo;
            } else if (!this.isEdit && this.biltyNo === this.nextAutoNo) {
                this.biltyNo = '';
            }
        },

        setSettlementMode(mode) {
            this.settlementMode = mode;
            if (mode === 'PAID') {
                const net = Math.max(0, this.subTotal() - Number(this.discount || 0));
                this.paid = Number(net.toFixed(2));
            } else if (mode === 'TO_PAY') {
                if (!this.accountId && this.defaultToPayAccountId) {
                    this.accountId = this.defaultToPayAccountId;
                    this.$nextTick(() => {
                        if (this.$refs.accountSelect) {
                            this.$refs.accountSelect.value = this.accountId;
                            this.$refs.accountSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }
            }
        },

        async syncFixedDate() {
            try {
                await fetch(this.fixDateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        date: this.fixDate ? this.biltyDate : '',
                    }),
                });
            } catch (e) {
                // Non-blocking session preference
            }
        },

        rowTotal(row) {
            const q = Number(row.qty || 0);
            const qr = Number(row.qty_rate || 0);
            const w = Number(row.weight || 0);
            const wr = Number(row.weight_rate || 0);
            return (q * qr) + (w * wr);
        },

        itemsTotal() {
            return this.entries.reduce((sum, row) => sum + this.rowTotal(row), 0);
        },

        chargesTotal() {
            return Number(this.lifter || 0)
                + Number(this.mazdori || 0)
                + Number(this.biltyFee || 0)
                + Number(this.otherExp || 0)
                + Number(this.homeDelivery || 0);
        },

        subTotal() {
            return this.itemsTotal() + this.chargesTotal();
        },

        dueAmount() {
            const net = Math.max(0, this.subTotal() - Number(this.discount || 0));
            return Math.max(0, net - Number(this.paid || 0));
        },

        formatMoney(val) {
            return Number(val || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },

        addRow(focusNew = false) {
            this.entries.push({
                item_id: '',
                packing_unit_id: this.defaultPackingUnitId,
                custom_packing_unit_name: '',
                customUnit: false,
                qty: 0,
                qty_rate: 0,
                weight: 0,
                weight_rate: 0,
                details: '',
            });

            if (focusNew) {
                const targetIdx = this.entries.length - 1;
                this.$nextTick(() => {
                    const input = document.querySelector(`input[data-row-item="${targetIdx}"]`);
                    if (input) {
                        input.focus();
                    }
                });
            }
        },

        syncRowItem(idx) {
            const row = this.entries[idx];
            if (!row) return;
            if (row.item_id) this.fetchItemRate(idx);
        },

        removeRow(idx) {
            if (this.entries.length <= 1) return;
            this.entries.splice(idx, 1);
        },

        handleRowEnter(event, idx) {
            event.preventDefault();
            if (idx === this.entries.length - 1) {
                this.addRow(true);
            }
        },

        handleGlobalKey(event) {
            if ((event.altKey && event.key.toLowerCase() === 'a') || event.key === 'F2') {
                event.preventDefault();
                this.addRow(true);
            }
        },

        async fetchItemRate(idx) {
            const row = this.entries[idx];
            if (!row || this.customCity || !this.accountId || !this.cityId || !row.item_id) {
                return;
            }

            try {
                const params = new URLSearchParams({
                    account_id: this.accountId,
                    city_id: this.cityId,
                    item_id: row.item_id,
                });
                const res = await fetch(`${this.lookupUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                row.qty_rate = Number(data.qty_rate || 0);
                row.weight_rate = Number(data.weight_rate || 0);
                row.labour_rate = Number(data.labour_rate || 0);
            } catch (e) {
                // Ignore rate lookup network errors
            }
        },

        refreshAllRates() {
            this.entries.forEach((row, idx) => {
                if (row.item_id) {
                    this.fetchItemRate(idx);
                }
            });
        },

        onFormSubmit(event) {
            if (this.entries.length === 0) {
                event.preventDefault();
                if (window.notify) {
                    window.notify('error', 'Add at least one cargo item row.');
                }
            }
        },
    }));
});
</script>
@endpush
