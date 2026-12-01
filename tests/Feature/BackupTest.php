<?php

namespace Tests\Feature;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $dir;

    private int $started;

    protected function setUp(): void
    {
        parent::setUp();
        $this->started = time();
        $this->dir = storage_path('app/backups');
        File::ensureDirectoryExists($this->dir);
        config([
            'database.default' => 'mariadb',
            'database.connections.mariadb' => [
                'host' => 'db', 'port' => 3306, 'database' => 'db', 'username' => 'db', 'password' => 'secret"pw',
            ],
        ]);
    }

    protected function tearDown(): void
    {
        // Remove what this test created; real backups made before the test stay.
        foreach (File::glob($this->dir.'/{loopcasts,invoice-register}-*', GLOB_BRACE) as $file) {
            if (str_contains($file, '-test-') || filemtime($file) >= $this->started) {
                File::delete($file);
            }
        }
        parent::tearDown();
    }

    public function test_the_password_never_appears_on_the_command_line(): void
    {
        Process::fake(function (PendingProcess $process) {
            // Pretend mysqldump wrote a dump: create the target file named in the command.
            preg_match("/> '([^']+)'/", $process->command[4], $m);
            File::put($m[1], str_repeat('x', 500));

            return Process::result();
        });

        $this->artisan('backup:run')->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process) => str_contains($process->command[4], 'mysqldump --defaults-file=')
            && ! str_contains($process->command[4], 'secret'));

        foreach (File::glob($this->dir.'/loopcasts-*.sql.gz') as $file) {
            if (filesize($file) === 500) {
                File::delete($file);
            }
        }
    }

    public function test_a_failed_dump_is_reported_and_removed(): void
    {
        Process::fake(fn () => Process::result(errorOutput: 'Access denied', exitCode: 2));
        $before = count(File::glob($this->dir.'/loopcasts-*.sql.gz'));

        $this->artisan('backup:run')->assertFailed()->expectsOutputToContain('Access denied');

        $this->assertCount($before, File::glob($this->dir.'/loopcasts-*.sql.gz'));
    }

    public function test_backups_older_than_the_limit_are_removed(): void
    {
        $old = $this->dir.'/loopcasts-test-old.sql.gz';
        $new = $this->dir.'/loopcasts-test-new.sql.gz';
        File::put($old, 'old');
        File::put($new, 'new');
        touch($old, now()->subDays(20)->getTimestamp());

        Process::fake(function (PendingProcess $process) {
            preg_match("/> '([^']+)'/", $process->command[4], $m);
            File::put($m[1], str_repeat('x', 500));

            return Process::result();
        });

        $this->artisan('backup:run')->assertSuccessful();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($new);
        foreach (File::glob($this->dir.'/loopcasts-*.sql.gz') as $file) {
            if (filesize($file) === 500) {
                File::delete($file);
            }
        }
    }
}
