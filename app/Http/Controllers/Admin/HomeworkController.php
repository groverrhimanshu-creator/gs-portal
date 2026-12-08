<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\User;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    public function index(Request $request)
    {
        $items = Homework::with(['student', 'teacher'])
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', $request->integer('student_id')))
            ->when(in_array($request->input('status'), ['assigned', 'submitted', 'reviewed'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.homework.index', [
            'items' => $items,
            'students' => User::where('role', 'student')->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
