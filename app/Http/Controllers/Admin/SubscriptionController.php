<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Support\SubscriptionCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Staff decide on subscriptions the daily check could not settle by itself. */
class SubscriptionController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        return view('admin.subscriptions.index', [
            'waiting' => Subscription::with(['user', 'product'])
                ->where('status', 'pending_removal')
                ->orderBy('ends_on')
                ->get(),
            'endingSoon' => Subscription::with(['user', 'product'])
                ->where('status', 'active')
                ->whereNotNull('ends_on')
                ->whereDate('ends_on', '>=', $today)
                ->whereDate('ends_on', '<=', $today->copy()->addDays(SubscriptionCheck::REMINDER_DAYS))
                ->orderBy('ends_on')
                ->get(),
        ]);
    }

    public function approve(Subscription $subscription, SubscriptionCheck $check): RedirectResponse
    {
        $check->approve($subscription);

        return redirect()->route('admin.subscriptions.index')
            ->with('status', "Ended: {$subscription->user->email}. The customer got a mail.");
    }

    public function keep(Subscription $subscription, SubscriptionCheck $check): RedirectResponse
    {
        $check->keep($subscription);

        return redirect()->route('admin.subscriptions.index')
            ->with('status', "Kept: {$subscription->user->email} has access until {$subscription->fresh()->ends_on->format('j F Y')}.");
    }
}
