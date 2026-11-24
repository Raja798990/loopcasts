<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;

/**
 * Pretend payment provider: the "checkout" is a local page with Paid / Failed / Cancel buttons.
 * Used by the tests and for a demo without a Mollie key. Disabled in production.
 */
class FakeGateway implements PaymentGateway
{
    public function create(Order $order, string $description, string $returnUrl, ?string $webhookUrl): array
    {
        $id = 'fake_'.$order->id.'_'.bin2hex(random_bytes(4));
        Cache::put("fake-payment:{$id}", ['status' => 'open', 'return' => $returnUrl], now()->addDay());

        return ['id' => $id, 'checkout_url' => route('fake-checkout.show', $id)];
    }

    public function status(string $paymentId): string
    {
        return Cache::get("fake-payment:{$paymentId}")['status'] ?? 'expired';
    }

    /** Called by the fake checkout page (and tests) to simulate what the customer does at the bank. */
    public static function setStatus(string $paymentId, string $status): ?string
    {
        $payment = Cache::get("fake-payment:{$paymentId}");

        if ($payment === null) {
            return null;
        }

        Cache::put("fake-payment:{$paymentId}", ['status' => $status] + $payment, now()->addDay());

        return $payment['return'];
    }
}
