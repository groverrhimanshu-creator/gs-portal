<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassFeedback;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $role = in_array($request->query('role'), ['student', 'teacher'], true) ? $request->query('role') : null;

        $list = ClassFeedback::with(['author', 'session.student', 'session.teacher'])
            ->when($role, fn ($q) => $q->where('role', $role))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        // Average of what students gave, per teacher
        $byTeacher = ClassFeedback::query()
            ->where('class_feedback.role', 'student')
            ->join('class_sessions', 'class_sessions.id', '=', 'class_feedback.class_session_id')
            ->join('users', 'users.id', '=', 'class_sessions.teacher_id')
            ->selectRaw('users.id as teacher_id, users.name as teacher_name, AVG(class_feedback.rating) as avg_rating, COUNT(*) as total')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('avg_rating')
            ->get();

        return view('admin.feedback', [
            'list' => $list,
            'role' => $role,
            'byTeacher' => $byTeacher,
            'avgStudents' => round((float) ClassFeedback::where('role', 'student')->avg('rating'), 1),
            'avgTeachers' => round((float) ClassFeedback::where('role', 'teacher')->avg('rating'), 1),
            'countStudents' => ClassFeedback::where('role', 'student')->count(),
            'countTeachers' => ClassFeedback::where('role', 'teacher')->count(),
        ]);
    }
}
