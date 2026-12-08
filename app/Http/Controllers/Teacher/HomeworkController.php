<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Homework;
use App\Models\User;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    /** Students this teacher teaches: assigned to them, or booked in a class with them. */
    private function myStudents(User $teacher)
    {
        return User::where('role', 'student')->where('is_active', true)
            ->where(function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id)
                  ->orWhereIn('id', ClassSession::where('teacher_id', $teacher->id)->select('student_id'));
            })->orderBy('name');
    }

    public function index(Request $request)
    {
        $status = $request->input('status');
        $items = Homework::with('student')
            ->where('teacher_id', $request->user()->id)
            ->when(in_array($status, ['assigned', 'submitted', 'reviewed'], true), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        return view('teacher.homework.index', [
            'items' => $items,
            'status' => $status,
            'waiting' => Homework::where('teacher_id', $request->user()->id)->where('status', 'submitted')->count(),
        ]);
    }

    public function create(Request $request)
    {
        return view('teacher.homework.create', ['students' => $this->myStudents($request->user())->get()]);
    }

    public function store(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'file' => array_merge(['nullable'], \App\Models\Homework::FILE_RULES),
        ]);

        $student = $this->myStudents($me)->whereKey($data['student_id'])->first();
        if (!$student) {
            return back()->withInput()->withErrors(['student_id' => 'Choose one of your students.']);
        }

        $path = $name = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('homework', 'local');
            $name = $request->file('file')->getClientOriginalName();
        }

        Homework::create([
            'student_id' => $student->id, 'teacher_id' => $me->id, 'type' => 'assigned',
            'title' => $data['title'], 'instructions' => $data['instructions'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'attachment_path' => $path, 'attachment_name' => $name, 'status' => 'assigned',
        ]);

        return redirect()->route('teacher.homework.index')->with('status', 'Homework sent to ' . $student->name . '.');
    }

    public function show(Request $request, Homework $homework)
    {
        abort_unless($homework->teacher_id === $request->user()->id, 403);

        return view('teacher.homework.show', ['hw' => $homework->load('student')]);
    }

    public function review(Request $request, Homework $homework)
    {
        abort_unless($homework->teacher_id === $request->user()->id, 403);
        $data = $request->validate(['feedback' => ['required', 'string', 'max:5000']]);

        if ($homework->status === 'assigned') {
            return back()->with('error', 'The student has not submitted this yet.');
        }
        $homework->update(['feedback' => $data['feedback'], 'status' => 'reviewed', 'reviewed_at' => now()]);

        return redirect()->route('teacher.homework.index')->with('status', 'Feedback saved for ' . $homework->student->name . '.');
    }
}
