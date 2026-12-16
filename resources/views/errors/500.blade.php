@extends('layouts.auth')
@section('title', 'Server Error')
@section('content')
<div class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center space-y-4">
    <div class="mx-auto h-12 w-12 rounded-xl bg-rose-500/15 text-rose-500 flex items-center justify-center text-2xl">
        <i class="ri-error-warning-line"></i>
    </div>
    <h1 class="text-xl font-bold">Something went wrong</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">We hit an unexpected error. Please try again in a moment.</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium">
        <i class="ri-arrow-left-line"></i>
        <span>{{ auth()->check() ? 'Back to Dashboard' : 'Sign in' }}</span>
    </a>
</div>
@endsection
