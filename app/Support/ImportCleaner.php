<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Turns the messy values from the old spreadsheets into clean ones.
 * Every function returns null when it cannot understand the value.
 */
class ImportCleaner
{
    private const LEVELS = [
        'beginner' => 'beginner',
        'easy' => 'beginner',
        'intermediate' => 'intermediate',
        'medium' => 'intermediate',
        'advanced' => 'advanced',
        'expert' => 'advanced',
    ];

    private const COUNTRIES = [
        'b' => 'BE', 'belgium' => 'BE', 'belgie' => 'BE', 'belgië' => 'BE',
        'nederland' => 'NL', 'netherlands' => 'NL', 'the netherlands' => 'NL', 'holland' => 'NL',
        'germany' => 'DE', 'deutschland' => 'DE', 'duitsland' => 'DE',
        'france' => 'FR', 'frankrijk' => 'FR',
        'spain' => 'ES', 'españa' => 'ES',
        'italy' => 'IT', 'poland' => 'PL', 'ireland' => 'IE',
        'uk' => 'GB', 'united kingdom' => 'GB',
        'usa' => 'US', 'united states' => 'US',
    ];

    // Dutch and English short month names.
    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mrt' => 3, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];

    /**
     * "1h20", "2h 4", "55 min", "1:45:00" or "68" → minutes.
     */
    public static function duration(mixed $value): ?int
    {
        $value = strtolower(trim((string) $value));

        if (preg_match('/^(\d+)\s*h\s*(\d*)$/', $value, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^(\d+):(\d{2}):\d{2}$/', $value, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^(\d+)\s*(min)?$/', $value, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * "Beginner", "easy", "medium", "expert" → beginner / intermediate / advanced.
     */
    public static function level(mixed $value): ?string
    {
        return self::LEVELS[strtolower(trim((string) $value))] ?? null;
    }

    /**
     * Many date formats → "Y-m-d".
     * $yearIfMissing is used for dates like "6 jan" that have no year.
     * $notAfter (the export date) helps with 06/10/2026: 6 October can't be in a June export, so it is 10 June.
     */
    public static function date(mixed $value, ?int $yearIfMissing = null, ?string $notAfter = null): ?string
    {
        $value = strtolower(trim((string) $value));

        // A real Excel date cell: number of days since 30/12/1899.
        if (preg_match('/^\d{5}$/', $value)) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m)) {
            return self::validDate($m[1], $m[2], $m[3]);
        }
        // 05/01/2026 is day/month. Only when the 2nd number can't be a month (01/15/2026) it is month/day.
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m)) {
            $dayMonth = self::validDate($m[3], $m[2], $m[1]);
            $monthDay = self::validDate($m[3], $m[1], $m[2]);

            if ($dayMonth === null || ($notAfter && $dayMonth > $notAfter && $monthDay && $monthDay <= $notAfter)) {
                return $monthDay;
            }

            return $dayMonth;
        }
        if (preg_match('/^(\d{1,2})[.-](\d{1,2})[.-](\d{2}|\d{4})$/', $value, $m)) {
            $year = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : $m[3];

            return self::validDate($year, $m[2], $m[1]);
        }
        if (preg_match('/^(\d{1,2}) ([a-z]{3})$/', $value, $m) && isset(self::MONTHS[$m[2]]) && $yearIfMissing) {
            return self::validDate($yearIfMissing, self::MONTHS[$m[2]], $m[1]);
        }

        return null;
    }

    /**
     * "belgie", "België", "Belgium", "B" → "BE". Any other 2-letter code is kept in capitals.
     */
    public static function country(mixed $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        if (isset(self::COUNTRIES[$value])) {
            return self::COUNTRIES[$value];
        }

        return preg_match('/^[a-z]{2}$/', $value) ? strtoupper($value) : null;
    }

    /**
     * "€ 149", "149,00", "149.00" or "149" → 14900 cents. No floats.
     */
    public static function priceCents(mixed $value): ?int
    {
        $value = str_replace(['€', ' ', ','], ['', '', '.'], trim((string) $value));

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $value, $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /**
     * "mollie payments - 01" → "Mollie payments — 01" when the video belongs to course "Mollie payments".
     * Titles that don't follow the "<course> <dash> <number>" pattern are only trimmed.
     */
    public static function videoTitle(mixed $title, string $courseTitle): string
    {
        $title = trim((string) $title);

        if (preg_match('/^(.*?)\s*[-–—]\s*(\d{1,3})$/u', $title, $m)
            && mb_strtolower(trim($m[1])) === mb_strtolower(trim($courseTitle))) {
            return trim($courseTitle).' — '.str_pad($m[2], 2, '0', STR_PAD_LEFT);
        }

        return $title;
    }

    public static function email(mixed $value): string
    {
        return strtolower(trim((string) $value));
    }

    /**
     * Addresses typed by hand into the newsletter sheet. Fixes only the obvious mistakes
     * ("mailto:", a ";" pasted along, "@@", " at "); anything still invalid returns null and is reported.
     */
    public static function listEmail(mixed $value): ?string
    {
        $email = self::email($value);
        $email = preg_replace('/^mailto:/', '', $email);
        $email = rtrim($email, ';,. ');
        $email = str_replace('@@', '@', $email);
        $email = preg_replace('/\s+at\s+/', '@', $email);
        $email = str_replace(' ', '', $email);

        return filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match('/@[^@]+\.[a-z]{2,}$/', $email) ? $email : null;
    }

    /**
     * Find the course in a remark like "course: webhooks" or "course: n8n basics via info@".
     *
     * @param  array<int, string>  $titles
     */
    public static function courseTitle(mixed $remark, array $titles): ?string
    {
        $remark = strtolower(trim((string) $remark));

        if (! str_starts_with($remark, 'course:')) {
            return null;
        }
        $wanted = trim(substr($remark, strlen('course:')));

        // 1. The full title, maybe followed by other text. Longest match wins.
        $full = array_filter($titles, fn ($t) => str_starts_with($wanted, strtolower($t)));
        if ($full !== []) {
            usort($full, fn ($a, $b) => strlen($b) <=> strlen($a));

            return $full[0];
        }

        // 2. A short name like "webhooks": use it only if exactly one title starts with it.
        $short = array_values(array_filter($titles, fn ($t) => str_starts_with(strtolower($t), $wanted)));

        return count($short) === 1 ? $short[0] : null;
    }

    private static function validDate(int|string $year, int|string $month, int|string $day): ?string
    {
        if (! checkdate((int) $month, (int) $day, (int) $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
