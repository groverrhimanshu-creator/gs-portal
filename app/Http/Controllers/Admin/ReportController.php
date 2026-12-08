<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceEntry;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /** @return array{0:Carbon,1:Carbon} start and end of the chosen period, in the coordinator's time zone */
    private function range(Request $request): array
    {
        $tz = $request->user()->timezone;
        $from = Carbon::parse($request->input('from', now($tz)->subDays(29)->toDateString()), $tz)->startOfDay();
        $to = Carbon::parse($request->input('to', now($tz)->toDateString()), $tz)->endOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 365) {
            $from = $to->copy()->subDays(365)->startOfDay();
        }

        return [$from, $to];
    }

    private function classesIn(Carbon $from, Carbon $to)
    {
        return ClassSession::with(['student', 'teacher'])
            ->whereBetween('starts_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->orderBy('starts_at')->get();
    }

    public function index(Request $request)
    {
        $me = $request->user();
        [$from, $to] = $this->range($request);
        $classes = $this->classesIn($from, $to);
        $live = $classes->where('status', '!=', 'cancelled');

        // One bar per day, including days with no classes.
        $byDay = $live->groupBy(fn (ClassSession $c) => $c->startsFor($me)->toDateString());
        $daily = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $key = $d->toDateString();
            $g = $byDay->get($key, collect());
            $daily[] = ['date' => $d->copy(), 'total' => $g->count(), 'completed' => $g->where('status', 'completed')->count()];
        }

        $late = $live->filter(fn (ClassSession $c) => $c->teacherLateMinutes() > 0)->values();
        $noJoin = $live->filter(fn (ClassSession $c) => !$c->teacher_joined_at && $c->starts_at->lt(now()->subMinutes(ClassSession::NO_SHOW_MINUTES)))->values();

        $teachers = $live->groupBy('teacher_id')->map(function ($g) {
            $joined = $g->whereNotNull('teacher_joined_at');
            $lateN = $g->filter(fn ($c) => $c->teacherLateMinutes() > 0)->count();

            return [
                'name' => $g->first()->teacher->name,
                'classes' => $g->count(),
                'completed' => $g->where('status', 'completed')->count(),
                'late' => $lateN,
                'on_time_rate' => $joined->count() ? round(($joined->count() - $lateN) / $joined->count() * 100) : null,
            ];
        })->sortByDesc('classes')->values();

        $students = $classes->groupBy('student_id')->map(fn ($g) => [
            'name' => $g->first()->student->name,
            'scheduled' => $g->where('status', '!=', 'cancelled')->count(),
            'completed' => $g->where('status', 'completed')->count(),
            'cancelled' => $g->where('status', 'cancelled')->count(),
            'attended' => $g->whereNotNull('student_joined_at')->count(),
        ])->sortByDesc('scheduled')->values();

        $revenue = BalanceEntry::whereIn('reason', ['manual_payment', 'stripe'])
            ->whereBetween('created_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->selectRaw('currency, reason, SUM(amount) as total, COUNT(*) as n')
            ->groupBy('currency', 'reason')->get();

        return view('admin.reports.index', [
            'from' => $from, 'to' => $to,
            'daily' => $daily,
            'dailyMax' => max(1, collect($daily)->max('total')),
            'counts' => [
                'total' => $live->count(),
                'completed' => $live->where('status', 'completed')->count(),
                'cancelled' => $classes->where('status', 'cancelled')->count(),
                'late' => $late->count(),
                'noJoin' => $noJoin->count(),
            ],
            'late' => $late, 'noJoin' => $noJoin,
            'teachers' => $teachers, 'students' => $students, 'revenue' => $revenue,
            'low' => User::where('role', 'student')->where('is_active', true)->where('classes_balance', '<=', 2)->orderBy('classes_balance')->get(),
        ]);
    }

    public function export(Request $request)
    {
        $me = $request->user();
        [$from, $to] = $this->range($request);
        $rows = $this->classesIn($from, $to);

        return response()->streamDownload(function () use ($rows, $me) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel opens it with the right characters
            fputcsv($out, ['Date', 'Time', 'Student', 'Teacher', 'Subject', 'Minutes', 'Status', 'Teacher joined', 'Late (min)', 'Student joined', 'Recording']);
            foreach ($rows as $c) {
                $tz = $me->timezone;
                fputcsv($out, [
                    $c->startsFor($me)->format('Y-m-d'), $c->startsFor($me)->format('H:i'),
                    $c->student->name, $c->teacher->name, $c->subject, $c->duration_minutes, $c->status,
                    $c->teacher_joined_at?->timezone($tz)->format('H:i') ?? '',
                    $c->teacherLateMinutes() ?: '',
                    $c->student_joined_at?->timezone($tz)->format('H:i') ?? '',
                    $c->recording_url ?? '',
                ]);
            }
            fclose($out);
        }, 'classes-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
