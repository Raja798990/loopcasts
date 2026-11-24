<?php

namespace App\Http\Controllers;

use App\Payments\FakeGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stand-in for the Mollie checkout page when PAYMENT_GATEWAY=fake (never in production). */
class FakeCheckoutController extends Controller
{
    public function show(string $payment): View
    {
        return view('orders.fake-checkout', ['payment' => $payment]);
    }

    public function update(Request $request, string $payment): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:paid,failed,canceled']])['status'];
        $return = FakeGateway::setStatus($payment, $status);

        abort_if($return === null, 404);

        return redirect()->away($return);
    }
}
