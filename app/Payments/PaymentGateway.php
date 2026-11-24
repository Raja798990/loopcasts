<?php

namespace App\Payments;

use App\Models\Order;

/**
 * The payment provider behind the order form. Mollie in real use; a fake one in tests
 * and for a demo without a Mollie key (PAYMENT_GATEWAY=fake, never in production).
 */
interface PaymentGateway
{
    /**
     * Start a payment and return where the customer has to go to pay.
     *
     * @return array{id: string, checkout_url: string}
     */
    public function create(Order $order, string $description, string $returnUrl, ?string $webhookUrl): array;

    /**
     * Ask the provider for the real status. Never trust what the browser or webhook body says.
     *
     * @return string one of: open, pending, authorized, paid, failed, canceled, expired
     */
    public function status(string $paymentId): string;
}
