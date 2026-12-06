<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Double opt-in: only somebody who can read this mailbox can add the address to the list. */
class NewsletterConfirm extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public NewsletterSubscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Please confirm: LoopCasts weekly');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter-confirm');
    }
}
