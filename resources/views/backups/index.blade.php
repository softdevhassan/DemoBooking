@extends('layouts.dashboard')

@section('title', 'Database & Upload Backups')

@section('content')
    @php
        $zipDropConfig = [
            'initialUrl' => '',
            'maxSizeMb' => 100,
            'acceptTypes' => ['application/zip', 'application/x-zip-compressed', '.zip'],
        ];
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Backups &amp; Restore</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Create full database &amp; uploads ZIP archives, upload existing backups, or restore safely.</p>
            </div>
            <form method="POST" action="{{ route('backups.store') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-database-2-line text-sm"></i>
                    <span>Create Backup Now</span>
                </button>
            </form>
        </div>

        {{-- Upload & Restore Cards --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- Upload Only --}}
            <form
                method="POST"
                action="{{ route('backups.upload') }}"
                enctype="multipart/form-data"
                class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4"
            >
                @csrf
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Upload Backup Archive</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Store a verified ZIP backup on the server without restoring yet.</p>
                </div>

                <div x-data="fileDropzone(@js($zipDropConfig))" class="space-y-2">
                    <div
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop="handleDrop($event)"
                        :class="dragging ? 'border-accent-500 bg-accent-soft' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50'"
                        class="rounded-xl border-2 border-dashed p-4 flex items-center justify-between gap-3 transition-colors"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-lg bg-accent-soft text-accent-600 dark:text-accent-400 flex items-center justify-center shrink-0">
                                <i class="ri-file-zip-line text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                    Drop ZIP file or <button type="button" @click="$refs.input.click()" class="text-accent-500 hover:underline font-semibold">browse</button>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Max 100 MB (.zip)</p>
                                <p x-show="fileName" x-text="fileName" class="text-[11px] font-medium text-accent-600 dark:text-accent-400 truncate mt-0.5"></p>
                            </div>
                        </div>
                        <input
                            x-ref="input"
                            type="file"
                            name="backup_file"
                            accept=".zip,application/zip"
                            required
                            @change="handleSelect($event)"
                            class="hidden"
                        />
                        <button
                            type="submit"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                        >
                            <i class="ri-upload-2-line text-sm"></i>
                            <span>Upload</span>
                        </button>
                    </div>
                    @error('backup_file')
                        <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </form>

            {{-- Upload & Restore --}}
            <form
                method="POST"
                action="{{ route('backups.upload-restore') }}"
                enctype="multipart/form-data"
                onsubmit="return confirm('Restore database & uploads from this ZIP? A pre-restore safety backup will be created automatically.');"
                class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4"
            >
                @csrf
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Upload &amp; Restore Immediately</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Creates a safety backup first, then restores database &amp; uploads from the ZIP.</p>
                </div>

                <div x-data="fileDropzone(@js($zipDropConfig))" class="space-y-2">
                    <div
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop="handleDrop($event)"
                        :class="dragging ? 'border-accent-500 bg-accent-soft' : 'border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50'"
                        class="rounded-xl border-2 border-dashed p-4 flex items-center justify-between gap-3 transition-colors"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <i class="ri-restart-line text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-700 dark:text-slate-200">
                                    Drop ZIP file or <button type="button" @click="$refs.input.click()" class="text-accent-500 hover:underline font-semibold">browse</button>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Max 100 MB (.zip)</p>
                                <p x-show="fileName" x-text="fileName" class="text-[11px] font-medium text-accent-600 dark:text-accent-400 truncate mt-0.5"></p>
                            </div>
                        </div>
                        <input
                            x-ref="input"
                            type="file"
                            name="restore_file"
                            accept=".zip,application/zip"
                            required
                            @change="handleSelect($event)"
                            class="hidden"
                        />
                        <button
                            type="submit"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium"
                        >
                            <i class="ri-history-line text-sm"></i>
                            <span>Upload &amp; Restore</span>
                        </button>
                    </div>
                    @error('restore_file')
                        <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </form>
        </div>

        {{-- Backups Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Archive Filename</th>
                            <th class="px-4 py-3 font-semibold">Type</th>
                            <th class="px-4 py-3 font-semibold text-right">Size</th>
                            <th class="px-4 py-3 font-semibold">SHA-256 Checksum</th>
                            <th class="px-4 py-3 font-semibold">Created By</th>
                            <th class="px-4 py-3 font-semibold">Created At</th>
                            <th class="px-4 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($backups as $backup)
                            @php
                                $bytes = (int) $backup->size_bytes;
                                $sizeFormatted = $bytes >= 1048576
                                    ? number_format($bytes / 1048576, 2).' MB'
                                    : number_format($bytes / 1024, 1).' KB';
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900 dark:text-slate-100">
                                    {{ $backup->filename }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($backup->type === 'safety')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-500/15 text-amber-600 dark:text-amber-400">Safety</span>
                                    @elseif($backup->type === 'uploaded')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Uploaded</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-accent-soft text-accent-600 dark:text-accent-400">{{ ucfirst($backup->type) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-700 dark:text-slate-300">
                                    {{ $sizeFormatted }}
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400" title="{{ $backup->checksum }}">
                                    {{ \Illuminate\Support\Str::limit($backup->checksum, 18) }}
                                </td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                    {{ $backup->creator?->name ?? 'System' }}
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-600 dark:text-slate-400">
                                    {{ $backup->created_at?->format('d M Y, h:i A') ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('backups.download', $backup) }}"
                                            title="Download ZIP"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-download-2-line text-sm"></i>
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('backups.restore', $backup) }}"
                                            onsubmit="return confirm('Restore system from {{ addslashes($backup->filename) }}? A safety backup of the current state will be created first.');"
                                            class="inline"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                title="Restore"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-amber-500 hover:text-amber-600"
                                            >
                                                <i class="ri-history-line text-sm"></i>
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('backups.destroy', $backup) }}"
                                            onsubmit="return confirm('Delete backup {{ addslashes($backup->filename) }} permanently?');"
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
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No backups created yet. Click "Create Backup Now" to generate your first archive.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($backups->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $backups->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
