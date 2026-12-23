<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use ZipArchive;

class BackupSchool extends Command
{
    protected $signature = 'school:backup {--keep-days= : Delete automatic backups older than this many days}';

    protected $description = 'Back up the database and uploaded files into storage/app/backups';

    public function handle(): int
    {
        $directory = (string) config('backup.directory');
        File::ensureDirectoryExists($directory);
        $stamp = now()->format('Ymd-His');
        $workFile = $directory.DIRECTORY_SEPARATOR."database-$stamp.tmp";
        $zipPath = $directory.DIRECTORY_SEPARATOR."auto-backup-$stamp.zip";

        try {
            $databaseEntry = $this->dumpDatabase($workFile);
            $this->createArchive($zipPath, $workFile, $databaseEntry);
        } catch (RuntimeException $exception) {
            File::delete([$workFile, $zipPath]);
            $this->error('Backup failed: '.$exception->getMessage());

            return self::FAILURE;
        }
        File::delete($workFile);

        $removed = $this->pruneOldBackups($directory, (int) ($this->option('keep-days') ?? config('backup.keep_days')), $zipPath);
        $this->info(sprintf('Backup written to %s (%s KB)%s.', $zipPath, number_format(filesize($zipPath) / 1024, 0), $removed ? ", removed $removed old" : ''));

        return self::SUCCESS;
    }

    /**
     * Writes the database to $target and returns the file name to store it under in the archive.
     */
    private function dumpDatabase(string $target): string
    {
        $connection = config('database.default');
        $config = config("database.connections.$connection");

        if (($config['driver'] ?? null) === 'sqlite') {
            $database = (string) $config['database'];
            if ($database === ':memory:' || ! is_file($database)) {
                throw new RuntimeException('The SQLite database is not a file that can be copied.');
            }
            DB::disconnect();
            File::copy($database, $target);

            return 'database.sqlite';
        }

        if (($config['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Only MySQL and SQLite databases are supported.');
        }

        $command = [
            (string) config('backup.mysqldump_path'),
            '--single-transaction', '--routines', '--no-tablespaces', '--default-character-set=utf8mb4',
            '--user='.$config['username'],
            ...(! empty($config['unix_socket']) ? ['--socket='.$config['unix_socket']] : ['--host='.$config['host'], '--port='.$config['port']]),
            '--result-file='.$target,
            $config['database'],
        ];
        $result = Process::timeout(600)->env(['MYSQL_PWD' => (string) ($config['password'] ?? '')])->run($command);
        if ($result->failed() || ! is_file($target) || filesize($target) === 0) {
            throw new RuntimeException('mysqldump failed: '.trim($result->errorOutput() ?: 'no output (is mysqldump installed? set BACKUP_MYSQLDUMP_PATH)'));
        }

        return 'database.sql';
    }

    private function createArchive(string $zipPath, string $databaseFile, string $databaseEntry): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The archive could not be created.');
        }
        $zip->addFile($databaseFile, $databaseEntry);

        $uploads = storage_path('app/public');
        if (is_dir($uploads)) {
            foreach (File::allFiles($uploads) as $file) {
                $zip->addFile($file->getPathname(), 'uploads/'.str_replace('\\', '/', $file->getRelativePathname()));
            }
        }
        if (! $zip->close()) {
            throw new RuntimeException('The archive could not be written.');
        }
    }

    private function pruneOldBackups(string $directory, int $keepDays, string $current): int
    {
        if ($keepDays < 1) {
            return 0;
        }
        $cutoff = now()->subDays($keepDays)->getTimestamp();
        $removed = 0;
        foreach (File::glob($directory.DIRECTORY_SEPARATOR.'auto-backup-*.zip') as $path) {
            if ($path !== $current && filemtime($path) < $cutoff) {
                File::delete($path);
                $removed++;
            }
        }

        return $removed;
    }
}
