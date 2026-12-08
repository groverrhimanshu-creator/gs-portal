<?php

namespace Database\Seeders;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Local testing only: php artisan db:seed --class=DemoClassSeeder */
class DemoClassSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'aarav@example.com')->first();
        $teacher = User::where('email', 'priya@example.com')->first();
        if (!$student || !$teacher) {
            $this->command?->warn('Demo student/teacher not found. Run php artisan migrate:fresh --seed first.');
            return;
        }

        $link = config('services.meet.fallback_url') ?: 'https://meet.google.com/';
        $rows = [
            ['subject' => 'Maths: starts in 5 min (test Join now)', 'at' => now()->addMinutes(5)],
            ['subject' => 'Science: started 20 min ago (no-show alert)', 'at' => now()->subMinutes(20)],
            ['subject' => 'English', 'at' => now()->addDay()->setTime(12, 30)],
            ['subject' => 'Maths', 'at' => now()->addDays(2)->setTime(12, 30)],
        ];
        foreach ($rows as $r) {
            ClassSession::create([
                'student_id' => $student->id, 'teacher_id' => $teacher->id,
                'subject' => $r['subject'], 'starts_at' => $r['at']->copy()->utc(),
                'duration_minutes' => 60, 'status' => 'scheduled', 'meet_link' => $link,
            ]);
        }
        $this->command?->info('4 demo classes added for Aarav and Priya.');
    }
}
