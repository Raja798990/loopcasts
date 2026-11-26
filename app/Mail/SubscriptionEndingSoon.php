<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A week before the end: one reminder with a renew link. */
class SubscriptionEndingSoon extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your LoopCasts subscription ends on '.$this->subscription->ends_on->format('j F Y'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.subscription-ending-soon');
    }
}
