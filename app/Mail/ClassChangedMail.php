<?php

namespace App\Mail;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ClassChangedMail extends Mailable
{
    /** @param string $kind "rescheduled" or "cancelled" */
    public function __construct(public ClassSession $class, public User $to, public string $kind)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Class {$this->kind}: {$this->class->subject}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.class-changed', with: [
            'when' => $this->class->startsFor($this->to),
            'tz' => str_replace('_', ' ', $this->to->timezone),
            'other' => $this->to->isStudent() ? $this->class->teacher : $this->class->student,
        ]);
    }
}
