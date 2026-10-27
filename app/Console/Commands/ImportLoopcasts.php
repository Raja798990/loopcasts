<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Video;
use App\Support\ImportCleaner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

#[Signature('import:loopcasts')]
#[Description('Import courses, videos, users and orders from storage/app/import/')]
class ImportLoopcasts extends Command
{
    // The Dropbox exports were made on this day, so no date in them can be later.
    private const EXPORT_DATE = '2026-06-30';

    /**
     * Rows that were fixed or could not be imported: [file, row, reason].
     *
     * @var array<int, array{0: string, 1: int|string, 2: string}>
     */
    private array $problems = [];

    /**
     * How many rows were imported per file.
     *
     * @var array<string, int>
     */
    private array $imported = [];

    public function handle(): int
    {
        $files = ['course-catalogue.xlsx', 'vimeo-export.csv', 'users-export.sql', 'orders-2026.xlsx'];

        foreach ($files as $file) {
            if (! file_exists($this->path($file))) {
                $this->error("Missing file: storage/app/import/{$file}");

                return self::FAILURE;
            }
        }

        if (Product::count() === 0) {
            $this->error('No products found. Run `ddev artisan db:seed` first.');

            return self::FAILURE;
        }

        $this->importCourses();
        $this->importVideos();
        $this->importUsers();
        $this->importOrders();

        $this->table(['File', 'Imported'], collect($this->imported)->map(fn ($n, $f) => [$f, $n])->values());
        $this->table(['File', 'Row', 'Problem'], $this->problems);

        return self::SUCCESS;
    }

    private function importCourses(): void
    {
        $file = 'course-catalogue.xlsx';

        foreach ($this->readSpreadsheet($file) as $row => $data) {
            $title = trim((string) $data['title']);
            $status = strtolower(trim((string) $data['status']));

            if ($title === '') {
                $this->problem($file, $row, 'no title');

                continue;
            }
            if (! in_array($status, ['draft', 'live', 'retired'])) {
                $this->problem($file, $row, "unknown status '{$data['status']}' ({$title})");

                continue;
            }

            $level = ImportCleaner::level($data['level']);
            $duration = ImportCleaner::duration($data['total_duration']);
            $published = ImportCleaner::date($data['published'], notAfter: self::EXPORT_DATE);
            $price = ImportCleaner::priceCents($data['single_price']);

            // A missing label never blocks a course: it is imported with NULL and reported.
            $this->cleaned($file, $row, "level ({$title})", $data['level'], $level);
            $this->cleaned($file, $row, "status ({$title})", $data['status'], $status);
            $this->cleaned($file, $row, "duration ({$title})", $data['total_duration'], $duration, minutes: true);
            $this->cleaned($file, $row, "published ({$title})", $data['published'], $published, date: true);

            if ($price === null) {
                $this->problem($file, $row, "no single price '{$data['single_price']}', only via subscription ({$title})");
            }

            Course::updateOrCreate(['slug' => Str::slug($title)], [
                'title' => $title,
                'level' => $level,
                'duration_minutes' => $duration,
                'status' => $status,
                'published_on' => $published,
                'single_price_cents' => $price,
            ]);
            $this->countImported($file);
        }
    }

    private function importVideos(): void
    {
        $file = 'vimeo-export.csv';
        $courses = Course::pluck('id', 'title');
        $positions = [];

        foreach ($this->readCsv($file) as $row => $data) {
            $folder = trim($data['folder']);

            if (! isset($courses[$folder])) {
                $this->problem($file, $row, "video {$data['video_id']}: folder '{$folder}' matches no course");

                continue;
            }

            $positions[$folder] = ($positions[$folder] ?? 0) + 1;

            Video::updateOrCreate(['vimeo_id' => (int) $data['video_id']], [
                'course_id' => $courses[$folder],
                'title' => trim($data['title']),
                'position' => $positions[$folder],
                'duration_seconds' => (int) $data['duration_seconds'],
            ]);
            $this->countImported($file);
        }
    }

