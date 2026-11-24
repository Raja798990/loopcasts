<?php

namespace App\Mcp\Tools;

use App\Models\Subscription;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List active subscriptions that end within the next N days (default 30), soonest first, so sales can send a renewal reminder. Monthly subscriptions without an end date are not included.')]
#[IsReadOnly]
#[IsIdempotent]
class SubscriptionsEnding extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate(['days' => ['nullable', 'integer', 'min:1', 'max:365']]);
        $days = (int) ($validated['days'] ?? 30);

        $from = now()->toDateString();
        $until = now()->addDays($days)->toDateString();

        $subscriptions = Subscription::with(['user', 'product'])
            ->where('status', 'active')
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '>=', $from)
            ->whereDate('ends_on', '<=', $until)
            ->orderBy('ends_on')
            ->get();

        return Response::structured([
            'from' => $from,
            'until' => $until,
            'count' => $subscriptions->count(),
            'subscriptions' => $subscriptions->map(fn (Subscription $subscription) => [
                'customer' => $subscription->user->email,
                'company' => $subscription->user->company,
                'product' => $subscription->product->name,
                'ends_on' => $subscription->ends_on->toDateString(),
                'days_left' => (int) now()->startOfDay()->diffInDays($subscription->ends_on),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'days' => $schema->integer()->description('How many days ahead to look (1–365). Default 30.'),
        ];
    }
}
