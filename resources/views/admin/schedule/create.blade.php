<x-app-layout title="Add class" subtitle="A Google Meet link is attached automatically">
    <x-slot name="actions"><a href="{{ route('admin.schedule.index') }}" class="btn btn-s"><x-icon name="back" /> Back</a></x-slot>

    @if ($errors->has('schedule'))
        <div class="banner bad"><x-icon name="alert" /><div><b>Could not schedule:</b><ul style="margin:6px 0 0;padding-left:18px">@foreach ($errors->get('schedule') as $m)@foreach ((array) $m as $line)<li>{{ $line }}</li>@endforeach @endforeach</ul></div></div>
    @endif

    <form method="POST" action="{{ route('admin.schedule.store') }}" class="card" style="max-width:820px;display:flex;flex-direction:column;gap:22px">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="student_id">Student</label>
                <select class="in" id="student_id" name="student_id" required>
                    <option value="">Choose student</option>
                    @foreach ($students as $s)
                        <option value="{{ $s->id }}" data-teacher="{{ $s->teacher_id }}" @selected(old('student_id', $selectedStudent) == $s->id)>{{ $s->name }} ({{ $s->classes_balance }} left)</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('student_id')" />
            </div>
            <div class="field">
                <label for="teacher_id">Teacher</label>
                <select class="in" id="teacher_id" name="teacher_id" required>
                    <option value="">Choose teacher</option>
                    @foreach ($teachers as $t)<option value="{{ $t->id }}" @selected(old('teacher_id') == $t->id)>{{ $t->name }}</option>@endforeach
                </select>
                <x-input-error :messages="$errors->get('teacher_id')" />
            </div>
            <div class="field full"><label for="subject">Subject</label><input class="in" id="subject" name="subject" value="{{ old('subject') }}" placeholder="e.g. Maths" required><x-input-error :messages="$errors->get('subject')" /></div>
            <div class="field"><label for="date">Date</label><input class="in" type="date" id="date" name="date" value="{{ old('date') }}" required><x-input-error :messages="$errors->get('date')" /></div>
            <div class="field"><label for="time">Start time (24-hour)</label><input class="in" type="time" id="time" name="time" value="{{ old('time') }}" required><x-input-error :messages="$errors->get('time')" /></div>
            <div class="field"><label for="duration">Length</label>
                <select class="in" id="duration" name="duration">@foreach ([30, 45, 60, 90, 120] as $m)<option value="{{ $m }}" @selected(old('duration', 60) == $m)>{{ $m }} minutes</option>@endforeach</select></div>
            <div class="field"><label for="repeat">Repeat weekly</label>
                <select class="in" id="repeat" name="repeat">@foreach (range(1, 12) as $n)<option value="{{ $n }}" @selected(old('repeat', 1) == $n)>{{ $n === 1 ? 'Just once' : $n . ' weeks in a row' }}</option>@endforeach</select></div>
            <div class="field full">
                <label>The time above is in</label>
                <div class="opts">
                    <x-opt name="tz_mode" value="admin" label="My time zone" :hint="str_replace('_', ' ', auth()->user()->timezone)" :checked="old('tz_mode', 'admin') === 'admin'" />
                    <x-opt name="tz_mode" value="student" label="The student's own time zone" hint="Uses the zone saved on their profile" :checked="old('tz_mode') === 'student'" />
                </div>
            </div>
            <label class="chk full"><input type="checkbox" name="override" value="1" @checked(old('override'))> Allow less than {{ \App\Models\ClassSession::LOCK_HOURS }} hours notice (override)</label>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a href="{{ route('admin.schedule.index') }}" class="btn btn-s">Cancel</a>
            <button class="btn btn-p">Schedule class</button>
        </div>
    </form>

    <script>
        // Picking a student pre-selects their assigned teacher.
        document.getElementById('student_id').addEventListener('change', function () {
            var t = this.selectedOptions[0] && this.selectedOptions[0].dataset.teacher;
            if (t) document.getElementById('teacher_id').value = t;
        });
    </script>
</x-app-layout>
