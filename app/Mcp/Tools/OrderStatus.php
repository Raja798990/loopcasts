<?php

namespace App\Mcp\Tools;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Look up an order by invoice number (for example 2026-0015): status, customer, product, VAT and total. If the number was used twice, all matching orders are returned.')]
#[IsReadOnly]
#[IsIdempotent]
class OrderStatus extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(['invoice_nr' => ['required', 'string', 'max:20']]);
        $invoiceNr = trim($validated['invoice_nr']);

        $orders = Order::with(['user', 'product', 'course'])
            ->where('legacy_invoice_nr', $invoiceNr)
            ->orderBy('ordered_on')
            ->get();

        if ($orders->isEmpty()) {
            return Response::text("No order found with invoice number {$invoiceNr}.");
        }

        return Response::structured([
            'invoice_nr' => $invoiceNr,
            'warning' => $orders->count() > 1
                ? "This invoice number is used {$orders->count()} times. A person has to decide which order is right."
                : null,
            'orders' => $orders->map(fn (Order $order) => [
                'date' => $order->ordered_on->toDateString(),
                'status' => $order->status,
                'customer' => $order->user->email,
                'company' => $order->user->company,
                'country' => $order->country,
                'vat_number' => $order->vat_number,
                'product' => $order->product->name,
                'course' => $order->course?->title,
                'price_excl_vat' => Money::euro($order->price_excl_cents),
                'vat_rate' => $order->vat_rate === null ? 'not calculated yet (imported order)' : $order->vat_rate.'%',
                'vat' => Money::euro($order->vat_cents),
                'total' => Money::euro($order->total_cents),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'invoice_nr' => $schema->string()->description('The invoice number, for example 2026-0015.')->required(),
        ];
    }
}
