@extends('layouts.dashboard')

@section('title', 'Users')

@section('content')
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Users</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Manage staff accounts, branch assignments, and module route permissions.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Users Directory')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
                <a
                    href="{{ route('users.export', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-download-2-line text-sm"></i>
                    <span>Export Excel</span>
                </a>
                <a
                    href="{{ route('users.create') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New User</span>
                </a>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form
            method="GET"
            action="{{ route('users.index') }}"
            class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4"
        >
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label for="q" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            id="q"
                            name="q"
                            type="text"
                            value="{{ $filters['q'] }}"
                            placeholder="Name, username, email, phone..."
                            class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status</label>
                    <select
                        id="status"
                        name="status"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                        <option value="">All Statuses</option>
                        <option value="active" @selected($filters['status'] === 'active')>Active</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div>
                    <label for="role" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Role</label>
                    <select
                        id="role"
                        name="role"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                        <option value="">All Roles</option>
                        <option value="super" @selected($filters['role'] === 'super')>Super Admin</option>
                        <option value="standard" @selected($filters['role'] === 'standard')>Standard User</option>
                    </select>
                </div>

                <div>
                    <label for="branch_id" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Branch</label>
                    <select
                        id="branch_id"
                        name="branch_id"
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                <a
                    href="{{ route('users.index') }}"
                    class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-slate-300"
                >
                    Clear
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium"
                >
                    <i class="ri-filter-3-line text-sm"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3 font-semibold">User</th>
                            <th class="px-4 py-3 font-semibold">Contact</th>
                            <th class="px-4 py-3 font-semibold">Branch</th>
                            <th class="px-4 py-3 font-semibold">Role</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($users as $user)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        @if($user->avatar)
                                            <img src="{{ \App\Support\Upload::url($user->avatar) }}" alt="{{ $user->name }}" class="h-8 w-8 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0" />
                                        @else
                                            <span class="h-8 w-8 rounded-full bg-accent-500 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('users.show', $user) }}" class="font-semibold text-slate-900 dark:text-slate-100 hover:text-accent-500 truncate block">
                                                {{ $user->name }}
                                            </a>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ '@'.$user->username }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-800 dark:text-slate-200">{{ $user->email }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $user->phone ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $user->branch?->name ?? 'All Branches' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if($user->is_super)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">Super Admin</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">Standard</span>
                                        @endif
                                        @if($user->is_system)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-500/15 text-amber-600 dark:text-amber-400">System</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($user->is_active)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-rose-500/15 text-rose-600 dark:text-rose-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('users.show', $user) }}"
                                            title="View"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-eye-line text-sm"></i>
                                        </a>
                                        <button
                                            type="button"
                                            title="Print"
                                            onclick="window.openPrintModal('{{ route('users.show', ['user' => $user, 'print' => 1]) }}', 'User Profile')"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-printer-line text-sm"></i>
                                        </button>
                                        <a
                                            href="{{ route('users.edit', $user) }}"
                                            title="Edit"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-edit-line text-sm"></i>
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
                                                    title="Delete"
                                                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-rose-400 hover:text-rose-600"
                                                >
                                                    <i class="ri-delete-bin-line text-sm"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No users matched your filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
