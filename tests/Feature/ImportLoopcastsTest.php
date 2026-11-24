<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportLoopcastsTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();

        // Use a temporary storage folder, so the real import files and report are never touched.
        $this->storage = sys_get_temp_dir().'/loopcasts-import-test-'.uniqid();
        File::makeDirectory("{$this->storage}/app/import", 0755, true);
        File::makeDirectory("{$this->storage}/logs", 0755, true);
        $this->app->useStoragePath($this->storage);

        $this->seed(ProductSeeder::class);
        $this->writeTestFiles();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);

        parent::tearDown();
    }

    public function test_it_imports_cleans_and_reports(): void
    {
        $this->artisan('import:loopcasts')
            ->expectsOutputToContain('Data quality report')
            ->assertSuccessful();

        // Courses: "easy" becomes beginner, an empty level and price stay NULL.
        $this->assertSame(2, Course::count());
        $basics = Course::where('slug', 'n8n-basics')->first();
        $this->assertSame('beginner', $basics->level);
        $this->assertSame(80, $basics->duration_minutes);
        $this->assertSame(3900, $basics->single_price_cents);
        $this->assertNull(Course::where('slug', 'webhooks-from-zero')->first()->level);
        $this->assertNull(Course::where('slug', 'webhooks-from-zero')->first()->single_price_cents);

        // Videos: the one in an unknown folder is skipped.
        $this->assertSame(2, Video::count());

        // Users: email cleaned, MD5 kept, active = 1 with a past end date becomes expired.
        $this->assertNotNull(User::where('email', 'old@example.com')->first()->legacy_md5);
        $this->assertSame('expired', Subscription::first()->status);

        // Orders: "€ 149" and "België" cleaned, "waiting" becomes pending, VAT unknown.
        $this->assertSame(4, Order::count());
        $order = Order::where('legacy_invoice_nr', '2026-0001')->first();
        $this->assertSame(14900, $order->price_excl_cents);
        $this->assertSame('BE', $order->country);
        $this->assertNull($order->vat_rate);
        $this->assertSame(1, Order::where('status', 'pending')->count());

        // The full report has the details, including the skipped video and the duplicate invoice.
        $report = File::get("{$this->storage}/logs/import-report.txt");
        $this->assertStringContainsString("skipped\tvimeo-export.csv\t4\tvideo folder matches no course", $report);
        $this->assertStringContainsString("note\torders-2026.xlsx\t4\tduplicate invoice number", $report);
        $this->assertStringContainsString("fixed\torders-2026.xlsx\t2\torder country\t'België' -> 'BE'", $report);
    }

    public function test_running_it_twice_creates_no_duplicates(): void
    {
        $this->artisan('import:loopcasts')->assertSuccessful();
        $this->artisan('import:loopcasts')->assertSuccessful();

        $this->assertSame(2, Course::count());
        $this->assertSame(2, Video::count());
        $this->assertSame(4, Order::count());
    }

    public function test_a_rerun_keeps_corrections_made_in_admin(): void
    {
        $this->artisan('import:loopcasts')->assertSuccessful();

        $course = Course::where('slug', 'webhooks-from-zero')->firstOrFail();
        $this->assertNull($course->level);
        $course->update(['title' => 'Webhooks from zero (2026 edition)', 'level' => 'beginner', 'single_price_cents' => 2900]);

        $this->artisan('import:loopcasts')->assertSuccessful();

        $course->refresh();
        $this->assertSame('beginner', $course->level);
        $this->assertSame(2900, $course->single_price_cents);
        $this->assertSame('Webhooks from zero (2026 edition)', $course->title);
        $this->assertSame(1, $course->videos()->count());
        $this->assertSame(2, Course::count());
    }

    public function test_it_stops_when_a_file_is_missing(): void
    {
        File::delete("{$this->storage}/app/import/orders-2026.xlsx");

        $this->artisan('import:loopcasts')
            ->expectsOutputToContain('Missing file')
            ->assertFailed();
    }

    private function writeTestFiles(): void
    {
        $dir = "{$this->storage}/app/import";

        $this->writeXlsx("{$dir}/course-catalogue.xlsx", [
            ['title', 'level', 'videos', 'total_duration', 'status', 'published', 'single_price'],
            ['n8n basics', 'easy', 1, '1h20', 'live', '14/03/2023', 39],
            ['Webhooks from zero', '', 1, '55 min', 'live', '2023-05-02', ''],
        ]);

        File::put("{$dir}/vimeo-export.csv", implode("\n", [
            'video_id,title,folder,duration_seconds,privacy,embed_domains,has_description,has_chapters,has_captions,uploaded',
            '1,n8n basics — 01,n8n basics,600,disable,x,True,False,False,2023-03-14',
            '2,Webhooks — 01,Webhooks from zero,500,disable,x,True,False,False,2023-05-02',
            '3,Mystery — 01,Unknown folder,400,disable,x,True,False,False,2023-05-02',
        ])."\n");

        File::put("{$dir}/users-export.sql", implode("\n", [
            '-- test dump',
            'INSERT INTO `users` (`id`, `email`, `password`, `product`, `start_date`, `end_date`, `active`) VALUES',
            "(1, 'OLD@example.com', '9c1d260c6bad6c7a27dbd981a43aafe0', 'yearly', '2020-01-01', '2021-01-01', 1);",
        ])."\n");

        $this->writeXlsx("{$dir}/orders-2026.xlsx", [
            ['date', 'name', 'email', 'company', 'vat_number', 'country', 'product', 'price_excl', 'invoice_nr', 'remark'],
            ['05/01/2026', 'Sofie Test', ' Sofie@Example.com ', '', '', 'België', 'Yearly subscription', '€ 149', '2026-0001', ''],
            ['06/01/2026', 'Emma Test', 'emma@example.com', '', '', 'FR', 'Single course', '39', '2026-0002', 'course: webhooks'],
            ['07/01/2026', 'Jan Test', 'jan@example.com', '', '', 'BE', 'Monthly subscription', '15,00', '2026-0002', ''],
            ['08/01/2026', 'Lukas Test', 'lukas@example.com', '', '', 'DE', 'Team licence', '599', 'waiting', ''],
        ]);
    }

    private function writeXlsx(string $path, array $rows): void
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
        (new Xlsx($book))->save($path);
    }
}
