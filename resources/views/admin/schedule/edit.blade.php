@php
    $me = auth()->user();
    $local = $class->startsFor($me);
@endphp
<x-app-layout title="Reschedule class" :subtitle="$class->student->name . ' · ' . $class->subject">
    <x-slot name="actions"><a href="{{ route('admin.schedule.index') }}" class="btn btn-s"><x-icon name="back" /> Back</a></x-slot>

    @if ($errors->has('schedule'))
        <div class="banner bad"><x-icon name="alert" /><div><b>Could not save:</b><ul style="margin:6px 0 0;padding-left:18px">@foreach ($errors->get('schedule') as $m)@foreach ((array) $m as $line)<li>{{ $line }}</li>@endforeach @endforeach</ul></div></div>
    @endif
    @if ($class->isLocked())
        <div class="banner warn"><x-icon name="alert" /><div>This class starts in under {{ \App\Models\ClassSession::LOCK_HOURS }} hours. Tick <b>override</b> below to change it.</div></div>
    @endif

    <form method="POST" action="{{ route('admin.schedule.update', $class) }}" class="card" style="max-width:820px;display:flex;flex-direction:column;gap:22px">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="field"><label>Student</label><input class="in" value="{{ $class->student->name }}" disabled></div>
            <div class="field">
                <label for="teacher_id">Teacher</label>
                <select class="in" id="teacher_id" name="teacher_id" required>
                    @foreach ($teachers as $t)<option value="{{ $t->id }}" @selected(old('teacher_id', $class->teacher_id) == $t->id)>{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div class="field full"><label for="subject">Subject</label><input class="in" id="subject" name="subject" value="{{ old('subject', $class->subject) }}" required></div>
            <div class="field"><label for="date">Date</label><input class="in" type="date" id="date" name="date" value="{{ old('date', $local->format('Y-m-d')) }}" required></div>
            <div class="field"><label for="time">Start time (24-hour)</label><input class="in" type="time" id="time" name="time" value="{{ old('time', $local->format('H:i')) }}" required></div>
            <div class="field"><label for="duration">Length</label>
                <select class="in" id="duration" name="duration">@foreach ([30, 45, 60, 90, 120] as $m)<option value="{{ $m }}" @selected(old('duration', $class->duration_minutes) == $m)>{{ $m }} minutes</option>@endforeach</select></div>
            <div class="field full">
                <label>The time above is in</label>
                <div class="opts">
                    <x-opt name="tz_mode" value="admin" label="My time zone" :hint="str_replace('_', ' ', $me->timezone)" :checked="old('tz_mode', 'admin') === 'admin'" />
                    <x-opt name="tz_mode" value="student" label="The student's own time zone" :hint="str_replace('_', ' ', $class->student->timezone)" :checked="old('tz_mode') === 'student'" />
                </div>
            </div>
            <label class="chk full"><input type="checkbox" name="override" value="1" @checked(old('override'))> Allow less than {{ \App\Models\ClassSession::LOCK_HOURS }} hours notice (override)</label>
        </div>
        <p class="hint" style="margin:0">The student and teacher get an email with the new time, and a new Meet link is created.</p>
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a href="{{ route('admin.schedule.index') }}" class="btn btn-s">Cancel</a>
            <button class="btn btn-p">Save changes</button>
        </div>
    </form>
</x-app-layout>