    private function importUsers(): void
    {
        $file = 'users-export.sql';
        $products = Product::pluck('id', 'code');
        $seenEmails = [];

        // The .sql file is only read as text here, never run against the database.
        // One member per line: (id, 'email', 'md5', 'product', 'start', 'end', active)
        $pattern = "/^\((\d+), '(.*?)', '([0-9a-f]{32})', (NULL|'\w+'), (NULL|'[\d-]+'), (NULL|'[\d-]+'), ([01])\)[,;]$/";

        foreach (file($this->path($file), FILE_IGNORE_NEW_LINES) as $line) {
            if (! str_starts_with($line, '(')) {
                continue; // comments, CREATE TABLE, INSERT header
            }
            if (! preg_match($pattern, $line, $m)) {
                $this->problem($file, '-', 'line not understood: '.Str::limit($line, 60));

                continue;
            }

            [, $oldId, $rawEmail, $md5, $product, $start, $end, $active] = $m;
            $email = ImportCleaner::email($rawEmail);
            $this->cleaned($file, "id {$oldId}", 'email', $rawEmail, $email);
            $product = trim($product, "'");
            $start = $start === 'NULL' ? null : trim($start, "'");
            $end = $end === 'NULL' ? null : trim($end, "'");

            if (isset($seenEmails[$email])) {
                $this->problem($file, "id {$oldId}", "{$email}: same email as id {$seenEmails[$email]}, password hash of id {$oldId} kept");
            }
            $seenEmails[$email] = $oldId;

            $user = User::updateOrCreate(['email' => $email], ['legacy_md5' => $md5]);
            $this->countImported($file);

            if ($product === 'single') {
                // The export doesn't say which course was bought.
                $this->problem($file, "id {$oldId}", "{$email}: single course, unknown which one (no access row)");

                continue;
            }
            if (! isset($products[$product]) || $start === null) {
                $this->problem($file, "id {$oldId}", "{$email}: no subscription (product '{$product}', start {$start})");

                continue;
            }

            $status = $active === '1' ? 'active' : 'expired';

            // Marked active in the old site, but the end date has already passed.
            if ($status === 'active' && $end !== null && $end < now()->toDateString()) {
                $this->problem($file, "id {$oldId}", "fixed: {$email} active = 1 but ended {$end}, imported as expired");
                $status = 'expired';
            }

            Subscription::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $products[$product], 'starts_on' => $start],
                ['ends_on' => $end, 'status' => $status],
            );
        }
    }

    private function importOrders(): void
    {
        $file = 'orders-2026.xlsx';
        $products = Product::pluck('id', 'name');
        $courses = Course::pluck('id', 'title');
        $seenInvoices = [];
        $seenOrders = []; // "email|product" => [row, date]

        foreach ($this->readSpreadsheet($file) as $row => $data) {
            $product = trim((string) $data['product']);
            $email = ImportCleaner::email($data['email']);
            $price = ImportCleaner::priceCents($data['price_excl']);
            $country = ImportCleaner::country($data['country']);
            // The file only holds 2026 orders, so "6 jan" means 6 January 2026.
            $date = ImportCleaner::date($data['date'], 2026, self::EXPORT_DATE);

            if (! isset($products[$product])) {
                $this->problem($file, $row, "unknown product '{$product}'");

                continue;
            }
            if ($price === null) {
                $this->problem($file, $row, "price '{$data['price_excl']}' not understood");

                continue;
            }
            if ($country === null) {
                $this->problem($file, $row, "country '{$data['country']}' not understood");

                continue;
            }
            if ($date === null) {
                $this->problem($file, $row, "date '{$data['date']}' not understood");

                continue;
            }

            $courseId = null;
            if ($product === 'Single course') {
                $title = ImportCleaner::courseTitle($data['remark'], $courses->keys()->all());

                if ($title === null) {
                    $this->problem($file, $row, "single course not found in remark '{$data['remark']}'");

                    continue;
                }
                $this->cleaned($file, $row, 'course', trim(Str::after((string) $data['remark'], 'course:')), $title);
                $courseId = $courses[$title];
            }

            $this->cleaned($file, $row, 'email', $data['email'], $email);
            if (! ctype_digit(trim((string) $data['price_excl']))) {
                $this->problem($file, $row, "fixed: price '{$data['price_excl']}' -> {$price} cents");
            }
            $this->cleaned($file, $row, 'country', $data['country'], $country);
            $this->cleaned($file, $row, 'date', $data['date'], $date, date: true);

            // Same customer, same product within 31 days: probably ordered twice by mistake.
            $key = "{$email}|{$product}";
            if (isset($seenOrders[$key]) && abs(strtotime($date) - strtotime($seenOrders[$key][1])) <= 31 * 86400) {
                $this->problem($file, $row, "possible duplicate of row {$seenOrders[$key][0]} ({$email}, {$product})");
            }
            $seenOrders[$key] = [$row, $date];

            // A real invoice number means the order was paid; 'waiting' or empty means pending.
            $invoice = trim((string) $data['invoice_nr']);
            $hasInvoice = (bool) preg_match('/^\d{4}-\d{4}$/', $invoice);

            if (! $hasInvoice) {
                $this->problem($file, $row, "no invoice number ('{$invoice}'), imported as pending");
            } elseif (isset($seenInvoices[$invoice])) {
                $this->problem($file, $row, "invoice {$invoice} also used on row {$seenInvoices[$invoice]}");
            } else {
                $seenInvoices[$invoice] = $row;
            }

            $user = User::firstOrCreate(['email' => $email]);
            $details = array_filter([
                'name' => trim((string) $data['name']),
                'company' => trim((string) $data['company']),
                'vat_number' => trim((string) $data['vat_number']),
                'country' => $country,
            ]);

            foreach ($details as $field => $value) {
                if ($user->$field !== null && $user->$field !== $value) {
                    $this->problem($file, $row, "fixed: {$email} {$field} '{$user->$field}' -> '{$value}' (latest order wins)");
                }
            }
            $user->update($details);

            Order::updateOrCreate([
                'user_id' => $user->id,
                'product_id' => $products[$product],
                'ordered_on' => $date,
                'legacy_invoice_nr' => $hasInvoice ? $invoice : null,
            ], [
                'course_id' => $courseId,
                'country' => $country,
                'vat_number' => trim((string) $data['vat_number']) ?: null,
                'price_excl_cents' => $price,
                // VAT stays NULL (unknown) until it is recalculated in Step 6.
                'vat_rate' => null,
                'vat_cents' => null,
                'total_cents' => null,
                'status' => $hasInvoice ? 'paid' : 'pending',
            ]);
            $this->countImported($file);
        }
    }

    /**
     * Report what the cleaner did with one value: "fixed" when it changed, a problem when it gave up.
     * Excel date cells (a day number) are normal dates, so converting them is not a fix.
     */
    private function cleaned(string $file, int|string $row, string $what, mixed $raw, mixed $clean, bool $minutes = false, bool $date = false): void
    {
        $raw = (string) $raw;
        $shown = $minutes && $clean !== null ? "{$clean} min" : (string) $clean;

        if ($clean === null) {
            $this->problem($file, $row, trim($raw) === '' ? "{$what} empty, left empty" : "{$what} '{$raw}' not understood, left empty");
        } elseif ($date && preg_match('/^\d{5}$/', trim($raw))) {
            return;
        } elseif ($raw !== $shown && $raw !== (string) $clean) {
            $this->problem($file, $row, "fixed: {$what} '{$raw}' -> '{$shown}'");
        }
    }

    /**
     * Rows of the first sheet, keyed by Excel row number, with the header row as keys.
     *
     * @return array<int, array<string, mixed>>
     */
    private function readSpreadsheet(string $file): array
    {
        $rows = IOFactory::load($this->path($file))->getActiveSheet()->toArray(null, true, false, false);

        return $this->withHeader($rows, 2);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $file): array
    {
        $handle = fopen($this->path($file), 'r');
        $rows = [];

        while (($line = fgetcsv($handle, escape: '')) !== false) {
            $rows[] = $line;
        }
        fclose($handle);

        return $this->withHeader($rows, 2);
    }

    /**
     * Turn [[header...], [values...]] into [rowNumber => [header => value]], skipping empty rows.
     */
    private function withHeader(array $rows, int $firstRowNumber): array
    {
        $header = array_map('trim', array_shift($rows));
        $result = [];

        foreach ($rows as $i => $values) {
            if (array_filter($values, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }
            $result[$i + $firstRowNumber] = array_combine($header, array_pad($values, count($header), null));
        }

        return $result;
    }

    private function path(string $file): string
    {
        return storage_path("app/import/{$file}");
    }

    private function problem(string $file, int|string $row, string $reason): void
    {
        $this->problems[] = [$file, $row, $reason];
    }

    private function countImported(string $file): void
    {
        $this->imported[$file] = ($this->imported[$file] ?? 0) + 1;
    }
}
