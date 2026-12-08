<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $all = Homework::with('teacher')->where('student_id', $me->id)->latest()->get();

        return view('student.homework.index', [
            'todo' => $all->where('type', 'assigned')->where('status', 'assigned'),
            'done' => $all->where('type', 'assigned')->whereIn('status', ['submitted', 'reviewed']),
            'school' => $all->where('type', 'school'),
        ]);
    }

    /** Hand in the answer to homework the teacher assigned. */
    public function submit(Request $request, Homework $homework)
    {
        abort_unless($homework->student_id === $request->user()->id && $homework->type === 'assigned', 403);

        if ($homework->status === 'reviewed') {
            return back()->with('error', 'This homework is already reviewed.');
        }
        $data = $request->validate([
            'file' => array_merge(['required'], Homework::FILE_RULES),
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $homework->update([
            'submission_path' => $request->file('file')->store('homework', 'local'),
            'submission_name' => $request->file('file')->getClientOriginalName(),
            'submission_note' => $data['note'] ?? null,
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        return back()->with('status', 'Homework submitted. Your teacher will review it.');
    }

    /** Upload the student's own school homework so the teacher can help. */
    public function school(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:2000'],
            'file' => array_merge(['required'], Homework::FILE_RULES),
        ]);

        Homework::create([
            'student_id' => $me->id,
            'teacher_id' => $me->teacher_id, // may be empty: the coordinator can still see it
            'type' => 'school',
            'title' => $data['title'],
            'instructions' => $data['note'] ?? null,
            'attachment_path' => $request->file('file')->store('homework', 'local'),
            'attachment_name' => $request->file('file')->getClientOriginalName(),
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        return back()->with('status', 'School homework uploaded.');
    }
}
