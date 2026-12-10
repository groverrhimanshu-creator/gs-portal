<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Upload an Excel/CSV timetable: step 1 upload, step 2 preview and fix, step 3 confirm. */
class ScheduleImportController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    public function form()
    {
        return view('admin.schedule.import', ['hasXlsx' => class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)]);
    }

    public function template()
    {
        $csv = "student,teacher,subject,date,time,duration\n"
            . "aarav,priya.sharma,Maths," . now()->addDays(3)->format('Y-m-d') . ",18:30,60\n"
            . "aarav,,Science," . now()->addDays(4)->format('Y-m-d') . ",18:30,60\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="schedule-template.csv"',
        ]);
    }

    public function parse(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx,xls'],
            'tz_mode' => ['required', 'in:admin,student'],
        ]);

        $rows = $this->readRows($request->file('file')->getRealPath(), strtolower($request->file('file')->getClientOriginalExtension()));
        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'The file has no data rows.']);
        }

        $header = array_map(fn ($h) => preg_replace('/[^a-z]/', '', strtolower((string) $h)), array_shift($rows));
        // The student / teacher columns may be called student, studentemail, studentusername, studentid ... (same for teacher).
        $header = array_map(fn ($h) => str_starts_with($h, 'student') ? 'studentemail' : (str_starts_with($h, 'teacher') ? 'teacheremail' : $h), $header);
        foreach (['studentemail', 'subject', 'date', 'time'] as $need) {
            if (!in_array($need, $header, true)) {
                return back()->withErrors(['file' => ($need === 'studentemail' ? 'Missing column: student' : "Missing column: {$need}") . '. Download the template to see the layout.']);
            }
        }

        $override = $request->boolean('override');
        $adminTz = $request->user()->timezone;
        $batch = [];
        $out = [];

        foreach ($rows as $i => $raw) {
            $row = [];
            foreach ($header as $k => $name) {
                $row[$name] = $raw[$k] ?? null;
            }
            if (!array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                continue; // blank line
            }

            $line = $i + 2;
            $errors = [];
            $studentEmail = trim((string) ($row['studentemail'] ?? ''));
            $student = User::findByLogin(User::ROLE_STUDENT, $studentEmail);
            if (!$student) $errors[] = "Student '{$studentEmail}' not found.";

            $teacherEmail = trim((string) ($row['teacheremail'] ?? ''));
            $teacher = $teacherEmail !== ''
                ? User::findByLogin(User::ROLE_TEACHER, $teacherEmail)
                : $student?->teacher;
            if (!$teacher) $errors[] = $teacherEmail !== '' ? "Teacher '{$teacherEmail}' not found." : 'No teacher in file and none assigned to the student.';

            $date = $this->parseDate($row['date'] ?? null);
            $time = $this->parseTime($row['time'] ?? null);
            if (!$date) $errors[] = 'Date not understood (use YYYY-MM-DD).';
            if (!$time) $errors[] = 'Time not understood (use 24-hour HH:MM).';

            $minutes = (int) ($row['duration'] ?? 60) ?: 60;
            $subject = trim((string) ($row['subject'] ?? ''));
            if ($subject === '') $errors[] = 'Subject is empty.';

            $start = null;
            if ($student && $teacher && $date && $time) {
                $tz = $request->input('tz_mode') === 'student' ? $student->timezone : $adminTz;
                $start = Carbon::createFromFormat('Y-m-d H:i', "$date $time", $tz);
                $errors = array_merge($errors, $this->schedule->problems($student, $teacher, $start, $minutes, $override, null, $batch));
                if (!$errors) {
                    $batch[] = ['student' => $student->id, 'teacher' => $teacher->id, 'start' => $start->copy(), 'end' => $start->copy()->addMinutes($minutes)];
                }
            }

            $out[] = [
                'line' => $line,
                'student_id' => $student?->id, 'student' => $student?->name ?? $studentEmail,
                'teacher_id' => $teacher?->id, 'teacher' => $teacher?->name ?? '-',
                'subject' => $subject, 'minutes' => $minutes,
                'start_utc' => $start?->copy()->utc()->toIso8601String(),
                'when' => $start?->copy()->timezone($adminTz)->format('D d M Y, H:i'),
                'errors' => $errors,
            ];
        }

        session(['schedule_import' => ['rows' => $out, 'override' => $override]]);

        return redirect()->route('admin.schedule.import.preview');
    }

    public function preview()
    {
        $data = session('schedule_import');
        if (!$data) {
            return redirect()->route('admin.schedule.import');
        }

        return view('admin.schedule.import-preview', ['rows' => $data['rows']]);
    }

    public function confirm(Request $request)
    {
        $data = session('schedule_import');
        if (!$data) {
            return redirect()->route('admin.schedule.import');
        }

        $created = 0;
        $skipped = 0;
        foreach ($data['rows'] as $r) {
            if ($r['errors'] || !$r['start_utc']) {
                $skipped++;
                continue;
            }
            $student = User::find($r['student_id']);
            $teacher = User::find($r['teacher_id']);
            $start = Carbon::parse($r['start_utc']);

            // Re-check right before saving (someone may have added a class meanwhile).
            if (!$student || !$teacher || $this->schedule->problems($student, $teacher, $start, $r['minutes'], (bool) $data['override'])) {
                $skipped++;
                continue;
            }
            $this->schedule->create($student, $teacher, $r['subject'], $start, $r['minutes'], $request->user()->id);
            $created++;
        }
        session()->forget('schedule_import');

        return redirect()->route('admin.schedule.index')
            ->with('status', "{$created} classes added" . ($skipped ? ", {$skipped} skipped because of errors." : '.'));
    }

    /** @return array<int,array<int,mixed>> */
    private function readRows(string $path, string $ext): array
    {
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                abort(422, 'Excel files need: composer require phpoffice/phpspreadsheet. Or save the file as CSV.');
            }
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();

            return $sheet->toArray(null, true, false, false); // raw values, dates stay as Excel numbers
        }

        $rows = [];
        if (($h = fopen($path, 'r')) !== false) {
            $first = fgets($h);
            rewind($h);
            $delim = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';
            while (($r = fgetcsv($h, 0, $delim)) !== false) {
                $rows[] = $r;
            }
            fclose($h);
        }
        if ($rows && isset($rows[0][0])) {
            $rows[0][0] = ltrim($rows[0][0], "\xEF\xBB\xBF"); // Excel CSV byte-order mark
        }

        return $rows;
    }

    private function parseDate(mixed $v): ?string
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v) && class_exists(\PhpOffice\PhpSpreadsheet\Shared\Date::class)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
            $d = \DateTime::createFromFormat('!' . $fmt, trim((string) $v));
            if ($d && $d->format($fmt) === trim((string) $v)) return $d->format('Y-m-d');
        }

        return null;
    }

    private function parseTime(mixed $v): ?string
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v) && (float) $v < 1) {
            $secs = (int) round(((float) $v) * 86400);

            return sprintf('%02d:%02d', intdiv($secs, 3600), intdiv($secs % 3600, 60));
        }
        foreach (['H:i', 'G:i', 'H:i:s', 'g:i A', 'g:ia', 'h:i A'] as $fmt) {
            $d = \DateTime::createFromFormat($fmt, strtoupper(trim((string) $v)));
            if ($d) return $d->format('H:i');
        }

        return null;
    }
}
