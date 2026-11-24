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

    private const FILES = ['course-catalogue.xlsx', 'vimeo-export.csv', 'users-export.sql', 'orders-2026.xlsx'];

    /**
     * Everything that was fixed, skipped or worth a note.
     * "category" never holds personal data, so it can be counted and shared.
     *
     * @var array<int, array{type: string, category: string, file: string, row: int|string, detail: string}>
     */
    private array $report = [];

    /**
     * How many rows were imported per file.
     *
     * @var array<string, int>
     */
    private array $imported = [];

    public function handle(): int
    {
        foreach (self::FILES as $file) {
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

        $this->printSummary();
        $this->writeReportFile();

        return self::SUCCESS;
    }

    private function importCourses(): void
    {
        $file = 'course-catalogue.xlsx';

        foreach ($this->readSpreadsheet($file) as $row => $data) {
            $title = trim((string) $data['title']);
            $status = strtolower(trim((string) $data['status']));

            if ($title === '') {
                $this->skipped('course without title', $file, $row, 'no title');

                continue;
            }
            if (! in_array($status, ['draft', 'live', 'retired'])) {
                $this->skipped('unknown course status', $file, $row, "status '{$data['status']}' ({$title})");

                continue;
            }

            $level = ImportCleaner::level($data['level']);
            $duration = ImportCleaner::duration($data['total_duration']);
            $published = ImportCleaner::date($data['published'], notAfter: self::EXPORT_DATE);
            $price = ImportCleaner::priceCents($data['single_price']);

            // A missing label never blocks a course: it is imported with NULL and reported.
            $this->cleaned($file, $row, 'course level', $data['level'], $level, $title);
            $this->cleaned($file, $row, 'course status', $data['status'], $status, $title);
            $this->cleaned($file, $row, 'course duration', $data['total_duration'], $duration, $title, minutes: true);
            $this->cleaned($file, $row, 'course publish date', $data['published'], $published, $title, date: true);

            if ($price === null) {
                $this->note('course without single price (only via subscription)', $file, $row, "price '{$data['single_price']}' ({$title})");
            }

            $course = Course::firstOrNew(['slug' => Str::slug($title)]);
            $values = [
                'title' => $title,
                'level' => $level,
                'duration_minutes' => $duration,
                'status' => $status,
                'published_on' => $published,
                'single_price_cents' => $price,
            ];

            // After the first import the database is the source of truth: a re-run only fills
            // fields that are still empty, so corrections made in /admin are never overwritten.
            if ($course->exists) {
                $values = array_filter(
                    $values,
                    fn ($value, $field) => $value !== null && $course->getAttribute($field) === null,
                    ARRAY_FILTER_USE_BOTH,
                );
            }

            $course->fill($values)->save();
            $this->countImported($file);
        }
    }

    private function importVideos(): void
    {
        $file = 'vimeo-export.csv';
        // Matched on the slug (the stable web address), so a title changed in /admin still matches its folder.
        $courses = Course::pluck('id', 'slug');
        $courseTitles = Course::pluck('title', 'slug');
        $positions = [];

        foreach ($this->readCsv($file) as $row => $data) {
            $folder = Str::slug(trim($data['folder']));
            $rawFolder = trim($data['folder']);

            if (! isset($courses[$folder])) {
                $this->skipped('video folder matches no course', $file, $row, "video {$data['video_id']}: folder '{$rawFolder}'");

                continue;
            }

            $positions[$folder] = ($positions[$folder] ?? 0) + 1;

            $title = ImportCleaner::videoTitle($data['title'], $courseTitles[$folder]);
            $this->cleaned($file, $row, 'video title', $data['title'], $title);

            Video::updateOrCreate(['vimeo_id' => (int) $data['video_id']], [
                'course_id' => $courses[$folder],
                'title' => $title,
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
                $this->skipped('SQL line not understood', $file, '-', Str::limit($line, 60));

                continue;
            }

            [, $oldId, $rawEmail, $md5, $product, $start, $end, $active] = $m;
            $row = "id {$oldId}";
            $email = ImportCleaner::email($rawEmail);
            $this->cleaned($file, $row, 'member email', $rawEmail, $email);
            $product = trim($product, "'");
            $start = $start === 'NULL' ? null : trim($start, "'");
            $end = $end === 'NULL' ? null : trim($end, "'");

            if (isset($seenEmails[$email])) {
                $this->note('duplicate email in members export', $file, $row, "{$email}: same as id {$seenEmails[$email]}, hash of id {$oldId} kept");
            }
            $seenEmails[$email] = $oldId;

            $user = User::updateOrCreate(['email' => $email], ['legacy_md5' => $md5]);
            $this->countImported($file);

            if ($product === 'single') {
                // The export doesn't say which course was bought.
                $this->note('single-course member, course unknown (no access row)', $file, $row, $email);

                continue;
            }
            if (! isset($products[$product]) || $start === null) {
                $this->note('member without subscription data', $file, $row, "{$email}: product '{$product}', start {$start}");

                continue;
            }

            $status = $active === '1' ? 'active' : 'expired';

            // Marked active in the old site, but the end date has already passed.
            if ($status === 'active' && $end !== null && $end < now()->toDateString()) {
                $this->fixed('active = 1 but end date passed -> expired', $file, $row, "{$email} ended {$end}");
                $status = 'expired';
            }

            // whereDate compares only the day, so a second run finds the same row in every database.
            $subscription = Subscription::where('user_id', $user->id)
                ->where('product_id', $products[$product])
                ->whereDate('starts_on', $start)
                ->first() ?? new Subscription;

            $subscription->fill([
                'user_id' => $user->id,
                'product_id' => $products[$product],
                'starts_on' => $start,
                'ends_on' => $end,
                'status' => $status,
            ])->save();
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
                $this->skipped('order with unknown product', $file, $row, "product '{$product}'");

                continue;
            }
            if ($price === null) {
                $this->skipped('order price not understood', $file, $row, "price '{$data['price_excl']}'");

                continue;
            }
            if ($country === null) {
                $this->skipped('order country not understood', $file, $row, "country '{$data['country']}'");

                continue;
            }
            if ($date === null) {
                $this->skipped('order date not understood', $file, $row, "date '{$data['date']}'");

                continue;
            }

            $courseId = null;
            if ($product === 'Single course') {
                $title = ImportCleaner::courseTitle($data['remark'], $courses->keys()->all());

                if ($title === null) {
                    $this->skipped('single course not found in remark', $file, $row, "remark '{$data['remark']}'");

                    continue;
                }
                $this->cleaned($file, $row, 'course name in remark', trim(Str::after((string) $data['remark'], 'course:')), $title);
                $courseId = $courses[$title];
            }

            $this->cleaned($file, $row, 'order email', $data['email'], $email);
            if (! ctype_digit(trim((string) $data['price_excl']))) {
                $this->fixed('order price', $file, $row, "'{$data['price_excl']}' -> {$price} cents");
            }
            $this->cleaned($file, $row, 'order country', $data['country'], $country);
            $this->cleaned($file, $row, 'order date', $data['date'], $date, date: true);

            // Same customer, same product within 31 days: probably ordered twice by mistake.
            $key = "{$email}|{$product}";
            if (isset($seenOrders[$key]) && abs(strtotime($date) - strtotime($seenOrders[$key][1])) <= 31 * 86400) {
                $this->note('possible duplicate order (same customer + product within 31 days)', $file, $row, "same as row {$seenOrders[$key][0]} ({$email}, {$product})");
            }
            $seenOrders[$key] = [$row, $date];

            // A real invoice number means the order was paid; 'waiting' or empty means pending.
            $invoice = trim((string) $data['invoice_nr']);
            $hasInvoice = (bool) preg_match('/^\d{4}-\d{4}$/', $invoice);

            if (! $hasInvoice) {
                $this->note('order without invoice number -> pending', $file, $row, "invoice_nr '{$invoice}'");
            } elseif (isset($seenInvoices[$invoice])) {
                $this->note('duplicate invoice number', $file, $row, "{$invoice} also on row {$seenInvoices[$invoice]}");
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
                    $this->note("customer {$field} differs between orders (latest wins)", $file, $row, "{$email}: '{$user->$field}' -> '{$value}'");
                }
            }
            $user->update($details);

            $order = Order::where('user_id', $user->id)
                ->where('product_id', $products[$product])
                ->whereDate('ordered_on', $date)
                ->where('legacy_invoice_nr', $hasInvoice ? $invoice : null)
                ->first() ?? new Order;

            $order->fill([
                'user_id' => $user->id,
                'product_id' => $products[$product],
                'ordered_on' => $date,
                'legacy_invoice_nr' => $hasInvoice ? $invoice : null,
                'course_id' => $courseId,
                'country' => $country,
                'vat_number' => trim((string) $data['vat_number']) ?: null,
                'price_excl_cents' => $price,
                // VAT stays NULL (unknown) until it is recalculated in Step 6.
                'vat_rate' => null,
                'vat_cents' => null,
                'total_cents' => null,
                'status' => $hasInvoice ? 'paid' : 'pending',
            ])->save();
            $this->countImported($file);
        }
    }

    /**
     * Report what the cleaner did with one value: "fixed" when it changed, a note when it gave up.
     * Excel date cells (a day number) are normal dates, so converting them is not a fix.
     */
    private function cleaned(string $file, int|string $row, string $field, mixed $raw, mixed $clean, string $context = '', bool $minutes = false, bool $date = false): void
    {
        $raw = (string) $raw;
        $shown = $minutes && $clean !== null ? "{$clean} min" : (string) $clean;
        $context = $context === '' ? '' : " ({$context})";

        if ($clean === null) {
            trim($raw) === ''
                ? $this->note("{$field} empty, left empty", $file, $row, "empty{$context}")
                : $this->note("{$field} not understood, left empty", $file, $row, "'{$raw}'{$context}");
        } elseif ($date && preg_match('/^\d{5}$/', trim($raw))) {
            return;
        } elseif ($raw !== $shown && $raw !== (string) $clean) {
            $this->fixed($field, $file, $row, "'{$raw}' -> '{$shown}'{$context}");
        }
    }

    private function printSummary(): void
    {
        $lines = collect($this->report);

        $this->info('Data quality report');
        $this->table(
            ['File', 'Imported', 'Fixes', 'Skipped', 'Notes'],
            collect(self::FILES)->map(fn ($file) => [
                $file,
                $this->imported[$file] ?? 0,
                $lines->where('file', $file)->where('type', 'fixed')->count(),
                $lines->where('file', $file)->where('type', 'skipped')->count(),
                $lines->where('file', $file)->where('type', 'note')->count(),
            ]),
        );

        $this->table(
            ['Type', 'What', 'Count'],
            $lines->groupBy(fn ($l) => "{$l['type']}|{$l['category']}")
                ->map(fn ($group) => [$group[0]['type'], $group[0]['category'], $group->count()])
                ->sortBy([[0, 'asc'], [2, 'desc']])
                ->values(),
        );

        $this->line('Full list with file, row and reason: storage/logs/import-report.txt ('.count($this->report).' lines)');
    }

    /**
     * The full list holds customer emails, so it goes to storage/logs/ (ignored by git).
     */
    private function writeReportFile(): void
    {
        $text = 'LoopCasts import report - '.now()->toDateTimeString()."\n";
        $text .= "type\tfile\trow\twhat\tdetail\n";

        foreach ($this->report as $l) {
            $text .= "{$l['type']}\t{$l['file']}\t{$l['row']}\t{$l['category']}\t{$l['detail']}\n";
        }

        file_put_contents(storage_path('logs/import-report.txt'), $text);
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

    private function fixed(string $category, string $file, int|string $row, string $detail): void
    {
        $this->report[] = ['type' => 'fixed', 'category' => $category, 'file' => $file, 'row' => $row, 'detail' => $detail];
    }

    private function skipped(string $category, string $file, int|string $row, string $detail): void
    {
        $this->report[] = ['type' => 'skipped', 'category' => $category, 'file' => $file, 'row' => $row, 'detail' => $detail];
    }

    private function note(string $category, string $file, int|string $row, string $detail): void
    {
        $this->report[] = ['type' => 'note', 'category' => $category, 'file' => $file, 'row' => $row, 'detail' => $detail];
    }

    private function countImported(string $file): void
    {
        $this->imported[$file] = ($this->imported[$file] ?? 0) + 1;
    }
}
