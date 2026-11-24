<?php

namespace App\Payments;

use App\Models\Order;
use Mollie\Laravel\Facades\Mollie;

class MollieGateway implements PaymentGateway
{
    public function create(Order $order, string $description, string $returnUrl, ?string $webhookUrl): array
    {
        $payload = [
            'amount' => ['currency' => 'EUR', 'value' => number_format($order->total_cents / 100, 2, '.', '')],
            'description' => $description,
            'redirectUrl' => $returnUrl,
            'metadata' => ['order_id' => $order->id],
        ];

        // Mollie can only call a public address. Locally that is the `ddev share` (ngrok) URL;
        // without it the status is checked when the customer comes back from Mollie.
        if ($webhookUrl !== null) {
            $payload['webhookUrl'] = $webhookUrl;
        }

        $payment = Mollie::api()->payments->create($payload);

        return ['id' => $payment->id, 'checkout_url' => $payment->getCheckoutUrl()];
    }

    public function status(string $paymentId): string
    {
        return Mollie::api()->payments->get($paymentId)->status;
    }
}
