<?php

namespace App\Payments;

use App\Mail\AccessReady;
use App\Models\Order;
use App\Models\Subscription;
use App\Support\InvoiceNumbers;
use App\Support\N8n;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Brings an order in line with the payment provider. Called by the webhook and when the customer
 * returns from the checkout. Safe to call many times: access and the invoice number are only
 * given once, the first time the payment is seen as paid.
 */
class OrderPayments
{
    public function __construct(private PaymentGateway $gateway, private N8n $n8n) {}

    public function sync(Order $order): Order
    {
        if ($order->payment_id === null || $order->isPaid()) {
            return $order;
        }

        $status = $this->gateway->status($order->payment_id);

        if ($status === 'paid') {
            $this->markPaid($order);
        } elseif (in_array($status, ['failed', 'expired'], true)) {
            $order->update(['status' => 'failed']);
        } elseif ($status === 'canceled') {
            $order->update(['status' => 'cancelled']);
        }

        return $order->refresh();
    }

    private function markPaid(Order $order): void
    {
        $justPaid = DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            if ($locked->isPaid()) {
                return false; // the webhook and the return page arrived at the same time
            }

            $locked->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
                'invoice_nr' => InvoiceNumbers::next((int) now()->format('Y')),
            ])->save();

            $this->grantAccess($locked);

            return true;
        });

        if ($justPaid) {
            $paid = $order->fresh(['product', 'course', 'user']);
            Mail::to($paid->user)->send(new AccessReady($paid));

            // Invoice register + mail to Marieke happen in n8n; access never depends on it.
            $this->n8n->orderPaid($paid);
        }
    }

    /** A single course is unlocked by the paid order itself; the other products create a subscription. */
    private function grantAccess(Order $order): void
    {
        $code = $order->product->code;

        if ($code === 'single') {
            return;
        }

        $start = now()->startOfDay();
        $current = $order->user->currentSubscription();

        if ($current?->isPendingRemoval()) {
            // Renewed after the end: the old one is simply closed, staff no longer have to decide.
            $current->forceFill(['status' => 'expired', 'removal_requested_at' => null, 'removal_reason' => null])->save();
        } elseif ($current?->ends_on !== null) {
            // Renewed early: the new period starts the day after the current one, no paid days are lost.
            $start = $current->ends_on->copy()->addDay()->startOfDay();
        }

        Subscription::create([
            'user_id' => $order->user_id,
            'product_id' => $order->product_id,
            'starts_on' => $start->toDateString(),
            'ends_on' => ($code === 'monthly' ? $start->copy()->addMonth() : $start->copy()->addYear())->toDateString(),
            'status' => 'active',
        ]);
    }
}
