<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PeopleImporter;
use Illuminate\Http\Request;

/** Head coordinator: create many student / teacher logins from an Excel or CSV list. */
class PeopleImportController extends Controller
{
    public function __construct(private PeopleImporter $importer) {}

    public function form(Request $request)
    {
        return view('admin.people.import', [
            'role' => $request->query('role') === 'teacher' ? 'teacher' : 'student',
            'hasXlsx' => class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class),
        ]);
    }

    public function template(Request $request)
    {
        $teacher = $request->query('role') === 'teacher';
        $csv = $teacher
            ? "Name,Email,Phone,Subjects\nPriya Sharma,,,\"Maths, English\"\n"
            : "Student ID,Student Name,Grade,Country,Timezone,State/Province,Email,Phone\n1,Aarav Mehta,G7,CAN,EST,Ontario,,\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . ($teacher ? 'teachers' : 'students') . '-template.csv"',
        ]);
    }

    /** Step 1: read the file and show what would be created. Nothing is saved yet. */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx,xls'],
            'role' => ['required', 'in:student,teacher'],
        ]);

        try {
            $raw = $this->importer->read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $plan = $this->importer->plan($raw, $request->input('role'));
        if (!$plan) {
            return back()->withErrors(['file' => 'The file has no rows. It needs a "Name" or "Student Name" column.']);
        }

        $request->session()->put('people_import', ['role' => $request->input('role'), 'plan' => $plan]);

        return view('admin.people.preview', ['plan' => $plan, 'role' => $request->input('role')]);
    }

    /** Step 2: create the logins and show the passwords once. */
    public function confirm(Request $request)
    {
        $saved = $request->session()->pull('people_import');
        if (!$saved) {
            return redirect()->route('admin.people.import')->with('error', 'That check has expired. Please upload the file again.');
        }

        @set_time_limit(300);
        $credentials = $this->importer->commit($saved['plan']);

        return view('admin.people.done', ['credentials' => $credentials, 'role' => $saved['role']]);
    }
}
