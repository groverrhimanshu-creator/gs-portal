<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Services\BalanceService;
use App\Services\ScheduleService;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $base = ClassSession::with('student')->where('teacher_id', $me->id)->where('status', '!=', 'cancelled');

        $today = (clone $base)->whereBetween('starts_at', [now($me->timezone)->startOfDay()->utc(), now($me->timezone)->endOfDay()->utc()])->orderBy('starts_at')->get();
        $upcoming = (clone $base)->where('starts_at', '>', now($me->timezone)->endOfDay()->utc())->where('starts_at', '<', now()->addDays(14))->orderBy('starts_at')->get();

        $completed = ClassSession::with(['student', 'feedback'])->where('teacher_id', $me->id)->where('status', 'completed')->latest('starts_at')->limit(10)->get();

        return view('teacher.dashboard', [
            'completed' => $completed,
            'pendingFeedback' => $completed->filter(fn ($c) => !$c->feedback->contains('user_id', $me->id))->count(),
            'today' => $today,
            'upcoming' => $upcoming,
            'lateCount' => $today->filter(fn ($c) => $c->teacherLateMinutes() > 0)->count(),
            'onTimeCount' => $today->filter(fn ($c) => $c->teacher_joined_at && $c->teacherLateMinutes() === 0)->count(),
        ]);
    }

    public function join(Request $request, ClassSession $class)
    {
        abort_unless($class->teacher_id === $request->user()->id, 403);

        if (!$class->isJoinable()) {
            return back()->with('error', 'The Join button opens ' . ClassSession::EARLY_JOIN_MINUTES . ' minutes before the class starts.');
        }
        if (!$class->meet_link) {
            return back()->with('error', 'No meeting link yet. Please tell the coordinator.');
        }
        if (!$class->teacher_joined_at) {
            $class->update(['teacher_joined_at' => now()]); // logged once: first click counts
        }

        return redirect()->away($class->meet_link);
    }

    public function complete(Request $request, ClassSession $class, ScheduleService $schedule, BalanceService $balance)
    {
        abort_unless($class->teacher_id === $request->user()->id, 403);

        if (now()->lt($class->starts_at)) {
            return back()->with('error', 'You can mark a class completed once it has started.');
        }
        $done = $schedule->complete($class, $request->user(), $balance);

        return back()->with($done ? 'status' : 'error', $done ? 'Class marked completed.' : 'This class was already completed or cancelled.');
    }

    public function recording(Request $request, ClassSession $class)
    {
        abort_unless($class->teacher_id === $request->user()->id, 403);
        $data = $request->validate(['recording_url' => ['nullable', 'url', 'max:500']]);
        $class->update(['recording_url' => $data['recording_url'] ?? null]);

        return back()->with('status', $class->recording_url ? 'Recording link saved. The student can see it now.' : 'Recording link removed.');
    }
}
