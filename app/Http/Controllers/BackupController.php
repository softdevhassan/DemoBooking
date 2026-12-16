<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function index(): View
    {
        $backups = Backup::query()
            ->with('creator:id,name,username')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(100)
            ->withQueryString();

        return view('backups.index', [
            'backups' => $backups,
        ]);
    }

    public function store(Request $request, BackupService $backupService): RedirectResponse
    {
        try {
            $backup = $backupService->createBackup('manual', $request->user()?->id);

            return redirect()
                ->route('backups.index')
                ->with('success', "Backup {$backup->filename} created successfully.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('backups.index')
                ->with('error', $e->getMessage());
        }
    }

    public function upload(Request $request, BackupService $backupService): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);

        try {
            $backup = $backupService->storeUploadedBackup(
                $request->file('backup_file'),
                $request->user()?->id
            );

            return redirect()
                ->route('backups.index')
                ->with('success', "Backup {$backup->filename} uploaded and verified.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('backups.index')
                ->with('error', $e->getMessage());
        }
    }

    public function download(Backup $backup, BackupService $backupService): BinaryFileResponse|RedirectResponse
    {
        $path = $backupService->resolveBackupPath($backup);
        if (! File::exists($path)) {
            return redirect()
                ->route('backups.index')
                ->with('error', 'Backup archive file was not found on disk.');
        }

        return response()->download($path, basename($backup->filename));
    }

    public function restore(Request $request, Backup $backup, BackupService $backupService): RedirectResponse
    {
        try {
            $safety = $backupService->restoreBackup($backup, $request->user()?->id);

            return redirect()
                ->route('backups.index')
                ->with('success', "Database & uploads restored from {$backup->filename}. Safety backup {$safety->filename} was created.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('backups.index')
                ->with('error', $e->getMessage());
        }
    }

    public function uploadAndRestore(Request $request, BackupService $backupService): RedirectResponse
    {
        $request->validate([
            'restore_file' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);

        try {
            $uploaded = $backupService->uploadAndRestore(
                $request->file('restore_file'),
                $request->user()?->id
            );

            return redirect()
                ->route('backups.index')
                ->with('success', "Uploaded archive {$uploaded->filename} restored successfully with a pre-restore safety backup.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('backups.index')
                ->with('error', $e->getMessage());
        }
    }

    public function destroy(Backup $backup, BackupService $backupService): RedirectResponse
    {
        $filename = $backup->filename;
        $backupService->deleteBackup($backup);

        return redirect()
            ->route('backups.index')
            ->with('success', "Backup {$filename} deleted.");
    }
}
