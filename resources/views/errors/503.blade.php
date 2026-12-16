@extends('layouts.auth')
@section('title', 'Maintenance')
@section('content')
<div class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center space-y-4">
    <div class="mx-auto h-12 w-12 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl">
        <i class="ri-tools-line"></i>
    </div>
    <h1 class="text-xl font-bold">Under maintenance</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">We are updating the system. Please check back shortly.</p>
</div>
@endsection
