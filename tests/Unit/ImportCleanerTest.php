<?php

namespace Tests\Unit;

use App\Support\ImportCleaner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImportCleanerTest extends TestCase
{
    #[DataProvider('durations')]
    public function test_duration(mixed $input, ?int $minutes): void
    {
        $this->assertSame($minutes, ImportCleaner::duration($input));
    }

    public static function durations(): array
    {
        return [
            ['1h20', 80], ['1h 15', 75], ['2h 4', 124], ['3h00', 180],
            ['55 min', 55], ['52min', 52], ['68', 68],
            ['1:45:00', 105], ['0:41:00', 41],
            ['?', null], ['', null], ['about an hour', null],
        ];
    }

    #[DataProvider('levels')]
    public function test_level(mixed $input, ?string $level): void
    {
        $this->assertSame($level, ImportCleaner::level($input));
    }

    public static function levels(): array
    {
        return [
            ['beginner', 'beginner'], ['Beginner', 'beginner'], ['easy', 'beginner'],
            ['medium', 'intermediate'], ['Advanced', 'advanced'], ['expert', 'advanced'],
            ['', null], ['pro', null],
        ];
    }

    #[DataProvider('dates')]
    public function test_date(mixed $input, ?string $date): void
    {
        $this->assertSame($date, ImportCleaner::date($input));
    }

    public static function dates(): array
    {
        return [
            'excel cell' => [45910, '2025-09-10'],
            'iso' => ['2026-01-06', '2026-01-06'],
            'day/month' => ['05/01/2026', '2026-01-05'],
            'month/day when day > 12' => ['01/15/2026', '2026-01-15'],
            'dots' => ['06.02.2019', '2019-02-06'],
            'short year' => ['5-1-26', '2026-01-05'],
            'no year given' => ['24 okt', null],
            'impossible date' => ['31/02/2026', null],
            'empty' => ['', null],
            'text' => ['soon', null],
        ];
    }

    public function test_date_without_year_uses_the_given_year(): void
    {
        $this->assertSame('2026-01-06', ImportCleaner::date('6 jan', 2026));
        $this->assertSame('2026-05-11', ImportCleaner::date('11 mei', 2026));
        $this->assertNull(ImportCleaner::date('6 xyz', 2026));
    }

    public function test_date_after_the_export_date_is_read_as_month_day(): void
    {
        $this->assertSame('2026-10-06', ImportCleaner::date('06/10/2026'));
        $this->assertSame('2026-06-10', ImportCleaner::date('06/10/2026', notAfter: '2026-06-30'));
        // Both readings are after the export date: keep the normal day/month.
        $this->assertSame('2026-12-11', ImportCleaner::date('11/12/2026', notAfter: '2026-06-30'));
    }

    #[DataProvider('countries')]
    public function test_country(mixed $input, ?string $code): void
    {
        $this->assertSame($code, ImportCleaner::country($input));
    }

    public static function countries(): array
    {
        return [
            ['BE', 'BE'], ['belgie', 'BE'], ['België', 'BE'], ['Belgium', 'BE'], ['B', 'BE'],
            ['Holland', 'NL'], ['The Netherlands', 'NL'], ['Duitsland', 'DE'], ['España', 'ES'],
            ['UK', 'GB'], ['USA', 'US'], ['ch', 'CH'],
            ['', null], ['Atlantis', null],
        ];
    }

    #[DataProvider('prices')]
    public function test_price_cents(mixed $input, ?int $cents): void
    {
        $this->assertSame($cents, ImportCleaner::priceCents($input));
    }

    public static function prices(): array
    {
        return [
            ['149', 14900], [149, 14900], ['€ 149', 14900], ['149,00', 14900], ['149.00', 14900],
            ['15,5', 1550], ['0,99', 99],
            ['', null], ['free', null], ['149,999', null],
        ];
    }

    public function test_email_is_trimmed_and_lowercased(): void
    {
        $this->assertSame('t.maes@example.com', ImportCleaner::email('  T.MAES@EXAMPLE.COM '));
    }

    #[DataProvider('remarks')]
    public function test_course_title(string $remark, ?string $title): void
    {
        $titles = ['n8n basics', 'n8n basics (2026 edition)', 'Webhooks from zero', 'Webhook security',
            'AI agents with n8n', 'Cron and schedulers'];

        $this->assertSame($title, ImportCleaner::courseTitle($remark, $titles));
    }

    public static function remarks(): array
    {
        return [
            'exact' => ['course: n8n basics', 'n8n basics'],
            'other case + extra text' => ['course: cron and schedulers via info@', 'Cron and schedulers'],
            'short name' => ['course: webhooks', 'Webhooks from zero'],
            'short name 2' => ['course: AI agents', 'AI agents with n8n'],
            'ambiguous' => ['course: webhook', null],
            'unknown' => ['course: knitting', null],
            'no course' => ['renewal', null],
        ];
    }

    #[DataProvider('videoTitles')]
    public function test_video_title(string $input, string $expected): void
    {
        $this->assertSame($expected, ImportCleaner::videoTitle($input, 'Mollie payments'));
    }

    public static function videoTitles(): array
    {
        return [
            'already clean' => ['Mollie payments — 02', 'Mollie payments — 02'],
            'lowercase + hyphen' => ['mollie payments - 01', 'Mollie payments — 01'],
            'en dash, no spaces' => ['Mollie payments–3', 'Mollie payments — 03'],
            'spaces around' => ['  MOLLIE PAYMENTS  -  12 ', 'Mollie payments — 12'],
            'other wording kept' => ['Bonus: Q&A with the team', 'Bonus: Q&A with the team'],
            'other course kept' => ['Stripe webhooks - 01', 'Stripe webhooks - 01'],
        ];
    }
}
