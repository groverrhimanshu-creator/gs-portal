<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Homework;
use Illuminate\Http\Request;

class PerformanceController extends Controller
{
    public function __invoke(Request $request)
    {
        $me = $request->user();
        $monthStart = now($me->timezone)->startOfMonth()->utc();

        $classes = ClassSession::with('student')
            ->where('teacher_id', $me->id)->where('status', '!=', 'cancelled')
            ->where('starts_at', '>=', $monthStart)->where('starts_at', '<=', now())
            ->orderByDesc('starts_at')->get();

        $joined = $classes->whereNotNull('teacher_joined_at');
        $late = $classes->filter(fn ($c) => $c->teacherLateMinutes() > 0);

        return view('teacher.performance', [
            'classes' => $classes,
            'completed' => $classes->where('status', 'completed')->count(),
            'late' => $late->values(),
            'onTimeRate' => $joined->count() ? round(($joined->count() - $late->count()) / $joined->count() * 100) : null,
            'toReview' => Homework::where('teacher_id', $me->id)->where('status', 'submitted')->count(),
            'reviewed' => Homework::where('teacher_id', $me->id)->where('status', 'reviewed')->where('reviewed_at', '>=', $monthStart)->count(),
        ]);
    }
}
