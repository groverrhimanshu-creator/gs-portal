<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PaymentReceivedMail extends Mailable
{
    public function __construct(public User $student, public int $classes, public float $amount, public string $method)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payment received: ' . $this->classes . ' ' . str('class')->plural($this->classes) . ' added');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-received');
    }
}
