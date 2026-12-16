<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Backup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

final class BackupService
{
    public function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    public function resolveBackupPath(Backup $backup): string
    {
        $safeName = basename($backup->filename);

        return $this->backupDirectory().DIRECTORY_SEPARATOR.$safeName;
    }

    public function createBackup(string $type = 'manual', ?int $userId = null): Backup
    {
        if (! in_array($type, ['manual', 'uploaded', 'safety'], true)) {
            $type = 'manual';
        }

        $filename = sprintf(
            'hcg-backup-%s-%s-%s.zip',
            $type,
            now()->format('Ymd-His'),
            Str::lower(Str::random(4))
        );
        $zipPath = $this->backupDirectory().DIRECTORY_SEPARATOR.$filename;

        [$sqlContent, $tables] = $this->dumpDatabaseSql();
        $sqlSha256 = hash('sha256', $sqlContent);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create backup archive.');
        }

        try {
            $zip->addFromString('database.sql', $sqlContent);

            $filesCount = 0;
            $uploadsDir = public_path('uploads');
            if (File::isDirectory($uploadsDir)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($uploadsDir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                /** @var SplFileInfo $fileInfo */
                foreach ($iterator as $fileInfo) {
                    if ($fileInfo->isLink() || ! $fileInfo->isFile()) {
                        continue;
                    }
                    $realPath = $fileInfo->getRealPath();
                    if ($realPath === false) {
                        continue;
                    }
                    $relative = ltrim(str_replace('\\', '/', substr($realPath, strlen($uploadsDir))), '/');
                    if ($relative === '' || str_contains($relative, '..')) {
                        continue;
                    }
                    $zip->addFile($realPath, 'uploads/'.$relative);
                    $filesCount++;
                }
            }

            $manifest = [
                'app' => (string) config('app.name', 'Demo Booking'),
                'version' => '1.0',
                'type' => $type,
                'driver' => DB::connection()->getDriverName(),
                'created_at' => now()->toIso8601String(),
                'tables' => $tables,
                'files_count' => $filesCount,
                'sql_sha256' => $sqlSha256,
            ];

            $zip->addFromString(
                'manifest.json',
                (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        } finally {
            $zip->close();
        }

        $checksum = hash_file('sha256', $zipPath) ?: $sqlSha256;
        $sizeBytes = File::size($zipPath);

        return Backup::query()->create([
            'filename' => $filename,
            'type' => $type,
            'size_bytes' => $sizeBytes,
            'checksum' => $checksum,
            'created_by' => $userId,
        ]);
    }

    /**
     * @return array{manifest: array<string, mixed>, sql: string}
     */
    public function validateZipArchive(string $zipPath): array
    {
        if (! File::exists($zipPath)) {
            throw new RuntimeException('Backup file not found.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Invalid or corrupted ZIP archive.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (! is_string($entryName) || $entryName === '') {
                    throw new RuntimeException('Backup archive contains an invalid entry.');
                }

                $normalized = str_replace('\\', '/', $entryName);
                if (
                    str_contains($normalized, "\0")
                    || str_contains($normalized, '..')
                    || str_starts_with($normalized, '/')
                    || preg_match('/^[A-Za-z]:/', $normalized) === 1
                ) {
                    throw new RuntimeException('Backup archive contains unsafe path traversal entries.');
                }

                $stat = $zip->statIndex($i);
                if (is_array($stat) && isset($stat['external_attributes'])) {
                    $mode = (((int) $stat['external_attributes']) >> 16) & 0170000;
                    if ($mode === 0120000) {
                        throw new RuntimeException('Backup archive contains symbolic links, which are blocked.');
                    }
                }
            }

            $sqlContent = $zip->getFromName('database.sql');
            if (! is_string($sqlContent) || trim($sqlContent) === '') {
                throw new RuntimeException('Backup archive is missing database.sql.');
            }

            $manifestRaw = $zip->getFromName('manifest.json');
            if (! is_string($manifestRaw) || trim($manifestRaw) === '') {
                throw new RuntimeException('Backup archive is missing manifest.json.');
            }

            $manifest = json_decode($manifestRaw, true);
            if (! is_array($manifest) || empty($manifest['sql_sha256']) || ! is_string($manifest['sql_sha256'])) {
                throw new RuntimeException('Backup manifest.json is invalid or missing checksum.');
            }

            $actualSha = hash('sha256', $sqlContent);
            if (! hash_equals(strtolower($manifest['sql_sha256']), strtolower($actualSha))) {
                throw new RuntimeException('Backup checksum verification failed (database.sql may be tampered or corrupted).');
            }

            return [
                'manifest' => $manifest,
                'sql' => $sqlContent,
            ];
        } finally {
            $zip->close();
        }
    }

    public function storeUploadedBackup(UploadedFile $file, ?int $userId = null): Backup
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw new RuntimeException('Unable to read uploaded backup file.');
        }

