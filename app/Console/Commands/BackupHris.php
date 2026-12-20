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

        $database = (string) ($config['database'] ?? '');
        if ($database === '') {
            $this->error('MySQL database name is not configured.');

            return false;
        }

        $mysqldump = $this->findMysqldump();
        if (! $mysqldump) {
            $this->error('mysqldump binary was not found. Set HRIS_MYSQLDUMP_PATH or add it to PATH.');

            return false;
        }

        $defaultsFile = tempnam(sys_get_temp_dir(), 'hris-mysql-');
        $stderrFile = tempnam(sys_get_temp_dir(), 'hris-mysql-err-');

        if ($defaultsFile === false || $stderrFile === false) {
            if (is_string($defaultsFile)) {
                @unlink($defaultsFile);
            }
            if (is_string($stderrFile)) {
                @unlink($stderrFile);
            }

            $this->error('Could not create temporary files for the MySQL backup.');

            return false;
        }

        try {
            if (file_put_contents($defaultsFile, $this->buildMysqlDefaultsFile($config)) === false) {
                $this->error('Could not write temporary MySQL credentials file.');

                return false;
            }

            @chmod($defaultsFile, 0600);

            $command = [
                $mysqldump,
                '--defaults-extra-file='.str_replace('\\', '/', $defaultsFile),
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                $database,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['file', $destination, 'wb'],
                2 => ['file', $stderrFile, 'wb'],
            ];

            $process = @proc_open(
                $command,
                $descriptors,
                $pipes,
                base_path(),
                null,
                ['bypass_shell' => true],
            );

            if (! is_resource($process)) {
                $this->error('Could not start mysqldump.');

                return false;
            }

            if (isset($pipes[0]) && is_resource($pipes[0])) {
                fclose($pipes[0]);
            }

            $exitCode = proc_close($process);
            $stderr = trim((string) @file_get_contents($stderrFile));

            if ($exitCode !== 0 || ! is_file($destination) || filesize($destination) === 0) {
                $details = $stderr !== '' ? $stderr : "exit code {$exitCode}";
                $this->error("mysqldump failed: {$details}");

                return false;
            }

            if ($stderr !== '') {
                $this->warn("mysqldump reported warnings: {$stderr}");
            }

            return true;
        } finally {
            @unlink($defaultsFile);
            @unlink($stderrFile);
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function buildMysqlDefaultsFile(array $config): string
    {
        $lines = ['[client]'];

        $host = (string) ($config['host'] ?? '127.0.0.1');
        if ($host !== '') {
            $lines[] = 'host='.$this->escapeMysqlOptionValue($host);
        }

        $port = (int) ($config['port'] ?? 3306);
        if ($port > 0) {
            $lines[] = "port={$port}";
        }

        $socket = (string) ($config['unix_socket'] ?? '');
        if ($socket !== '') {
            $lines[] = 'socket='.$this->escapeMysqlOptionValue($socket);
        }

        $username = (string) ($config['username'] ?? '');
        if ($username !== '') {
            $lines[] = 'user='.$this->escapeMysqlOptionValue($username);
        }

        $lines[] = 'password='.$this->escapeMysqlOptionValue((string) ($config['password'] ?? ''));

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private function escapeMysqlOptionValue(string $value): string
    {
        $escaped = str_replace(
            ['\\', '"', "\n", "\r", "\t"],
            ['\\\\', '\\"', '\\n', '\\r', '\\t'],
            $value,
        );

        return '"'.$escaped.'"';
    }

    private function findMysqldump(): ?string
    {
        $configured = config('hris.mysqldump_path');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            foreach (glob('C:\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe') ?: [] as $path) {
                if (is_file($path)) {
                    return $path;
                }
            }
        }

        $command = PHP_OS_FAMILY === 'Windows'
            ? 'where mysqldump 2>NUL'
            : 'command -v mysqldump 2>/dev/null';

        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            return null;
        }

        foreach ($output as $line) {
            $path = trim($line);
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $prefix): void
    {
        if (! File::isDirectory($directory)) {
            return;
        }

        $basePath = realpath($directory);
        if ($basePath === false) {
            return;
        }

        $basePath = rtrim(str_replace('\\', '/', $basePath), '/').'/';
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

            $normalizedPath = str_replace('\\', '/', $realPath);
            if (! str_starts_with($normalizedPath, $basePath)) {
                continue;
            }

            $relative = substr($normalizedPath, strlen($basePath));
            $zip->addFile($realPath, $prefix.'/'.$relative);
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
