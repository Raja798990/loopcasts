<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

#[Fillable(['email', 'first_name', 'source', 'subscribed_at', 'confirmed_at', 'unsubscribed_at', 'unsubscribe_reason'])]
class NewsletterSubscriber extends Model
{
    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /** Receives the newsletter: confirmed and not unsubscribed. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    public function isActive(): bool
    {
        return $this->confirmed_at !== null && $this->unsubscribed_at === null;
    }

    /**
     * Signed link for every newsletter: changing the id or the signature makes it invalid,
     * so nobody can unsubscribe someone else by guessing numbers. It does not expire.
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $this->id]);
    }

    /** Confirmation link in the welcome mail, valid for 7 days. */
    public function confirmUrl(): string
    {
        return URL::temporarySignedRoute('newsletter.confirm', now()->addDays(7), ['subscriber' => $this->id]);
    }

    public function unsubscribe(string $reason): bool
    {
        if ($this->unsubscribed_at !== null) {
            return false;
        }

        $this->forceFill(['unsubscribed_at' => now(), 'unsubscribe_reason' => $reason])->save();

        return true;
    }
}
