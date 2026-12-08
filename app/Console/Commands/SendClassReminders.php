<?php

namespace App\Console\Commands;

use App\Mail\ClassReminderMail;
use App\Models\ClassSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendClassReminders extends Command
{
    protected $signature = 'classes:send-reminders';
    protected $description = 'Email students (and teachers) 24 hours and 1 hour before a class';

    public function handle(): int
    {
        $now = now();
        $sent = 0;

        // 24-hour reminder to the student. Classes created less than 2 hours ahead skip it.
        $day = ClassSession::with(['student', 'teacher'])
            ->where('status', 'scheduled')->whereNull('reminder_24h_sent_at')
            ->where('starts_at', '>', $now->copy()->addHours(2))->where('starts_at', '<=', $now->copy()->addHours(24))
            ->get();
        foreach ($day as $c) {
            if ($this->send($c, $c->student, 'in about 24 hours')) {
                $c->forceFill(['reminder_24h_sent_at' => now()])->save();
                $sent++;
            }
        }

        // 1-hour reminder to the student and the teacher.
        $hour = ClassSession::with(['student', 'teacher'])
            ->where('status', 'scheduled')->whereNull('reminder_1h_sent_at')
            ->where('starts_at', '>', $now)->where('starts_at', '<=', $now->copy()->addMinutes(65))
            ->get();
        foreach ($hour as $c) {
            $okStudent = $this->send($c, $c->student, 'in about 1 hour');
            $this->send($c, $c->teacher, 'in about 1 hour');
            if ($okStudent) {
                $c->forceFill(['reminder_1h_sent_at' => now(), 'reminder_24h_sent_at' => $c->reminder_24h_sent_at ?? now()])->save();
                $sent++;
            }
        }

        $this->info("Class reminders sent: {$sent}");

        return self::SUCCESS;
    }

    private function send(ClassSession $c, $person, string $soon): bool
    {
        if (!$person || !$person->is_active || !$person->email) {
            return true; // nothing to do, do not retry forever
        }
        try {
            Mail::to($person->email)->send(new ClassReminderMail($c, $person, $soon));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false; // try again on the next run
        }
    }
}
