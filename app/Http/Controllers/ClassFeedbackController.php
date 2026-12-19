<?php

namespace App\Http\Controllers;

use App\Models\ClassFeedback;
use App\Models\ClassSession;
use Illuminate\Http\Request;

/** Rating and comment after a class. Used by both the student and the teacher routes. */
class ClassFeedbackController extends Controller
{
    public function store(Request $request, ClassSession $class)
    {
        $me = $request->user();
        $mine = ($me->role === 'student' && $class->student_id === $me->id)
            || ($me->role === 'teacher' && $class->teacher_id === $me->id);
        abort_unless($mine, 403);

        if ($class->status !== 'completed') {
            return back()->with('error', 'Feedback opens once the class is marked completed.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        ClassFeedback::updateOrCreate(
            ['class_session_id' => $class->id, 'user_id' => $me->id],
            ['role' => $me->role, 'rating' => $data['rating'], 'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null],
        );

        return back()->with('status', 'Thank you. Your feedback was saved.');
    }
}
