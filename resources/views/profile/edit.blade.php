@extends('layouts.dashboard')

@section('title', 'My Profile')

@section('content')
    @php
        $avatarConfig = [
            'initialUrl' => $user->avatar ? \App\Support\Upload::url($user->avatar) : '',
            'maxSizeMb' => 2,
            'acceptTypes' => ['image/jpeg', 'image/png', 'image/webp', '.jpg', '.jpeg', '.png', '.webp'],
        ];
        $appearanceConfig = [
            'mode' => $appearance['mode'] ?? 'light',
            'accent' => $appearance['accent'] ?? ($brand['default_accent'] ?? '#3B82F6'),
            'defaultAccent' => $brand['default_accent'] ?? '#3B82F6',
            'userKey' => $appearance['userKey'] ?? 'guest',
        ];
    @endphp

    <div class="space-y-6 max-w-5xl">
        {{-- Header --}}
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">My Profile</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage your personal details, account password, and device appearance preferences.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left Column: Profile Details --}}
            <div class="lg:col-span-2 space-y-6">
                <form
                    method="POST"
                    action="{{ route('profile.update') }}"
                    enctype="multipart/form-data"
                    class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-5"
                >
                    @csrf
                    @method('PUT')

                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Profile Information</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Update your display name, username, contact details, and avatar.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">
                            {{ $user->is_super ? 'Super Admin' : 'Standard User' }}
                        </span>
                    </div>

                    {{-- Avatar Dropzone --}}
                    <div x-data="fileDropzone(@js($avatarConfig))" class="space-y-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Profile Avatar</label>
                        <div
                            @dragover.prevent="dragging = true"
                            @dragleave.prevent="dragging = false"
                            @drop="handleDrop($event)"
                            :class="dragging ? 'border-accent-500 bg-accent-soft' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50'"
                            class="rounded-xl border-2 border-dashed p-4 flex flex-col sm:flex-row items-center gap-4 transition-colors"
                        >
                            <div class="shrink-0">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Avatar preview" class="h-16 w-16 rounded-full object-cover border border-slate-200 dark:border-slate-700" />
                                </template>
                                <template x-if="!previewUrl">
                                    <div class="h-16 w-16 rounded-full bg-accent-500 text-white text-lg font-bold flex items-center justify-center">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 text-center sm:text-left min-w-0">
                                <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                    Drag &amp; drop an image here, or
                                    <button type="button" @click="$refs.input.click()" class="text-accent-500 hover:underline font-semibold">browse</button>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">JPG, PNG, or WEBP up to 2 MB.</p>
                                <p x-show="fileName" x-text="fileName" class="text-[11px] font-medium text-accent-600 dark:text-accent-400 mt-1 truncate"></p>
                            </div>
                            <input
                                x-ref="input"
                                type="file"
                                name="avatar"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                @change="handleSelect($event)"
                                class="hidden"
                            />
                            <button
                                type="button"
                                x-show="fileName"
                                @click="clear()"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:border-rose-400 hover:text-rose-600"
                            >
                                Clear
                            </button>
                        </div>
                        @if($user->avatar)
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 pt-1">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500" />
                                <span>Remove current avatar</span>
                            </label>
                        @endif
                        @error('avatar')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                        >
                            <i class="ri-save-line text-sm"></i>
                            <span>Save Profile</span>
                        </button>
                    </div>
                </form>

                {{-- Change Password --}}
                <form
                    method="POST"
                    action="{{ route('profile.password') }}"
                    class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4"
                >
                    @csrf
                    @method('PUT')

                    <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Change Password</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Use a strong password of at least 8 characters.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="current_password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Current Password <span class="text-rose-500">*</span></label>
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                            @error('current_password')
                                <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">New Password <span class="text-rose-500">*</span></label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                            @error('password')
                                <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Confirm Password <span class="text-rose-500">*</span></label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                        >
                            <i class="ri-lock-password-line text-sm"></i>
                            <span>Update Password</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Right Column: Appearance --}}
            <div class="space-y-6">
                <div
                    x-data="profileAppearance(@js($appearanceConfig))"
                    class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-5"
                >
                    <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Device Appearance</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Saved locally for your account on this browser.</p>
                    </div>

                    {{-- Theme Mode --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Theme Mode</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                @click="selectMode('system')"
                                :class="mode === 'system' ? 'border-accent-500 bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-slate-300'"
                                class="flex flex-col items-center gap-1 px-2 py-2.5 rounded-lg border text-xs transition-colors"
                            >
                                <i class="ri-computer-line text-base"></i>
                                <span>System</span>
                            </button>
                            <button
                                type="button"
                                @click="selectMode('light')"
                                :class="mode === 'light' ? 'border-accent-500 bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-slate-300'"
                                class="flex flex-col items-center gap-1 px-2 py-2.5 rounded-lg border text-xs transition-colors"
                            >
                                <i class="ri-sun-line text-base"></i>
                                <span>Light</span>
                            </button>
                            <button
                                type="button"
                                @click="selectMode('dark')"
                                :class="mode === 'dark' ? 'border-accent-500 bg-accent-soft text-accent-600 dark:text-accent-400 font-semibold' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-slate-300'"
                                class="flex flex-col items-center gap-1 px-2 py-2.5 rounded-lg border text-xs transition-colors"
                            >
                                <i class="ri-moon-line text-base"></i>
                                <span>Dark</span>
                            </button>
                        </div>
                    </div>

                    {{-- Accent Color Presets --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Accent Color</label>
                        <div class="grid grid-cols-4 gap-2">
                            <template x-for="preset in presets" :key="preset.hex">
                                <button
                                    type="button"
                                    @click="selectAccent(preset.hex)"
                                    :title="preset.name"
                                    :class="accent.toUpperCase() === preset.hex.toUpperCase() ? 'ring-2 ring-offset-2 ring-slate-900 dark:ring-white dark:ring-offset-slate-900' : 'border border-slate-200 dark:border-slate-700'"
                                    class="h-9 rounded-lg flex items-center justify-center transition-all"
                                    :style="{ backgroundColor: preset.hex }"
                                >
                                    <i x-show="accent.toUpperCase() === preset.hex.toUpperCase()" class="ri-check-line text-white text-sm"></i>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Custom Hex --}}
                    <div class="space-y-1.5">
                        <label for="custom_accent" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Custom Hex</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="color"
                                :value="accent"
                                @input="selectAccent($event.target.value)"
                                class="h-9 w-11 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent cursor-pointer p-0.5"
                            />
                            <input
                                id="custom_accent"
                                type="text"
                                :value="accent"
                                @change="selectAccent($event.target.value)"
                                maxlength="7"
                                placeholder="#3B82F6"
                                class="flex-1 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-200 dark:border-slate-800 flex justify-between items-center">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Branch: {{ $user->branch?->name ?? 'All Branches' }}</span>
                        <button
                            type="button"
                            @click="resetDefaults()"
                            class="text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-accent-500"
                        >
                            Reset Default
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
