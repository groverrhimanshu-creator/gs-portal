<?php

namespace App\Mail;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ClassReminderMail extends Mailable
{
    /** @param string $soon "in 24 hours" or "in 1 hour" */
    public function __construct(public ClassSession $class, public User $to, public string $soon)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Reminder: {$this->class->subject} class {$this->soon}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.class-reminder', with: [
            'when' => $this->class->startsFor($this->to),
            'tz' => str_replace('_', ' ', $this->to->timezone),
            'isStudent' => $this->to->isStudent(),
            'other' => $this->to->isStudent() ? $this->class->teacher : $this->class->student,
        ]);
    }
}
