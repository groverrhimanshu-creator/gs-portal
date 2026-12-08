<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CredentialsMail extends Mailable
{
    public function __construct(public User $user, public string $password)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your login for The Learning Solutions portal');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.credentials');
    }
}
