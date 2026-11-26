<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Support API for the n8n support flow: the facts about ONE customer, so a draft answer uses
 * real data ("your payment of 12 March is confirmed") instead of guesses.
 *
 * Read-only, token protected (EnsureN8nToken), never passwords or other customers,
 * and only what an answer needs. The course list helps with "in which video…?" questions.
 */
class SupportContextController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->query('email', '')));
        abort_if(! filter_var($email, FILTER_VALIDATE_EMAIL), 422, 'A valid email is required.');

        $user = User::where('email', $email)->first();

        // n8n calls us on the internal Docker name; links in answers must use the public address.
        URL::forceRootUrl(config('app.url'));
        URL::forceScheme(parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https');

        return response()->json([
            'known_customer' => $user !== null,
            'customer' => $user ? $this->facts($user) : null,
            'links' => [
                'forgot_password' => route('password.request'),
                'my_account' => route('account.edit'),
                'my_courses' => route('members.index'),
                'pricing' => route('pricing'),
            ],
            'catalogue' => Course::live()->orderBy('title')->get(['title', 'slug', 'level'])
                ->map(fn (Course $c) => ['title' => $c->title, 'level' => $c->level, 'url' => route('courses.show', $c)])
                ->all(),
        ]);
    }

    private function facts(User $user): array
    {
        $subscription = $user->currentSubscription();
        $courses = Course::whereIn('id', $user->boughtCourseIds())->orderBy('title')->pluck('title')->all();
        $orders = $user->orders()->with(['product', 'course'])->latest('id')->take(5)->get();

        return [
            'name' => $user->name,
            'company' => $user->company,
            'is_team_customer' => $user->subscriptions()->whereHas('product', fn ($q) => $q->where('code', 'team'))->exists(),
            'has_access' => $subscription !== null || $courses !== [],
            'subscription' => $subscription ? [
                'product' => $subscription->product->name,
                'ends_on' => $subscription->ends_on?->toDateString(),
                'status' => $subscription->status,
            ] : null,
            'single_courses' => $courses,
            'has_logged_in_on_new_site' => $user->legacy_md5 === null,
            'last_orders' => $orders->map(fn ($order) => [
                'invoice_nr' => $order->invoice_nr,
                'date' => $order->ordered_on?->toDateString(),
                'product' => $order->product->name.($order->course ? ': '.$order->course->title : ''),
                'status' => $order->status,
                'total' => Money::euro($order->total_cents),
            ])->all(),
        ];
    }
}
