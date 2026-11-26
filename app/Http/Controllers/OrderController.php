<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Payments\OrderPayments;
use App\Payments\PaymentGateway;
use App\Support\Countries;
use App\Support\VatCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    /** A running subscription can be renewed in its last 30 days. */
    private const RENEWAL_WINDOW_DAYS = 30;

    public function pricing(): View
    {
        return view('orders.pricing', ['products' => Product::where('code', '!=', 'single')->orderBy('price_cents')->get()]);
    }

    /** Step 1: who is buying (company, VAT number, country). */
    public function create(Request $request, Product $product): View|RedirectResponse
    {
        $course = $this->courseFor($request, $product);

        if ($redirect = $this->alreadyHasAccess($request, $product, $course)) {
            return $redirect;
        }

        return view('orders.create', [
            'product' => $product,
            'course' => $course,
            'priceCents' => $course?->single_price_cents ?? $product->price_cents,
            'countries' => Countries::all(),
            'user' => $request->user(),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $course = $this->courseFor($request, $product);

        if ($redirect = $this->alreadyHasAccess($request, $product, $course)) {
            return $redirect;
        }

        $request->merge(['vat_number' => VatCalculator::normalizeVatNumber($request->input('vat_number'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'country' => ['required', Rule::in(array_keys(Countries::all()))],
            'vat_number' => ['nullable', 'string', 'max:20', function ($attribute, $value, $fail) use ($request) {
                $country = (string) $request->input('country');
                if (in_array($country, VatCalculator::EU_COUNTRIES, true) && ! VatCalculator::vatNumberMatchesCountry($value, $country)) {
                    $fail("The VAT number must start with the country code of the chosen country (for example {$country}…).");
                }
            }],
        ], [], ['vat_number' => 'VAT number']);

        $user = $request->user();
        $user->forceFill([
            'name' => $data['name'],
            'company' => $data['company'] ?? null,
            'country' => $data['country'],
            'vat_number' => $data['vat_number'] ?? null,
        ])->save();

        $price = $course?->single_price_cents ?? $product->price_cents;
        $vat = VatCalculator::calculate($price, $data['country'], $data['vat_number'] ?? null);

        $order = Order::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'course_id' => $course?->id,
            'country' => $data['country'],
            'vat_number' => $data['vat_number'] ?? null,
            'vat_rate' => $vat['rate'],
            'vat_rule' => $vat['rule'],
            'price_excl_cents' => $price,
            'vat_cents' => $vat['vat_cents'],
            'total_cents' => $vat['total_cents'],
            'status' => 'pending',
            'ordered_on' => now()->toDateString(),
        ]);

        return redirect()->route('orders.show', $order);
    }

    /** Step 2 (check the amounts and pay) and, after paying, the result. */
    public function show(Request $request, Order $order): View
    {
        $this->authorizeOwner($request, $order);

        return view('orders.show', ['order' => $order->load(['product', 'course'])]);
    }

    public function pay(Request $request, Order $order, PaymentGateway $gateway): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order);
        }

        $base = config('payments.webhook_base_url');
        $payment = $gateway->create(
            $order,
            "LoopCasts order {$order->id}: ".$order->product->name.($order->course ? " – {$order->course->title}" : ''),
            route('orders.return', $order),
            $base ? rtrim($base, '/').route('webhooks.mollie', absolute: false) : null,
        );

        $order->forceFill(['payment_id' => $payment['id'], 'status' => 'pending'])->save();

        return redirect()->away($payment['checkout_url']);
    }

    /** Back from the checkout: ask the provider directly, so it also works without a webhook. */
    public function return(Request $request, Order $order, OrderPayments $payments): RedirectResponse
    {
        $this->authorizeOwner($request, $order);
        $payments->sync($order);

        return redirect()->route('orders.show', $order);
    }

    /** Mollie only sends the payment id; the real status is always fetched from Mollie. */
    public function webhook(Request $request, OrderPayments $payments): \Illuminate\Http\Response
    {
        $order = Order::where('payment_id', (string) $request->input('id'))->first();

        if ($order !== null) {
            $payments->sync($order);
        }

        return response('', 200);
    }

    private function courseFor(Request $request, Product $product): ?Course
    {
        if ($product->code !== 'single') {
            return null;
        }

        $course = Course::live()->where('slug', (string) $request->query('course', $request->input('course')))->first();
        abort_if($course === null || $course->single_price_cents === null, 404);

        return $course;
    }

    private function alreadyHasAccess(Request $request, Product $product, ?Course $course): ?RedirectResponse
    {
        $user = $request->user();

        if ($course !== null && $user->canWatch($course)) {
            return redirect()->route('courses.show', $course)->with('access', 'You already have access to this course.');
        }

        // Renewing is allowed in the last month, or once the subscription has ended (waiting for removal).
        $subscription = $course === null ? $user->currentSubscription() : null;
        $canRenew = $subscription !== null && ($subscription->isPendingRemoval()
            || ($subscription->ends_on !== null && $subscription->ends_on->lte(now()->addDays(self::RENEWAL_WINDOW_DAYS))));

        if ($subscription !== null && ! $canRenew) {
            $until = $subscription->ends_on?->format('j F Y') ?? 'you cancel';

            return redirect()->route('members.index')->with('status', "You already have a subscription (until {$until}).");
        }

        return null;
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
