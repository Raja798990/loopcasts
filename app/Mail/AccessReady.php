<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent the moment a payment is confirmed: no more waiting until Friday for a login. */
class AccessReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your LoopCasts access is ready (invoice '.$this->order->invoice_nr.')');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.access-ready');
    }
}
