<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Nightly backup (scheduled in routes/console.php): a compressed dump of the database and a copy
 * of the n8n invoice register, in storage/app/backups/ (not in git: customer data).
 * The newest 14 days are kept. The password goes to mysqldump in a private temporary file, never on
 * the command line where other processes could read it.
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:run {--keep=14 : Number of days of backups to keep}';

    protected $description = 'Dump the database (gzip) and copy the invoice register to storage/app/backups';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $stamp = now()->timezone('Europe/Brussels')->format('Y-m-d_His');
        $dump = "{$dir}/loopcasts-{$stamp}.sql.gz";

        $db = config('database.connections.'.config('database.default'));

        // Credentials in a private option file that only this run can read, deleted right after.
        // (--defaults-file also makes sure no other client config on the machine is used.)
        $options = tempnam(sys_get_temp_dir(), 'dump');
        chmod($options, 0600);
        file_put_contents($options, sprintf(
            "[client]\nuser=%s\npassword=\"%s\"\nhost=%s\nport=%s\n[client-mariadb]\ndisable-ssl-verify-server-cert\n",
            $db['username'], addcslashes((string) $db['password'], '"\\'), $db['host'], $db['port'],
        ));

        $command = sprintf(
            'mysqldump --defaults-file=%s --single-transaction --quick --routines %s | gzip > %s',
            escapeshellarg($options), escapeshellarg((string) $db['database']), escapeshellarg($dump),
        );

        try {
            $result = Process::timeout(600)->run(['bash', '-o', 'pipefail', '-c', $command]);
        } finally {
            @unlink($options);
        }

        if ($result->failed() || ! File::exists($dump) || File::size($dump) < 100) {
            File::delete($dump);
            $this->error('Backup failed: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        $register = base_path('n8n-files/invoice-register.csv');
        if (File::exists($register)) {
            File::copy($register, "{$dir}/invoice-register-{$stamp}.csv");
        }

        $removed = $this->removeOldBackups($dir, (int) $this->option('keep'));

        $this->info(sprintf('Backup written: %s (%s KB). Old backups removed: %d', basename($dump), number_format(File::size($dump) / 1024, 0), $removed));

        return self::SUCCESS;
    }

    private function removeOldBackups(string $dir, int $keepDays): int
    {
        $limit = now()->subDays(max(1, $keepDays))->getTimestamp();
        $removed = 0;

        foreach (File::files($dir) as $file) {
            if (str_starts_with($file->getFilename(), 'loopcasts-') || str_starts_with($file->getFilename(), 'invoice-register-')) {
                if ($file->getMTime() < $limit) {
                    File::delete($file->getPathname());
                    $removed++;
                }
            }
        }

        return $removed;
    }
}
