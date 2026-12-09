<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class BackupHris extends Command
{
    protected $signature = 'hris:backup
                            {--keep=14 : Number of days to keep backup archives}';

    protected $description = 'Back up the HRIS database and uploaded storage files to storage/app/backups';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now('Asia/Manila')->format('Y-m-d_His');
        $workDir = $backupDir.DIRECTORY_SEPARATOR.'tmp-'.$timestamp;
        File::ensureDirectoryExists($workDir);

        $dbFile = $workDir.DIRECTORY_SEPARATOR.'database.sql';
        if (! $this->exportDatabase($dbFile)) {
            File::deleteDirectory($workDir);

            return self::FAILURE;
        }

        $zipPath = $backupDir.DIRECTORY_SEPARATOR."hris-backup-{$timestamp}.zip";

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $this->error("Could not create backup archive: {$zipPath}");
                File::deleteDirectory($workDir);

                return self::FAILURE;
            }

            $zip->addFile($dbFile, 'database.sql');
            $this->addDirectoryToZip($zip, storage_path('app/public'), 'storage-public');
            $zip->close();
            File::deleteDirectory($workDir);
        } else {
            $fallbackDir = $backupDir.DIRECTORY_SEPARATOR."hris-backup-{$timestamp}";
            File::moveDirectory($workDir, $fallbackDir);
            if (File::isDirectory(storage_path('app/public'))) {
                File::copyDirectory(storage_path('app/public'), $fallbackDir.DIRECTORY_SEPARATOR.'storage-public');
            }
            $zipPath = $fallbackDir;
        }

        $pruned = $this->pruneOldBackups($backupDir, max(1, (int) $this->option('keep')));

        $this->info("Backup created: {$zipPath}");
        if ($pruned > 0) {
            $this->info("Pruned {$pruned} old backup(s).");
        }

        return self::SUCCESS;
    }

    private function exportDatabase(string $destination): bool
    {
        $connection = (string) config('database.default');
        $config = config("database.connections.{$connection}", []);

        if ($connection === 'sqlite') {
            $dbPath = (string) ($config['database'] ?? '');
            if ($dbPath === ':memory:') {
                File::put($destination, "-- In-memory SQLite test backup\n");

                return true;
            }

            if (is_file($dbPath)) {
                File::copy($dbPath, $destination);

                return true;
            }

            $this->error("SQLite database file not found: {$dbPath}");

            return false;
        }

        if ($connection !== 'mysql') {
            $this->error("Unsupported database connection for backup: {$connection}");

            return false;
        }

        $mysqldump = $this->findMysqldump();
        if (! $mysqldump) {
            $this->error('mysqldump binary was not found in PATH or C:\\laragon\\bin\\mysql.');

            return false;
        }

        $host = escapeshellarg((string) ($config['host'] ?? '127.0.0.1'));
        $port = (int) ($config['port'] ?? 3306);
        $user = escapeshellarg((string) ($config['username'] ?? 'root'));
        $database = escapeshellarg((string) ($config['database'] ?? 'hris'));
        $password = (string) ($config['password'] ?? '');

        $passArg = $password !== '' ? ' --password='.escapeshellarg($password) : '';
        $destArg = escapeshellarg($destination);

        $cmd = escapeshellarg($mysqldump)
            ." --single-transaction --routines --triggers --host={$host} --port={$port} --user={$user}{$passArg} {$database} > {$destArg} 2>&1";

        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0 || ! is_file($destination) || filesize($destination) === 0) {
            $this->error('mysqldump failed: '.implode(PHP_EOL, $output));

            return false;
        }

        return true;
    }

    private function findMysqldump(): ?string
    {
        $candidates = glob('C:\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe') ?: [];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $where = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'where mysqldump 2>NUL' : 'which mysqldump 2>/dev/null';
        $found = trim((string) shell_exec($where));

        return $found !== '' ? strtok($found, "\r\n") : null;
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $prefix): void
    {
        if (! File::isDirectory($directory)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->isDir()) {
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false) {
                continue;
            }

            $relative = ltrim(str_replace($directory, '', $realPath), DIRECTORY_SEPARATOR);
            $zip->addFile($realPath, $prefix.'/'.str_replace('\\', '/', $relative));
        }
    }

    private function pruneOldBackups(string $backupDir, int $keepDays): int
    {
        $cutoff = now()->subDays($keepDays)->timestamp;
        $pruned = 0;

        foreach (glob($backupDir.DIRECTORY_SEPARATOR.'hris-backup-*') ?: [] as $entry) {
            if (filemtime($entry) < $cutoff) {
                if (is_dir($entry)) {
                    File::deleteDirectory($entry);
                } else {
                    @unlink($entry);
                }
                $pruned++;
            }
        }

        return $pruned;
    }
}
