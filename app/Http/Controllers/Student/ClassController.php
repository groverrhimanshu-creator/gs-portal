<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $upcoming = ClassSession::with('teacher')
            ->where('student_id', $me->id)
            ->where('status', 'scheduled')
            ->whereRaw('DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > ?', [now()->utc()->toDateTimeString()])
            ->orderBy('starts_at')->limit(20)->get();

        // Classes finished in the last 14 days that this student has not rated yet
        $toRate = ClassSession::with('teacher')
            ->where('student_id', $me->id)
            ->where('status', 'completed')
            ->where('completed_at', '>=', now()->subDays(14))
            ->whereDoesntHave('feedback', fn ($q) => $q->where('user_id', $me->id))
            ->latest('starts_at')->limit(5)->get();

        return view('student.dashboard', ['upcoming' => $upcoming, 'toRate' => $toRate]);
    }

    public function join(Request $request, ClassSession $class)
    {
        $me = $request->user();
        abort_unless($class->student_id === $me->id, 403);

        // Out of classes: everything else works, only joining is paused.
        if (!$me->canJoinClasses()) {
            return back()->with('error', 'You have no classes left. Please renew to join. Everything else still works.');
        }
        if (!$class->isJoinable()) {
            return back()->with('error', 'The Join button opens ' . ClassSession::EARLY_JOIN_MINUTES . ' minutes before the class starts.');
        }
        if (!$class->meet_link) {
            return back()->with('error', 'No meeting link yet. Please contact your coordinator.');
        }
        if (!$class->student_joined_at) {
            $class->update(['student_joined_at' => now()]);
        }

        return redirect()->away($class->meet_link);
    }
}
