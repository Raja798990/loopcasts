<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** To staff: these subscriptions ended without renewal; nothing is removed until someone decides. */
class RemovalApprovalNeeded extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Collection $subscriptions) {}

    public function envelope(): Envelope
    {
        $count = $this->subscriptions->count();

        return new Envelope(subject: "Approval needed: {$count} ".str('subscription')->plural($count).' ended without renewal');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.removal-approval-needed');
    }
}
