<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Countries;
use App\Support\VatCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "My account": the customer's own details, password, subscription and invoices. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('account.edit', [
            'user' => $user,
            'subscription' => $user->currentSubscription(),
            'orders' => $user->orders()->with(['product', 'course'])->latest('id')->get(),
            'countries' => Countries::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Same spelling rules as sign-up and checkout, so one person never ends up with two accounts.
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'vat_number' => VatCalculator::normalizeVatNumber($request->input('vat_number')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'company' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', Rule::in(array_keys(Countries::all()))],
            'vat_number' => ['nullable', 'string', 'max:20', function ($attribute, $value, $fail) use ($request) {
                $country = (string) $request->input('country');
                if (in_array($country, VatCalculator::EU_COUNTRIES, true) && ! VatCalculator::vatNumberMatchesCountry($value, $country)) {
                    $fail("The VAT number must start with the country code of the chosen country (for example {$country}…).");
                }
            }],
        ], [
            'email.unique' => 'Another account already uses this email address.',
        ], ['vat_number' => 'VAT number']);

        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'country' => $data['country'] ?? null,
            'vat_number' => $data['vat_number'] ?? null,
        ])->save();

        return redirect()->route('account.edit')->with('status', 'Your details are saved.');
    }
}
