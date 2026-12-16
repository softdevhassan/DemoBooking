@extends('layouts.dashboard')

@section('title', $user->exists ? 'Edit User' : 'New User')

@section('content')
    @php
        $isEdit = $user->exists;
        $selectedRoutes = old('allowed_routes', $user->allowed_routes ?? []);
        if (! is_array($selectedRoutes)) {
            $selectedRoutes = [];
        }
        $permConfig = [
            'isSuper' => (bool) old('is_super', $user->is_super),
            'selected' => array_values(array_map('strval', $selectedRoutes)),
        ];
    @endphp

    <div class="space-y-5 max-w-5xl">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $isEdit ? 'Edit User: '.$user->name : 'Create New User' }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Configure account credentials, branch scope, and module access permissions.</p>
            </div>
            <div class="flex items-center gap-2">
                @if($isEdit)
                    <a
                        href="{{ route('users.show', $user) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                    >
                        <i class="ri-eye-line text-sm"></i>
                        <span>View Profile</span>
                    </a>
                @endif
                <a
                    href="{{ route('users.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-arrow-left-line text-sm"></i>
                    <span>Back to Users</span>
                </a>
            </div>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}"
            x-data="userPermissionsForm(@js($permConfig))"
            class="space-y-6"
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            {{-- Account Details --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
                <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Account Details</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Full Name <span class="text-rose-500">*</span></label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            required
                            value="{{ old('name', $user->name) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('name')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="username" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Username <span class="text-rose-500">*</span></label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            required
                            value="{{ old('username', $user->username) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('username')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Email Address <span class="text-rose-500">*</span></label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            value="{{ old('email', $user->email) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('email')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Phone Number</label>
                        <input
                            id="phone"
                            name="phone"
                            type="text"
                            value="{{ old('phone', $user->phone) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('phone')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="branch_id" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Assigned Branch</label>
                        <select
                            id="branch_id"
                            name="branch_id"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        >
                            <option value="">All Branches</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('branch_id', $user->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        @error('branch_id')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                            Password @if(! $isEdit)<span class="text-rose-500">*</span>@endif
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            @if(! $isEdit) required @endif
                            autocomplete="new-password"
                            placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'Minimum 8 characters' }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('password')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                            Confirm Password @if(! $isEdit)<span class="text-rose-500">*</span>@endif
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            @if(! $isEdit) required @endif
                            autocomplete="new-password"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="details" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Notes / Details</label>
                        <input
                            id="details"
                            name="details"
                            type="text"
                            value="{{ old('details', $user->details) }}"
                            placeholder="Optional role description or remarks..."
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('details')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Role & Flags --}}
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-6">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', $user->is_active ?? true))
                            @disabled($user->is_system)
                            class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                        />
                        <span>Account Active</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                        <input
                            type="checkbox"
                            name="is_super"
                            value="1"
                            x-model="isSuper"
                            @disabled($user->is_system)
                            class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                        />
                        <span>Super Administrator (Full Access)</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                        <input
                            type="checkbox"
                            name="must_change_password"
                            value="1"
                            @checked(old('must_change_password', $user->must_change_password))
                            class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                        />
                        <span>Require Password Change on Next Login</span>
                    </label>
                </div>
            </div>

            {{-- Module Permissions --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Module Route Permissions</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            <span x-show="isSuper">Super Administrators automatically have access to all modules.</span>
                            <span x-show="!isSuper">Select which modules this user can access.</span>
                        </p>
                    </div>
                    <div x-show="!isSuper" class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="selectAll()"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                        >
                            Select All
                        </button>
                        <button
                            type="button"
                            @click="clearAll()"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-rose-400"
                        >
                            Clear All
                        </button>
                    </div>
                </div>

                <div :class="isSuper ? 'opacity-50 pointer-events-none' : ''" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($permissionGroups as $group)
                        @php $groupSlugs = array_column($group['items'], 'slug'); @endphp
                        <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $group['group'] }}</span>
                                <button
                                    type="button"
                                    @click="toggleGroup(@js($groupSlugs))"
                                    class="text-[11px] font-medium text-accent-500 hover:underline"
                                >
                                    Toggle
                                </button>
                            </div>
                            <div class="space-y-1.5">
                                @foreach($group['items'] as $item)
                                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            name="allowed_routes[]"
                                            value="{{ $item['slug'] }}"
                                            x-model="selected"
                                            class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                                        />
                                        <span>{{ $item['name'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <a
                    href="{{ route('users.index') }}"
                    class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-slate-300"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-save-line text-sm"></i>
                    <span>{{ $isEdit ? 'Update User' : 'Create User' }}</span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                const allSlugs = @js(collect($permissionGroups)->flatMap(fn ($g) => array_column($g['items'], 'slug'))->values()->all());

                Alpine.data('userPermissionsForm', (config) => ({
                    isSuper: Boolean(config.isSuper),
                    selected: Array.isArray(config.selected) ? config.selected : [],
                    selectAll() {
                        this.selected = [...allSlugs];
                    },
                    clearAll() {
                        this.selected = [];
                    },
                    toggleGroup(slugs) {
                        const allPresent = slugs.every((s) => this.selected.includes(s));
                        if (allPresent) {
                            this.selected = this.selected.filter((s) => !slugs.includes(s));
                        } else {
                            const merged = new Set([...this.selected, ...slugs]);
                            this.selected = Array.from(merged);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
