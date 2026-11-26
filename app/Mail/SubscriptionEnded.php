<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent once staff approved the removal: the subscription has ended, here is how to come back. */
class SubscriptionEnded extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your LoopCasts subscription has ended');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.subscription-ended');
    }
}
