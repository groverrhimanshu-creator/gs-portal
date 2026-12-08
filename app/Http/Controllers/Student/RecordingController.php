<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use Illuminate\Http\Request;

class RecordingController extends Controller
{
    public function index(Request $request)
    {
        return view('student.recordings', [
            'classes' => ClassSession::with('teacher')
                ->where('student_id', $request->user()->id)
                ->where('status', 'completed')
                ->orderByDesc('starts_at')->paginate(20),
        ]);
    }
}
