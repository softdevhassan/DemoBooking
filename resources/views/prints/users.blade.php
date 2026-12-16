@extends('layouts.print')

@section('title', $single ? 'User Profile' : 'Users Directory')

@section('content')
    @if($single && $users->first())
        @php $user = $users->first(); @endphp
        <x-brand.print-header title="User Profile" :number="'@'.$user->username" />

        <div class="border border-slate-300 rounded-lg p-4 space-y-4">
            <div class="grid grid-cols-2 gap-4 text-xs">
                <div>
                    <div class="text-slate-500">Full Name</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $user->name }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Username</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ '@'.$user->username }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Email Address</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $user->email }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Phone Number</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $user->phone ?: '-' }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Branch</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $user->branch?->name ?? 'All Branches' }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Role &amp; Status</div>
                    <div class="font-semibold text-slate-900 mt-0.5">
                        {{ $user->is_super ? 'Super Admin' : 'Standard User' }}
                        &middot;
                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                    </div>
                </div>
                <div class="col-span-2">
                    <div class="text-slate-500">Notes / Details</div>
                    <div class="text-slate-800 mt-0.5">{{ $user->details ?: '-' }}</div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 text-xs">
                <div class="font-semibold text-slate-800 mb-1.5">Module Permissions</div>
                @if($user->is_super)
                    <p class="text-slate-600">Full Super Administrator access to all modules.</p>
                @else
                    @php $routes = $user->allowed_routes ?? []; @endphp
                    @if(count($routes) > 0)
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($routes as $slug)
                                <span class="px-2 py-0.5 rounded border border-slate-300 text-[11px] font-mono">{{ $slug }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-500">No module routes assigned.</p>
                    @endif
                @endif
            </div>
        </div>
    @else
        <x-brand.print-header title="Users Directory" :number="$users->count() . ' Users'" />

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-left">
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">#</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Name</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Username</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Email</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Phone</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Branch</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Role</th>
                    <th class="border border-slate-300 px-2 py-1.5 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $idx => $user)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1.5 tabular-nums">{{ $idx + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 font-semibold">{{ $user->name }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ '@'.$user->username }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $user->email }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $user->phone ?: '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $user->branch?->name ?? 'All Branches' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $user->is_super ? 'Super Admin' : 'Standard' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
@endsection
