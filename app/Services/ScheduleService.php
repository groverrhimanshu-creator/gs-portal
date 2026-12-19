<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Support\Carbon;

class ScheduleService
{
    public function __construct(private MeetService $meet) {}

    /**
     * Check a proposed class. Returns a list of plain-English problems (empty = fine).
     *
     * @param array<int,array{student:int,teacher:int,start:Carbon,end:Carbon}> $alsoInBatch other rows of the same upload
     */
    public function problems(User $student, User $teacher, Carbon $start, int $minutes, bool $override = false, ?int $ignoreId = null, array $alsoInBatch = []): array
    {
        $errors = [];
        $end = $start->copy()->addMinutes($minutes);

        if (!$student->isStudent() || !$student->is_active) $errors[] = 'Student account is not active.';
        if (!$teacher->isTeacher() || !$teacher->is_active) $errors[] = 'Teacher account is not active.';

        if (!$override && $start->lt(now()->addHours(ClassSession::LOCK_HOURS))) {
            $errors[] = 'Starts in less than ' . ClassSession::LOCK_HOURS . ' hours (tick "override" to allow).';
        }
        if ($start->lt(now()->subDay())) {
            $errors[] = 'Date is in the past.';
        }

        // starts_at is compared in UTC
        $startUtc = $start->copy()->utc();
        $endUtc = $end->copy()->utc();
        $overlap = fn ($col, $id) => ClassSession::where($col, $id)
            ->where('status', '!=', 'cancelled')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('starts_at', '<', $endUtc->toDateTimeString())
            ->whereRaw('DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > ?', [$startUtc->toDateTimeString()])
            ->exists();

        if ($overlap('teacher_id', $teacher->id)) $errors[] = $teacher->name . ' already has a class at this time.';
        if ($overlap('student_id', $student->id)) $errors[] = $student->name . ' already has a class at this time.';

        foreach ($alsoInBatch as $o) {
            if ($o['start']->lt($end) && $o['end']->gt($start)) {
                if ($o['teacher'] === $teacher->id) $errors[] = 'Teacher clashes with another row in this file.';
                if ($o['student'] === $student->id) $errors[] = 'Student clashes with another row in this file.';
            }
        }

        return array_values(array_unique($errors));
    }

    public function create(User $student, User $teacher, string $subject, Carbon $start, int $minutes, ?int $by): ClassSession
    {
        $class = ClassSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'subject' => $subject,
            'starts_at' => $start->copy()->utc(),
            'duration_minutes' => $minutes,
            'status' => 'scheduled',
            'created_by' => $by,
        ]);

        $room = $this->meet->create($class);
        $class->update(['meet_link' => $room['link'], 'calendar_event_id' => $room['event_id']]);

        return $class;
    }

    /** Move a class to a new time/teacher. The old Google event is removed and a fresh Meet room is made. */
    public function reschedule(ClassSession $class, User $teacher, string $subject, Carbon $start, int $minutes): ClassSession
    {
        $this->meet->cancel($class); // uses the old calendar_event_id, so it must run first

        // Only a new time or a new teacher counts as "rescheduled" (a subject or length edit does not).
        $moved = !$class->starts_at->equalTo($start->copy()->utc()) || $class->teacher_id !== $teacher->id;

        $class->update([
            'teacher_id' => $teacher->id,
            'subject' => $subject,
            'starts_at' => $start->copy()->utc(),
            'duration_minutes' => $minutes,
            'calendar_event_id' => null,
            'meet_link' => null,
        ] + ($moved ? [
            'reschedule_count' => (int) $class->reschedule_count + 1,
            'rescheduled_at' => now(),
            'original_starts_at' => $class->original_starts_at ?: $class->starts_at,
        ] : []));
        // Reminders must go out again for the new time.
        $class->forceFill(['reminder_24h_sent_at' => null, 'reminder_1h_sent_at' => null, 'no_show_alerted_at' => null])->save();

        $room = $this->meet->create($class->fresh());
        $class->update(['meet_link' => $room['link'], 'calendar_event_id' => $room['event_id']]);

        return $class->fresh();
    }

    public function cancel(ClassSession $class): void
    {
        $this->meet->cancel($class);
        $class->update(['status' => 'cancelled']);
    }

    /** Marks a class done and deducts one class from the student. Safe to call twice. */
    public function complete(ClassSession $class, User $by, BalanceService $balance): bool
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($class, $by, $balance) {
            $c = ClassSession::whereKey($class->id)->lockForUpdate()->first();
            if (!$c || $c->status !== 'scheduled') {
                return false;
            }
            $c->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => $by->id]);
            $balance->adjust($c->student, -1, 'class_completed', $c->subject . ' on ' . $c->starts_at->format('d M Y'), $by->id);

            return true;
        });
    }
}
