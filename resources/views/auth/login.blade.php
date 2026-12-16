@extends('layouts.auth')
@section('title', 'Sign in')

@section('content')
<div class="w-full max-w-4xl rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden grid grid-cols-1 md:grid-cols-12">
    {{-- Left Brand Panel --}}
    <div class="md:col-span-5 p-8 bg-slate-50 dark:bg-slate-950/60 border-b md:border-b-0 md:border-r border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-8">
        <div class="space-y-5">
            <div class="flex items-center gap-3">
                <x-brand.logo class="h-11 w-11" :short="true" />
                <div>
                    <div class="text-base font-bold text-slate-900 dark:text-slate-100 leading-tight">{{ $brand['name'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $brand['short_name'] }}</div>
                </div>
            </div>

            <div class="space-y-2 pt-2">
                <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100 leading-snug">{{ $brand['full_name'] }}</h2>
                @if(!empty($brand['tagline']))
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $brand['tagline'] }}</p>
                @endif
            </div>
        </div>

        <div class="space-y-3 text-xs text-slate-600 dark:text-slate-400">
            <div class="flex items-center gap-2.5">
                <span class="h-7 w-7 rounded-lg bg-accent-soft text-accent-600 dark:text-accent-400 flex items-center justify-center shrink-0">
                    <i class="ri-truck-line text-sm"></i>
                </span>
                <span>Bilties, Challans &amp; Truck Dispatch</span>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="h-7 w-7 rounded-lg bg-accent-soft text-accent-600 dark:text-accent-400 flex items-center justify-center shrink-0">
                    <i class="ri-bill-line text-sm"></i>
                </span>
                <span>Party Billing, SRB Tax &amp; Settlements</span>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="h-7 w-7 rounded-lg bg-accent-soft text-accent-600 dark:text-accent-400 flex items-center justify-center shrink-0">
                    <i class="ri-booklet-line text-sm"></i>
                </span>
                <span>Double-Entry Accounts &amp; Reports</span>
            </div>
        </div>
    </div>

    {{-- Right Sign In Form --}}
    <div class="md:col-span-7 p-6 sm:p-8 md:p-10 flex flex-col justify-center">
        <div class="mb-6">
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Sign in</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Enter your username and password to open your workspace.</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="username" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Username</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                        <i class="ri-user-line text-base"></i>
                    </span>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Enter username"
                        class="w-full pl-10 pr-3.5 py-2.5 text-sm rounded-lg border @error('username') border-rose-500 @else border-slate-300 dark:border-slate-700 @enderror bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-accent-500"
                    />
                </div>
            </div>

            <div x-data="{ show: false }">
                <label for="password" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                        <i class="ri-lock-2-line text-base"></i>
                    </span>
                    <input
                        id="password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder="Enter password"
                        class="w-full pl-10 pr-10 py-2.5 text-sm rounded-lg border @error('password') border-rose-500 @else border-slate-300 dark:border-slate-700 @enderror bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-accent-500"
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                        aria-label="Toggle password visibility"
                    >
                        <i :class="show ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 dark:border-slate-700">
                    <span>Keep me signed in</span>
                </label>

                <a href="{{ route('track.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-accent-600 dark:text-accent-400 hover:underline">
                    <i class="ri-map-pin-line"></i>
                    <span>Track Bilty</span>
                </a>
            </div>

            <button
                type="submit"
                class="w-full py-2.5 px-4 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500 min-h-[44px]"
            >
                <span class="btn-label">Sign in</span>
            </button>
        </form>
    </div>
</div>
@endsection
