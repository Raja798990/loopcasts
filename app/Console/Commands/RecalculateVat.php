<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Support\VatCalculator;
use Illuminate\Console\Command;

/**
 * Imported orders have no VAT (the old files didn't show it reliably). This fills in the VAT
 * the rules require, using the order's own country and VAT number. Orders that already have
 * VAT (made on the website) are never touched, so running it twice changes nothing.
 */
class RecalculateVat extends Command
{
    protected $signature = 'orders:recalculate-vat';

    protected $description = 'Fill in VAT, VAT rule and total for imported orders that have none';

    public function handle(): int
    {
        $counts = [];

        Order::whereNull('vat_rate')->orderBy('id')->each(function (Order $order) use (&$counts) {
            $vat = VatCalculator::calculate($order->price_excl_cents, $order->country, $order->vat_number);

            $order->update([
                'vat_rate' => $vat['rate'],
                'vat_rule' => $vat['rule'],
                'vat_cents' => $vat['vat_cents'],
                'total_cents' => $vat['total_cents'],
            ]);

            $counts[$vat['rule']] = ($counts[$vat['rule']] ?? 0) + 1;
        });

        if ($counts === []) {
            $this->info('Nothing to do: every order already has VAT.');

            return self::SUCCESS;
        }

        ksort($counts);
        $this->table(['VAT rule', 'Orders'], collect($counts)->map(fn ($n, $rule) => [$rule, $n])->values());
        $this->info(array_sum($counts).' orders updated.');

        return self::SUCCESS;
    }
}
