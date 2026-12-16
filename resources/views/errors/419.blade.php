@extends('layouts.auth')
@section('title', 'Page Expired')
@section('content')
<div class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center space-y-4">
    <div class="mx-auto h-12 w-12 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl">
        <i class="ri-time-line"></i>
    </div>
    <h1 class="text-xl font-bold">Page expired</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">This page expired. Reload and try again.</p>
    <a href="{{ url()->current() }}" class="btn inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-sm font-medium">
        <i class="ri-refresh-line"></i>
        <span>Reload page</span>
    </a>
</div>
@endsection
