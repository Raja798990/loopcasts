<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Status: active, pending_removal (ended or renewal failed, a person still has to decide),
 * expired or cancelled. See App\Support\SubscriptionCheck for the daily check.
 */
#[Fillable(['user_id', 'product_id', 'starts_on', 'ends_on', 'status'])]
class Subscription extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'reminder_sent_at' => 'datetime',
            'removal_requested_at' => 'datetime',
            'ended_notice_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isPendingRemoval(): bool
    {
        return $this->status === 'pending_removal';
    }

    /** Human wording for the admin page and the mails. */
    public function removalReasonLabel(): ?string
    {
        return match ($this->removal_reason) {
            'payment_failed' => 'renewal payment failed',
            'not_renewed' => 'ended, not renewed',
            default => null,
        };
    }
}
