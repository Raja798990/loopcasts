<?php

namespace App\Support;

use App\Mail\RemovalApprovalNeeded;
use App\Mail\SubscriptionEnded;
use App\Mail\SubscriptionEndingSoon;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The daily subscription check (runs every morning, see routes/console.php).
 *
 * 1. Ends within 7 days      → reminder mail to the customer with a renew link (once).
 * 2. Ended without a renewal → NOT removed automatically: status "pending_removal" and one mail
 *    to staff asking for a decision. The customer keeps access until a person decides.
 * 3. Staff approve           → status "expired" + mail to the customer that it has ended.
 *    Staff keep              → 14 extra days, the check starts again from there.
 */
class SubscriptionCheck
{
    public const REMINDER_DAYS = 7;

    public const EXTRA_DAYS = 14;

    public const SUBSCRIPTION_PRODUCTS = ['monthly', 'yearly', 'team'];

    /** @return array{reminders: int, renewed: int, waiting_for_approval: int} */
    public function run(): array
    {
        $summary = ['reminders' => 0, 'renewed' => 0, 'waiting_for_approval' => 0];
        $today = now()->startOfDay();

        $endingSoon = Subscription::with(['user', 'product'])
            ->where('status', 'active')
            ->whereNull('reminder_sent_at')
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '>=', $today)
            ->whereDate('ends_on', '<=', $today->copy()->addDays(self::REMINDER_DAYS))
            ->get();

        foreach ($endingSoon as $subscription) {
            if ($this->isRenewed($subscription)) {
                continue;
            }
            Mail::to($subscription->user)->send(new SubscriptionEndingSoon($subscription));
            $subscription->forceFill(['reminder_sent_at' => now()])->save();
            $summary['reminders']++;
        }

        $ended = Subscription::with(['user', 'product'])
            ->where('status', 'active')
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '<', $today)
            ->get();

        $waiting = new Collection;

        foreach ($ended as $subscription) {
            if ($this->isRenewed($subscription)) {
                // A newer subscription takes over: nothing to decide, nobody to bother.
                $subscription->forceFill(['status' => 'expired'])->save();
                $summary['renewed']++;

                continue;
            }

            $subscription->forceFill([
                'status' => 'pending_removal',
                'removal_requested_at' => now(),
                'removal_reason' => $this->renewalFailed($subscription) ? 'payment_failed' : 'not_renewed',
            ])->save();
            $waiting->push($subscription);
            $summary['waiting_for_approval']++;
        }

        if ($waiting->isNotEmpty()) {
            $this->askStaff($waiting);
        }

        return $summary;
    }

    /** Staff said yes: the subscription ends now and the customer is told. */
    public function approve(Subscription $subscription): void
    {
        if (! $subscription->isPendingRemoval()) {
            return;
        }

        $subscription->forceFill(['status' => 'expired', 'ended_notice_sent_at' => now()])->save();
        Mail::to($subscription->user)->send(new SubscriptionEnded($subscription->load(['user', 'product'])));
    }

    /** Staff said no: 14 more days, and the normal reminder and check follow from there. */
    public function keep(Subscription $subscription): void
    {
        if (! $subscription->isPendingRemoval()) {
            return;
        }

        $subscription->forceFill([
            'status' => 'active',
            'ends_on' => now()->startOfDay()->addDays(self::EXTRA_DAYS)->toDateString(),
            'reminder_sent_at' => null,
            'removal_requested_at' => null,
            'removal_reason' => null,
        ])->save();
    }

    /** Another subscription of the same customer that runs longer. */
    private function isRenewed(Subscription $subscription): bool
    {
        return Subscription::where('user_id', $subscription->user_id)
            ->whereKeyNot($subscription->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>', $subscription->ends_on))
            ->exists();
    }

    /** The last subscription order since this one started did not go through. */
    private function renewalFailed(Subscription $subscription): bool
    {
        $last = Order::where('user_id', $subscription->user_id)
            ->whereHas('product', fn ($q) => $q->whereIn('code', self::SUBSCRIPTION_PRODUCTS))
            ->whereDate('ordered_on', '>=', $subscription->starts_on)
            ->latest('id')
            ->first();

        return $last !== null && in_array($last->status, ['failed', 'cancelled'], true);
    }

    private function askStaff(Collection $waiting): void
    {
        $staff = User::where('is_admin', true)->get();

        if ($staff->isEmpty()) {
            Log::warning('Subscriptions are waiting for approval, but there is no staff account to ask.', ['count' => $waiting->count()]);

            return;
        }

        Mail::to($staff)->send(new RemovalApprovalNeeded($waiting));
    }
}
