<?php

namespace App\Mail;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NoShowAlertMail extends Mailable
{
    public function __construct(public ClassSession $class, public User $admin)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Teacher has not joined: ' . $this->class->teacher->name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.no-show', with: [
            'when' => $this->class->startsFor($this->admin),
            'tz' => str_replace('_', ' ', $this->admin->timezone),
        ]);
    }
}
