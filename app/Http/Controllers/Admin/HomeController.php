<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $tz = $request->user()->timezone;
        $dayStart = now($tz)->startOfDay()->utc();
        $dayEnd = now($tz)->endOfDay()->utc();

        $today = ClassSession::with(['student', 'teacher'])
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->where('status', '!=', 'cancelled')
            ->orderBy('starts_at')->get();

        $lateToday = $today->filter(fn ($c) => $c->teacherLateMinutes() > 0);
        $noShows = $today->filter(fn ($c) => $c->isNoShow());
        // Classes that finished but nobody pressed "Mark completed" yet.
        $toComplete = ClassSession::with(['student', 'teacher'])
            ->where('status', 'scheduled')
            ->whereRaw('DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) < ?', [now()->utc()->toDateTimeString()])
            ->orderBy('starts_at')->limit(20)->get();

        return view('admin.dashboard', [
            'students' => User::where('role', 'student')->count(),
            'teachers' => User::where('role', 'teacher')->count(),
            'noClasses' => User::where('role', 'student')->where('is_active', true)->where('classes_balance', '<=', 0)->count(),
            'low' => User::where('role', 'student')->where('is_active', true)->whereBetween('classes_balance', [1, 2])->count(),
            'lowList' => User::where('role', 'student')->where('is_active', true)->where('classes_balance', '<=', 2)->orderBy('classes_balance')->limit(10)->get(),
            'today' => $today,
            'lateToday' => $lateToday,
            'noShows' => $noShows,
            'toComplete' => $toComplete,
        ]);
    }
}
