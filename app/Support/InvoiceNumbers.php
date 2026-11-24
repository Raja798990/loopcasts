<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Hands out invoice numbers like 2026-0284: consecutive, without gaps, never twice.
 * The counter row is locked while a number is taken, so two payments at the same moment
 * can't get the same number (what happened in February with the spreadsheet).
 * Must be called inside a database transaction.
 */
final class InvoiceNumbers
{
    public static function next(int $year): string
    {
        $counter = DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->first();

        if ($counter === null) {
            // First number of the year: continue after the highest number already used (imported invoices).
            $last = Order::where('invoice_nr', 'like', "{$year}-%")
                ->pluck('invoice_nr')
                ->map(fn (string $nr) => (int) substr($nr, 5))
                ->max() ?? 0;

            DB::table('invoice_counters')->insert(['year' => $year, 'last_number' => $last, 'created_at' => now(), 'updated_at' => now()]);
            $counter = (object) ['last_number' => $last];
        }

        $number = $counter->last_number + 1;
        DB::table('invoice_counters')->where('year', $year)->update(['last_number' => $number, 'updated_at' => now()]);

        return sprintf('%d-%04d', $year, $number);
    }
}