        $this->validateZipArchive($realPath);

        $filename = sprintf(
            'hcg-backup-uploaded-%s-%s.zip',
            now()->format('Ymd-His'),
            Str::lower(Str::random(4))
        );
        $destPath = $this->backupDirectory().DIRECTORY_SEPARATOR.$filename;

        if (! File::copy($realPath, $destPath)) {
            throw new RuntimeException('Failed to store uploaded backup archive.');
        }

        $checksum = hash_file('sha256', $destPath) ?: '';
        $sizeBytes = File::size($destPath);

        return Backup::query()->create([
            'filename' => $filename,
            'type' => 'uploaded',
            'size_bytes' => $sizeBytes,
            'checksum' => $checksum,
            'created_by' => $userId,
        ]);
    }

    public function restoreBackup(Backup $backup, ?int $userId = null): Backup
    {
        $zipPath = $this->resolveBackupPath($backup);
        $validated = $this->validateZipArchive($zipPath);

        $safetyBackup = $this->createBackup('safety', $userId);

        $preservedBackups = Backup::query()
            ->get(['filename', 'type', 'size_bytes', 'checksum', 'created_by', 'created_at', 'updated_at'])
            ->map(static fn (Backup $b): array => [
                'filename' => $b->filename,
                'type' => $b->type,
                'size_bytes' => $b->size_bytes,
                'checksum' => $b->checksum,
                'created_by' => $b->created_by,
                'created_at' => $b->created_at?->toDateTimeString(),
                'updated_at' => $b->updated_at?->toDateTimeString(),
            ])
            ->all();

        $this->executeSqlDump($validated['sql']);
        $this->restoreUploadsFromZip($zipPath);

        foreach ($preservedBackups as $row) {
            if (! Backup::query()->where('filename', $row['filename'])->exists()) {
                Backup::query()->insert($row);
            }
        }

        app(BrandService::class)->forget();

        return $safetyBackup;
    }

    public function uploadAndRestore(UploadedFile $file, ?int $userId = null): Backup
    {
        $uploaded = $this->storeUploadedBackup($file, $userId);
        $this->restoreBackup($uploaded, $userId);

        return $uploaded;
    }

    public function deleteBackup(Backup $backup): void
    {
        $path = $this->resolveBackupPath($backup);
        if (File::exists($path)) {
            File::delete($path);
        }

        $backup->delete();
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function dumpDatabaseSql(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        $lines = [
            '-- Demo Booking SQL Backup',
            '-- Generated at: '.now()->toIso8601String(),
            '-- Driver: '.$driver,
            '',
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        $tables = $this->listTables($driver);

        foreach ($tables as $table) {
            $quotedTable = $this->quoteIdentifier($table, $driver);
            $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";

            $createSql = $this->getCreateTableSql($table, $driver);
            if ($createSql !== '') {
                $lines[] = rtrim($createSql, ';').';';
            }

            $total = DB::table($table)->count();
            if ($total > 0) {
                $chunkSize = 150;
                for ($offset = 0; $offset < $total; $offset += $chunkSize) {
                    $rows = DB::table($table)->offset($offset)->limit($chunkSize)->get();
                    if ($rows->isEmpty()) {
                        break;
                    }

                    $firstRow = (array) $rows->first();
                    $columns = array_keys($firstRow);
                    $columnList = implode(', ', array_map(
                        fn (string $col): string => $this->quoteIdentifier($col, $driver),
                        $columns
                    ));

                    $valueRows = [];
                    foreach ($rows as $row) {
                        $rowArr = (array) $row;
                        $escapedVals = [];
                        foreach ($columns as $col) {
                            $val = $rowArr[$col] ?? null;
                            if ($val === null) {
                                $escapedVals[] = 'NULL';
                            } elseif (is_bool($val)) {
                                $escapedVals[] = $val ? '1' : '0';
                            } elseif (is_int($val) || is_float($val)) {
                                $escapedVals[] = (string) $val;
                            } else {
                                $escapedVals[] = $pdo->quote((string) $val);
                            }
                        }
                        $valueRows[] = '('.implode(', ', $escapedVals).')';
                    }

                    $lines[] = "INSERT INTO {$quotedTable} ({$columnList}) VALUES\n".implode(",\n", $valueRows).';';
                }
            }

            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $lines[] = '';

        return [implode("\n", $lines), $tables];
    }

    /**
     * @return array<int, string>
     */
    private function listTables(string $driver): array
    {
        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            return array_values(array_map(static fn (object $r): string => (string) $r->name, $rows));
        }

        $rows = DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        $tables = [];
        foreach ($rows as $row) {
            $arr = array_values((array) $row);
            if (isset($arr[0]) && is_string($arr[0])) {
                $tables[] = $arr[0];
            }
        }

        return $tables;
    }

    private function getCreateTableSql(string $table, string $driver): string
    {
        if ($driver === 'sqlite') {
            $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);

            return $row && isset($row->sql) ? (string) $row->sql : '';
        }

        $quoted = $this->quoteIdentifier($table, $driver);
        $row = DB::selectOne("SHOW CREATE TABLE {$quoted}");
        if (! $row) {
            return '';
        }
        $arr = (array) $row;

        return (string) ($arr['Create Table'] ?? $arr['Create View'] ?? '');
    }

    private function quoteIdentifier(string $identifier, string $driver): string
    {
        $clean = str_replace(['`', '"'], '', $identifier);

        return $driver === 'sqlite' ? '"'.$clean.'"' : '`'.$clean.'`';
    }

    private function executeSqlDump(string $sql): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        if ($driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = OFF;');
        } else {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
        }

        try {
            $statements = $this->splitSqlStatements($sql);
            foreach ($statements as $statement) {
                $trimmed = trim($statement);
                if ($trimmed === '') {
                    continue;
                }
                if ($driver === 'sqlite' && preg_match('/^SET\s+FOREIGN_KEY_CHECKS\s*=/i', $trimmed) === 1) {
                    continue;
                }
                $pdo->exec($trimmed);
            }
        } finally {
            if ($driver === 'sqlite') {
                $pdo->exec('PRAGMA foreign_keys = ON;');
            } else {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $inBacktick = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if (! $inSingleQuote && ! $inDoubleQuote && ! $inBacktick) {
                if ($char === '-' && $next === '-') {
                    $endLine = strpos($sql, "\n", $i);
                    $i = $endLine === false ? $length : $endLine;

                    continue;
                }
                if ($char === '/' && $next === '*') {
                    $endComment = strpos($sql, '*/', $i + 2);
                    $i = $endComment === false ? $length : $endComment + 1;

                    continue;
                }
            }

            if ($char === '\\' && ($inSingleQuote || $inDoubleQuote)) {
                $buffer .= $char.$next;
                $i++;

                continue;
            }

            if ($char === "'" && ! $inDoubleQuote && ! $inBacktick) {
                if ($inSingleQuote && $next === "'") {
                    $buffer .= "''";
                    $i++;

                    continue;
                }
                $inSingleQuote = ! $inSingleQuote;
            } elseif ($char === '"' && ! $inSingleQuote && ! $inBacktick) {
                $inDoubleQuote = ! $inDoubleQuote;
            } elseif ($char === '`' && ! $inSingleQuote && ! $inDoubleQuote) {
                $inBacktick = ! $inBacktick;
            } elseif ($char === ';' && ! $inSingleQuote && ! $inDoubleQuote && ! $inBacktick) {
                if (trim($buffer) !== '') {
                    $statements[] = $buffer;
                }
                $buffer = '';

                continue;
            }

            $buffer .= $char;
        }

        if (trim($buffer) !== '') {
            $statements[] = $buffer;
        }

        return $statements;
    }

    private function restoreUploadsFromZip(string $zipPath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Unable to open backup archive for file restore.');
        }

        $uploadsRoot = public_path('uploads');
        if (! File::isDirectory($uploadsRoot)) {
            File::makeDirectory($uploadsRoot, 0755, true);
        }
        $realUploadsRoot = realpath($uploadsRoot);
        if ($realUploadsRoot === false) {
            $zip->close();
            throw new RuntimeException('Unable to resolve uploads directory.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (! is_string($entryName)) {
                    continue;
                }
                $normalized = str_replace('\\', '/', $entryName);
                if (! str_starts_with($normalized, 'uploads/') || str_ends_with($normalized, '/')) {
                    continue;
                }

                $relative = substr($normalized, strlen('uploads/'));
                if ($relative === '' || str_contains($relative, '..')) {
                    continue;
                }

                $targetPath = $realUploadsRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $targetDir = dirname($targetPath);
                if (! File::isDirectory($targetDir)) {
                    File::makeDirectory($targetDir, 0755, true);
                }

                $realTargetDir = realpath($targetDir);
                if ($realTargetDir === false || ! str_starts_with($realTargetDir, $realUploadsRoot)) {
                    continue;
                }

                $content = $zip->getFromIndex($i);
                if (is_string($content)) {
                    File::put($targetPath, $content);
                }
            }
        } finally {
            $zip->close();
        }
    }
}
