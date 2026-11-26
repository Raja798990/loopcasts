<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Fallback when the n8n support flow is not reachable: the question goes straight to the support mailbox. */
class SupportQuestion extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $question) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->question['from'], $this->question['name'] ?? null)],
            subject: '[Website] '.$this->question['subject'],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.support-question');
    }
}
