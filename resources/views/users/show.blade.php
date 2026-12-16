@extends('layouts.dashboard')

@section('title', 'User Details')

@section('content')
    <div class="space-y-5 max-w-5xl">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                @if($user->avatar)
                    <img src="{{ \App\Support\Upload::url($user->avatar) }}" alt="{{ $user->name }}" class="h-12 w-12 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0" />
                @else
                    <span class="h-12 w-12 rounded-full bg-accent-500 text-white text-base font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                @endif
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $user->name }}</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ '@'.$user->username }} &middot; {{ $user->branch?->name ?? 'All Branches' }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('users.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-arrow-left-line text-sm"></i>
                    <span>Back</span>
                </a>
                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('users.show', ['user' => $user, 'print' => 1]) }}', 'User Profile')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
                <a
                    href="{{ route('users.edit', $user) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium"
                >
                    <i class="ri-edit-line text-sm"></i>
                    <span>Edit User</span>
                </a>
                @if(! $user->is_system && auth()->id() !== $user->id)
                    <form
                        method="POST"
                        action="{{ route('users.destroy', $user) }}"
                        onsubmit="return confirm('Delete user {{ addslashes($user->name) }}?');"
                        class="inline"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-rose-200 dark:border-rose-800 text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40"
                        >
                            <i class="ri-delete-bin-line text-sm"></i>
                            <span>Delete</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Profile Summary --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100 border-b border-slate-200 dark:border-slate-800 pb-3 mb-4">Account Information</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Email Address</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Phone Number</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5">{{ $user->phone ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Branch Scope</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5">{{ $user->branch?->name ?? 'All Branches' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Role</dt>
                    <dd class="mt-1 flex items-center gap-1.5">
                        @if($user->is_super)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">Super Admin</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">Standard User</span>
                        @endif
                        @if($user->is_system)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-500/15 text-amber-600 dark:text-amber-400">System</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Account Status</dt>
                    <dd class="mt-1">
                        @if($user->is_active)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Active</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-rose-500/15 text-rose-600 dark:text-rose-400">Inactive</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Password Policy</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ $user->must_change_password ? 'Must change on next login' : 'Normal' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Created At</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5 tabular-nums">{{ $user->created_at?->format('d M Y, h:i A') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Last Updated</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5 tabular-nums">{{ $user->updated_at?->format('d M Y, h:i A') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Notes</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100 mt-0.5">{{ $user->details ?: '-' }}</dd>
                </div>
            </dl>
        </div>

        {{-- Permissions Matrix --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Module Access Permissions</h2>
                @if($user->is_super)
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">Full Access (Super Admin)</span>
                @else
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ count($user->allowed_routes ?? []) }} modules granted</span>
                @endif
            </div>

            @if($user->is_super)
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    This user has Super Administrator privileges and can access every module and administrative tool in the system.
                </p>
            @else
                @php $allowed = $user->allowed_routes ?? []; @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($permissionGroups as $group)
                        <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 space-y-2">
                            <div class="text-xs font-semibold text-slate-800 dark:text-slate-200 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                {{ $group['group'] }}
                            </div>
                            <ul class="space-y-1.5">
                                @foreach($group['items'] as $item)
                                    @php $granted = in_array($item['slug'], $allowed, true); @endphp
                                    <li class="flex items-center gap-2 text-xs {{ $granted ? 'text-slate-800 dark:text-slate-200' : 'text-slate-400 dark:text-slate-600' }}">
                                        <i class="{{ $granted ? 'ri-checkbox-circle-fill text-emerald-500' : 'ri-close-circle-line text-slate-400 dark:text-slate-600' }} text-sm"></i>
                                        <span>{{ $item['name'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
