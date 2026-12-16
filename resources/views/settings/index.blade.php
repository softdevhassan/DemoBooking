@extends('layouts.dashboard')

@section('title', 'System Settings')

@section('content')
    @php
        $logoConfig = [
            'initialUrl' => !empty($settings['logo']) ? \App\Support\Upload::url((string) $settings['logo']) : '',
            'maxSizeMb' => 2,
            'acceptTypes' => ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml', '.jpg', '.jpeg', '.png', '.webp', '.svg'],
        ];
        $faviconConfig = [
            'initialUrl' => !empty($settings['favicon']) ? \App\Support\Upload::url((string) $settings['favicon']) : '',
            'maxSizeMb' => 1,
            'acceptTypes' => ['image/x-icon', 'image/png', 'image/webp', 'image/svg+xml', 'image/jpeg', '.ico', '.png', '.webp', '.svg', '.jpg', '.jpeg'],
        ];
        $initialPhones = old('phones', $phones);
        if (! is_array($initialPhones) || count($initialPhones) === 0) {
            $initialPhones = [''];
        }
        $defaultAccent = old('default_accent', $settings['default_accent'] ?? ($brand['default_accent'] ?? '#3B82F6'));
    @endphp

    <div class="space-y-6 max-w-5xl">
        {{-- Header --}}
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">System Settings</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Configure company branding and contact details.</p>
        </div>

        <form
            method="POST"
            action="{{ route('settings.update') }}"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @method('PUT')

            {{-- Brand Identity --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-5">
                <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Brand &amp; Company Identity</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Displayed across the dashboard header, login screen, and printouts.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="brand_name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Brand Name <span class="text-rose-500">*</span></label>
                        <input
                            id="brand_name"
                            name="brand_name"
                            type="text"
                            required
                            value="{{ old('brand_name', $settings['brand_name'] ?? $brand['name']) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('brand_name')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="full_name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Full Legal Name <span class="text-rose-500">*</span></label>
                        <input
                            id="full_name"
                            name="full_name"
                            type="text"
                            required
                            value="{{ old('full_name', $settings['full_name'] ?? $brand['full_name']) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('full_name')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="short_name" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Short Code <span class="text-rose-500">*</span></label>
                        <input
                            id="short_name"
                            name="short_name"
                            type="text"
                            required
                            value="{{ old('short_name', $settings['short_name'] ?? $brand['short_name']) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('short_name')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="tagline" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Tagline</label>
                    <input
                        id="tagline"
                        name="tagline"
                        type="text"
                        value="{{ old('tagline', $settings['tagline'] ?? $brand['tagline']) }}"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('tagline')
                        <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Official Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $settings['email'] ?? $brand['email']) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('email')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="address" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Head Office Address</label>
                        <input
                            id="address"
                            name="address"
                            type="text"
                            value="{{ old('address', $settings['address'] ?? $brand['address']) }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('address')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Phone Numbers --}}
                <div x-data="settingsPhones(@js(array_values($initialPhones)))" class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Contact Phone Numbers</label>
                        <button
                            type="button"
                            @click="addPhone()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                        >
                            <i class="ri-add-line"></i>
                            <span>Add Phone</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <template x-for="(phone, idx) in phones" :key="idx">
                            <div class="flex items-center gap-1.5">
                                <input
                                    type="text"
                                    name="phones[]"
                                    x-model="phones[idx]"
                                    placeholder="0300-1234567"
                                    class="flex-1 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                />
                                <button
                                    type="button"
                                    @click="removePhone(idx)"
                                    x-show="phones.length > 1"
                                    class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-rose-600 hover:border-rose-300"
                                    aria-label="Remove phone"
                                >
                                    <i class="ri-delete-bin-line text-sm"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Brand Assets --}}
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-5">
                <div class="border-b border-slate-200 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Logo &amp; Favicon</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Upload custom brand logo and browser favicon.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    {{-- Logo --}}
                    <div x-data="fileDropzone(@js($logoConfig))" class="space-y-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Company Logo</label>
                        <div
                            @dragover.prevent="dragging = true"
                            @dragleave.prevent="dragging = false"
                            @drop="handleDrop($event)"
                            :class="dragging ? 'border-accent-500 bg-accent-soft' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50'"
                            class="rounded-xl border-2 border-dashed p-4 flex items-center gap-4 transition-colors"
                        >
                            <div class="shrink-0">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Logo preview" class="h-14 w-14 rounded-lg object-contain border border-slate-200 dark:border-slate-700 bg-white p-1" />
                                </template>
                                <template x-if="!previewUrl">
                                    <div class="h-14 w-14 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center">
                                        <i class="ri-image-line text-xl"></i>
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                    Drop logo or <button type="button" @click="$refs.input.click()" class="text-accent-500 hover:underline font-semibold">browse</button>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">PNG, JPG, WEBP, SVG up to 2 MB.</p>
                                <p x-show="fileName" x-text="fileName" class="text-[11px] font-medium text-accent-600 dark:text-accent-400 mt-1 truncate"></p>
                            </div>
                            <input
                                x-ref="input"
                                type="file"
                                name="logo"
                                accept=".jpg,.jpeg,.png,.webp,.svg,image/*"
                                @change="handleSelect($event)"
                                class="hidden"
                            />
                        </div>
                        @if(!empty($settings['logo']))
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500" />
                                <span>Remove current logo</span>
                            </label>
                        @endif
                        @error('logo')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Favicon --}}
                    <div x-data="fileDropzone(@js($faviconConfig))" class="space-y-2">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Browser Favicon</label>
                        <div
                            @dragover.prevent="dragging = true"
                            @dragleave.prevent="dragging = false"
                            @drop="handleDrop($event)"
                            :class="dragging ? 'border-accent-500 bg-accent-soft' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50'"
                            class="rounded-xl border-2 border-dashed p-4 flex items-center gap-4 transition-colors"
                        >
                            <div class="shrink-0">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Favicon preview" class="h-14 w-14 rounded-lg object-contain border border-slate-200 dark:border-slate-700 bg-white p-1" />
                                </template>
                                <template x-if="!previewUrl">
                                    <div class="h-14 w-14 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-500 flex items-center justify-center">
                                        <i class="ri-global-line text-xl"></i>
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                    Drop favicon or <button type="button" @click="$refs.input.click()" class="text-accent-500 hover:underline font-semibold">browse</button>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">ICO, PNG, SVG, WEBP up to 1 MB.</p>
                                <p x-show="fileName" x-text="fileName" class="text-[11px] font-medium text-accent-600 dark:text-accent-400 mt-1 truncate"></p>
                            </div>
                            <input
                                x-ref="input"
                                type="file"
                                name="favicon"
                                accept=".ico,.png,.svg,.webp,.jpg,.jpeg"
                                @change="handleSelect($event)"
                                class="hidden"
                            />
                        </div>
                        @if(!empty($settings['favicon']))
                            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <input type="checkbox" name="remove_favicon" value="1" class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500" />
                                <span>Remove current favicon</span>
                            </label>
                        @endif
                        @error('favicon')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-save-line text-sm"></i>
                    <span>Save Settings</span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('settingsPhones', (initial) => ({
                    phones: Array.isArray(initial) && initial.length ? initial : [''],
                    addPhone() {
                        this.phones.push('');
                    },
                    removePhone(idx) {
                        if (this.phones.length > 1) {
                            this.phones.splice(idx, 1);
                        }
                    },
                }));

                Alpine.data('accentInput', (initial) => ({
                    hex: initial || '#3B82F6',
                }));
            });
        </script>
    @endpush
@endsection
