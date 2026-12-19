<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\BalanceService;
use App\Support\PeopleSheet;
use Illuminate\Console\Command;

class TestUsers extends Command
{
    protected $signature = 'portal:test-users
        {--password= : Use this password instead of a random one}
        {--remove : Delete the test teacher and student and everything linked to them}';

    protected $description = 'Create (or remove) a linked test teacher and test student with sample classes, for client testing.';

    private const TEACHER = 'test.teacher';
    private const STUDENT = 'test.student';

    public function handle(BalanceService $balance): int
    {
        if ($this->option('remove')) {
            // Classes, homework, payments and balance history are removed with the users (cascade).
            $n = User::whereIn('username', [self::TEACHER, self::STUDENT])->delete();
            $this->info("Removed {$n} test account(s) and their classes, homework and payments.");
            return self::SUCCESS;
        }

        $password = $this->option('password') ?: PeopleSheet::tempPassword(10);

        $teacher = User::updateOrCreate(['username' => self::TEACHER], [
            'name' => 'Test Teacher', 'role' => User::ROLE_TEACHER, 'password' => $password,
            'must_change_password' => false, 'timezone' => 'Asia/Kolkata', 'country' => 'IN',
            'subjects' => 'Maths, English', 'email_verified_at' => now(), 'is_active' => true,
        ]);

        $student = User::updateOrCreate(['username' => self::STUDENT], [
            'name' => 'Test Student', 'role' => User::ROLE_STUDENT, 'password' => $password,
            'must_change_password' => false, 'timezone' => 'America/Toronto', 'country' => 'CA', 'grade' => 'Grade 7',
            'currency' => 'CAD', 'price_per_class' => 10, 'teacher_id' => $teacher->id,
            'email_verified_at' => now(), 'is_active' => true,
        ]);

        if (!$student->balanceEntries()->exists()) {
            $balance->adjust($student, 5, 'opening', 'Opening classes (test account)', null);
        }

        if (!ClassSession::where('student_id', $student->id)->exists()) {
            $link = config('services.meet.fallback_url') ?: 'https://meet.google.com/';
            foreach ([
                ['Maths (test): starts in 15 minutes, try Join', now()->addMinutes(15), 'scheduled'],
                ['English (test): tomorrow', now()->addDay()->setTime(10, 0), 'scheduled'],
                ['Maths (test): done yesterday, add a recording link', now()->subDay()->setTime(10, 0), 'completed'],
            ] as [$subject, $at, $status]) {
                ClassSession::create([
                    'student_id' => $student->id, 'teacher_id' => $teacher->id, 'subject' => $subject,
                    'starts_at' => $at->copy()->utc(), 'duration_minutes' => 60, 'status' => $status,
                    'meet_link' => $link, 'completed_at' => $status === 'completed' ? $at->copy()->addHour() : null,
                ]);
            }
        }

        $this->table(['Role', 'Login ID', 'Password'], [
            ['Teacher', self::TEACHER, $password],
            ['Student', self::STUDENT, $password],
        ]);
        $this->warn('Open each in its own browser (or a private window) so you can test both sides at once.');
        $this->line('Remove later with: php artisan portal:test-users --remove');

        return self::SUCCESS;
    }
}
