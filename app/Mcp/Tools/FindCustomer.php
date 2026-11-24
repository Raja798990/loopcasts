<?php

namespace App\Mcp\Tools;

use App\Models\Course;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Look up a customer by email: current subscription, single courses bought, recent orders and whether they have access today. Use this for support questions like "I can\'t watch the videos".')]
#[IsReadOnly]
#[IsIdempotent]
class FindCustomer extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        // Support pastes addresses from mails, often with spaces or capitals: clean first, then validate.
        $email = strtolower(trim((string) $request->get('email', '')));
        Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->validate();

        $user = User::where('email', $email)->first();

        if ($user === null) {
            return Response::text("No customer found with email {$email}. Check the spelling or ask for the email they used when ordering.");
        }

        $subscription = $user->currentSubscription();
        $courseIds = $user->boughtCourseIds();
        $courses = Course::whereIn('id', $courseIds)->orderBy('title')->pluck('title')->all();

        $orders = $user->orders()->with(['product', 'course'])->latest('ordered_on')->take(10)->get();

        return Response::structured([
            'email' => $user->email,
            'name' => $user->name,
            'company' => $user->company,
            'country' => $user->country,
            'has_access' => $subscription !== null || $courses !== [],
            'access' => match (true) {
                $subscription !== null => 'all courses (subscription)',
                $courses !== [] => 'only the single courses listed',
                default => 'no access',
            },
            'current_subscription' => $subscription ? [
                'product' => $subscription->product->name,
                'started_on' => $subscription->starts_on->toDateString(),
                'ends_on' => $subscription->ends_on?->toDateString() ?? 'runs until cancelled',
            ] : null,
            'single_courses' => $courses,
            'past_subscriptions' => $user->subscriptions()->where('status', '!=', 'active')->count(),
            'orders' => $orders->map(fn ($order) => [
                'invoice_nr' => $order->legacy_invoice_nr,
                'date' => $order->ordered_on->toDateString(),
                'product' => $order->product->name,
                'course' => $order->course?->title,
                'status' => $order->status,
                'total' => Money::euro($order->total_cents) ?? Money::euro($order->price_excl_cents).' excl. VAT',
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string()->description('The customer\'s email address.')->required(),
        ];
    }
}
