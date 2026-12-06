<?php

namespace App\Console\Commands;

use App\Models\NewsletterSubscriber;
use App\Support\ImportCleaner;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * One-time move of "newsletter list MASTER.xlsx" into the database. Columns: email, first name,
 * added (Excel date), sent? (Yasmine's batch marker, not needed any more).
 * People already on the list count as confirmed (they were receiving it). Running it again adds
 * only new addresses and never brings back somebody who unsubscribed.
 */
class ImportNewsletterList extends Command
{
    protected $signature = 'newsletter:import {file=storage/app/import/newsletter-list.xlsx}';

    protected $description = 'Import the old newsletter Excel list (cleaned, no duplicates)';

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        array_shift($rows); // header

        $added = $existing = $fixed = 0;
        $invalid = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            $raw = trim((string) ($row[0] ?? ''));
            if ($raw === '') {
                continue;
            }

            $email = ImportCleaner::listEmail($raw);
            if ($email === null) {
                $invalid[] = 'row '.($i + 2).': '.$raw;

                continue;
            }
            if ($email !== strtolower($raw)) {
                $fixed++;
            }
            if (isset($seen[$email])) {
                continue; // duplicate inside the sheet
            }
            $seen[$email] = true;

            $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);
            if ($subscriber->exists) {
                $existing++;

                continue;
            }

            $addedOn = ImportCleaner::date($row[2] ?? null);
            $subscriber->fill([
                'first_name' => trim((string) ($row[1] ?? '')) ?: null,
                'source' => 'import',
                'subscribed_at' => $addedOn,
                'confirmed_at' => $addedOn ?? now(),
            ])->save();
            $added++;
        }

        $this->info("Added: {$added} · already in the database: {$existing} · duplicates in the sheet: ".(count(array_filter($rows, fn ($r) => trim((string) ($r[0] ?? '')) !== '')) - $added - $existing - count($invalid)));
        $this->info("Addresses repaired (mailto:, ;, @@, \" at \"): {$fixed}");
        $this->warn('Not valid, not imported: '.count($invalid));
        foreach (array_slice($invalid, 0, 20) as $line) {
            $this->line('  '.$line);
        }

        return self::SUCCESS;
    }
}
