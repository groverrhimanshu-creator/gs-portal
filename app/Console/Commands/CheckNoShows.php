<?php

namespace App\Console\Commands;

use App\Mail\NoShowAlertMail;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class CheckNoShows extends Command
{
    protected $signature = 'classes:check-no-shows';
    protected $description = 'Email the coordinator when a teacher has not joined 15 minutes after the start';

    public function handle(): int
    {
        $admins = User::where('role', 'admin')->where('is_active', true)->get();
        $count = 0;

        $classes = ClassSession::with(['student', 'teacher'])
            ->where('status', 'scheduled')
            ->whereNull('teacher_joined_at')->whereNull('no_show_alerted_at')
            ->where('starts_at', '<=', now()->subMinutes(ClassSession::NO_SHOW_MINUTES))
            ->where('starts_at', '>', now()->subHours(3)) // do not alert about old classes
            ->get();

        foreach ($classes as $c) {
            try {
                foreach ($admins as $admin) {
                    Mail::to($admin->email)->send(new NoShowAlertMail($c, $admin));
                }
                $c->forceFill(['no_show_alerted_at' => now()])->save();
                $count++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->info("No-show alerts sent: {$count}");

        return self::SUCCESS;
    }
}
