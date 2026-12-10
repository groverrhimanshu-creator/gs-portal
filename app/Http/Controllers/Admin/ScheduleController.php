<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    public function index(Request $request)
    {
        $tz = $request->user()->timezone;
        $from = Carbon::parse($request->input('from', now($tz)->toDateString()), $tz)->startOfDay();
        $days = in_array((int) $request->input('days'), [1, 7, 30], true) ? (int) $request->input('days') : 7;
        $to = $from->copy()->addDays($days);

        $classes = ClassSession::with(['student', 'teacher'])
            ->where('starts_at', '>=', $from->copy()->utc())
            ->where('starts_at', '<', $to->copy()->utc())
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->integer('teacher_id')))
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', $request->integer('student_id')))
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (ClassSession $c) => $c->startsFor($request->user())->toDateString());

        return view('admin.schedule.index', [
            'grouped' => $classes,
            'from' => $from,
            'days' => $days,
            'teachers' => User::where('role', 'teacher')->orderBy('name')->get(['id', 'name']),
            'students' => User::where('role', 'student')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.schedule.create', [
            'students' => User::where('role', 'student')->where('is_active', true)->orderBy('name')->get(),
            'teachers' => User::where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(),
            'selectedStudent' => $request->integer('student_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:100'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'in:30,45,60,90,120'],
            'tz_mode' => ['required', 'in:admin,student'],
            'repeat' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $student = User::findOrFail($data['student_id']);
        $teacher = User::findOrFail($data['teacher_id']);
        $tz = $data['tz_mode'] === 'student' ? $student->timezone : $request->user()->timezone;
        $override = $request->boolean('override');
        $repeat = (int) ($data['repeat'] ?? 1);

        $starts = [];
        for ($i = 0; $i < $repeat; $i++) {
            $starts[] = Carbon::createFromFormat('Y-m-d H:i', $data['date'] . ' ' . $data['time'], $tz)->addWeeks($i);
        }

        // Check every date first so we never save half a series.
        $problems = [];
        foreach ($starts as $i => $start) {
            foreach ($this->schedule->problems($student, $teacher, $start, (int) $data['duration'], $override) as $p) {
                $problems[] = $start->copy()->timezone($request->user()->timezone)->format('D d M, H:i') . ': ' . $p;
            }
        }
        if ($problems) {
            return back()->withInput()->withErrors(['schedule' => $problems]);
        }

        foreach ($starts as $start) {
            $this->schedule->create($student, $teacher, $data['subject'], $start, (int) $data['duration'], $request->user()->id);
        }

        return redirect()->route('admin.schedule.index', ['from' => $starts[0]->copy()->timezone($request->user()->timezone)->toDateString()])
            ->with('status', count($starts) . ' ' . str('class')->plural(count($starts)) . ' scheduled for ' . $student->name . '.');
    }

    public function edit(Request $request, ClassSession $class)
    {
        if (!$class->isScheduled() || $class->teacher_joined_at || $class->student_joined_at) {
            return redirect()->route('admin.schedule.index')->with('error', 'Only classes that have not started can be changed.');
        }

        return view('admin.schedule.edit', [
            'class' => $class->load(['student', 'teacher']),
            'teachers' => User::where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ClassSession $class)
    {
        if (!$class->isScheduled() || $class->teacher_joined_at || $class->student_joined_at) {
            return redirect()->route('admin.schedule.index')->with('error', 'Only classes that have not started can be changed.');
        }
        $data = $request->validate([
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:100'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'in:30,45,60,90,120'],
            'tz_mode' => ['required', 'in:admin,student'],
        ]);

        $teacher = User::findOrFail($data['teacher_id']);
        $student = $class->student;
        $tz = $data['tz_mode'] === 'student' ? $student->timezone : $request->user()->timezone;
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['date'] . ' ' . $data['time'], $tz);
        $override = $request->boolean('override');

        $problems = $this->schedule->problems($student, $teacher, $start, (int) $data['duration'], $override, $class->id);
        if ($class->isLocked() && !$override) {
            $problems[] = 'This class starts in under ' . ClassSession::LOCK_HOURS . ' hours, so it is locked (tick "override" to change it).';
        }
        if ($problems) {
            return back()->withInput()->withErrors(['schedule' => array_values(array_unique($problems))]);
        }

        $oldTeacher = $class->teacher;
        $updated = $this->schedule->reschedule($class, $teacher, $data['subject'], $start, (int) $data['duration']);

        // Tell everyone involved (a mail problem never blocks the change).
        foreach ([$student->id => $student, $teacher->id => $teacher, $oldTeacher->id => $oldTeacher] as $person) { // keyed by id, so nobody gets two emails
            if (blank($person->email)) {
                continue;
            }
            try {
                Mail::to($person->email)->send(new \App\Mail\ClassChangedMail($updated, $person, 'rescheduled'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('admin.schedule.index', ['from' => $start->copy()->timezone($request->user()->timezone)->toDateString()])
            ->with('status', 'Class updated. ' . $student->name . ' and the teacher were notified.');
    }

    public function cancel(Request $request, ClassSession $class)
    {
        abort_unless($class->isScheduled(), 404);

        if ($class->isLocked() && !$request->boolean('override')) {
            return back()->with('error', 'This class starts in under ' . ClassSession::LOCK_HOURS . ' hours. Use "Cancel anyway" to override.');
        }
        $this->schedule->cancel($class);

        foreach ([$class->student, $class->teacher] as $person) {
            if (blank($person->email)) {
                continue;
            }
            try {
                Mail::to($person->email)->send(new \App\Mail\ClassChangedMail($class, $person, 'cancelled'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('status', 'Class cancelled. No class was deducted.');
    }

    public function complete(Request $request, ClassSession $class, BalanceService $balance)
    {
        $done = $this->schedule->complete($class, $request->user(), $balance);

        return back()->with($done ? 'status' : 'error', $done ? '1 class deducted from ' . $class->student->name . '.' : 'This class was already completed or cancelled.');
    }

    public function recording(Request $request, ClassSession $class)
    {
        $data = $request->validate(['recording_url' => ['nullable', 'url', 'max:500']]);
        $class->update(['recording_url' => $data['recording_url'] ?? null]);

        return back()->with('status', $class->recording_url ? 'Recording link saved. The student can see it now.' : 'Recording link removed.');
    }
}
