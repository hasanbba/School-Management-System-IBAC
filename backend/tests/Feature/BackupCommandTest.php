<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;
use ZipArchive;

class BackupCommandTest extends TestCase
{
    private string $directory;

    private string $uploads;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/backups-'.uniqid());
        $this->uploads = storage_path('app/public/backup-test-'.uniqid());
        config(['backup.directory' => $this->directory]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        File::deleteDirectory($this->uploads);

        parent::tearDown();
    }

    private function useMysqlConfig(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => 'db.example',
            'database.connections.mysql.port' => '3307',
            'database.connections.mysql.database' => 'schoolerp',
            'database.connections.mysql.username' => 'backup_user',
            'database.connections.mysql.password' => 'top-secret-db-password',
            'database.connections.mysql.unix_socket' => '',
        ]);
    }

    public function test_backup_archives_the_mysql_dump_and_uploaded_files_without_leaking_the_password(): void
    {
        $this->useMysqlConfig();
        File::ensureDirectoryExists($this->uploads);
        File::put($this->uploads.'/photo.jpg', 'fake-image');
        $recorded = null;
        Process::fake(function ($process) use (&$recorded) {
            $recorded = $process;
            foreach ($process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    File::put(substr($argument, 14), '-- dump --');
                }
            }

            return Process::result('');
        });

        $this->artisan('school:backup')->assertSuccessful();

        $archives = File::glob($this->directory.'/auto-backup-*.zip');
        $this->assertCount(1, $archives);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archives[0]));
        $this->assertSame('-- dump --', $zip->getFromName('database.sql'));
        $this->assertSame('fake-image', $zip->getFromName('uploads/'.basename($this->uploads).'/photo.jpg'));
        $zip->close();
        $this->assertSame([], File::glob($this->directory.'/*.tmp'));

        $command = implode(' ', $recorded->command);
        $this->assertStringContainsString('--user=backup_user', $command);
        $this->assertStringContainsString('--host=db.example', $command);
        $this->assertStringContainsString('--port=3307', $command);
        $this->assertStringNotContainsString('top-secret-db-password', $command);
        $this->assertSame('top-secret-db-password', $recorded->environment['MYSQL_PWD']);
    }

    public function test_failed_dump_reports_an_error_and_leaves_no_files_behind(): void
    {
        $this->useMysqlConfig();
        Process::fake(fn () => Process::result(output: '', errorOutput: 'mysqldump: command not found', exitCode: 127));

        $this->artisan('school:backup')->assertFailed();

        $this->assertSame([], File::glob($this->directory.'/*'));
    }

    public function test_in_memory_sqlite_cannot_be_backed_up(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $this->artisan('school:backup')->assertFailed();

        $this->assertSame([], File::glob($this->directory.'/*'));
    }

    public function test_only_old_automatic_backups_are_pruned(): void
    {
        $this->useMysqlConfig();
        File::ensureDirectoryExists($this->directory);
        $old = $this->directory.'/auto-backup-20200101-000000.zip';
        $recent = $this->directory.'/auto-backup-20261201-000000.zip';
        $manual = $this->directory.'/manual-before-upgrade.sql';
        foreach ([$old, $recent, $manual] as $path) {
            File::put($path, 'x');
        }
        touch($old, now()->subDays(30)->getTimestamp());
        touch($manual, now()->subDays(300)->getTimestamp());
        Process::fake(function ($process) {
            foreach ($process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    File::put(substr($argument, 14), '-- dump --');
                }
            }

            return Process::result('');
        });

        $this->artisan('school:backup', ['--keep-days' => 14])->assertSuccessful();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($recent);
        $this->assertFileExists($manual);
        $this->assertCount(2, File::glob($this->directory.'/auto-backup-*.zip'));
    }

    public function test_backup_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command, 'school:backup'));

        $this->assertCount(1, $events);
        $this->assertSame('0 2 * * *', $events->first()->expression);
    }
}
