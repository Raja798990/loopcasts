<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells n8n about business events. n8n is a helper, not a dependency: if it is down or slow,
 * the customer still gets access (the call has a short timeout and errors are only logged).
 */
class N8n
{
    public function orderPaid(Order $order): bool
    {
        $url = config('services.n8n.order_paid_url');

        if (blank($url)) {
            return false;
        }

        $order->loadMissing(['user', 'product', 'course']);

        try {
            $response = Http::timeout(config('services.n8n.timeout', 5))
                ->withHeaders(['X-LoopCasts-Token' => (string) config('services.n8n.token')])
                ->acceptJson()
                ->post($url, [
                    'invoice_nr' => $order->invoice_nr,
                    'paid_at' => $order->paid_at?->timezone('Europe/Brussels')->format('Y-m-d H:i'),
                    'customer_email' => $order->user->email,
                    'company' => $order->user->company,
                    'country' => $order->country,
                    'vat_number' => $order->vat_number,
                    'product' => $order->product->name.($order->course ? ' – '.$order->course->title : ''),
                    'price_excl_cents' => $order->price_excl_cents,
                    'vat_rate' => $order->vat_rate,
                    'vat_cents' => $order->vat_cents,
                    'total_cents' => $order->total_cents,
                    'vat_rule' => $order->vat_rule,
                ]);

            if ($response->failed()) {
                Log::warning('n8n order-paid flow answered with an error', ['order' => $order->id, 'status' => $response->status()]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('n8n order-paid flow not reachable', ['order' => $order->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * A support question from the website goes to the n8n support flow (sorting + draft answer
     * + approval by support). Returns false when n8n is not set up or not reachable, so the
     * caller can fall back to a plain mail and no question is ever lost.
     */
    public function supportRequest(array $question): bool
    {
        $url = config('services.n8n.support_url');

        if (blank($url)) {
            return false;
        }

        try {
            $response = Http::timeout(config('services.n8n.support_timeout', 20))
                ->withHeaders(['X-LoopCasts-Token' => (string) config('services.n8n.token')])
                ->acceptJson()
                ->post($url, $question);

            if ($response->failed()) {
                Log::warning('n8n support flow answered with an error', ['status' => $response->status()]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('n8n support flow not reachable', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
