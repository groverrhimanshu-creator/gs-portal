<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PaymentReminderMail extends Mailable
{
    public function __construct(public User $student)
    {
    }

    public function envelope(): Envelope
    {
        $left = $this->student->classes_balance;

        return new Envelope(subject: $left <= 0 ? 'Your classes have run out: please renew' : "Only {$left} " . str('class')->plural($left) . ' left');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-reminder');
    }
}
