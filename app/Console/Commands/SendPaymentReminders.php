<?php

namespace App\Console\Commands;

use App\Mail\PaymentReminderMail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendPaymentReminders extends Command
{
    protected $signature = 'payments:send-reminders';
    protected $description = 'Email students at 2 or fewer classes left (once), then daily at 0 classes until they pay';

    public function handle(): int
    {
        $sent = 0;

        User::where('role', 'student')->where('is_active', true)->each(function (User $s) use (&$sent) {
            // Paid up again: forget the old reminder so the next drop to 2 sends a fresh one.
            if ($s->classes_balance > 2) {
                if ($s->payment_reminder_at) {
                    $s->forceFill(['payment_reminder_at' => null])->save();
                }
                return;
            }

            $last = $s->payment_reminder_at ? Carbon::parse($s->payment_reminder_at) : null;
            $due = $s->classes_balance <= 0
                ? (!$last || $last->lt(now()->subHours(23)))   // daily at zero
                : !$last;                                       // once at 1-2 left

            if (!$due) {
                return;
            }
            if (blank($s->email)) {
                return; // no email on file; the in-portal payment popup still shows
            }
            try {
                Mail::to($s->email)->send(new PaymentReminderMail($s));
                $s->forceFill(['payment_reminder_at' => now()])->save();
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        });

        $this->info("Payment reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
