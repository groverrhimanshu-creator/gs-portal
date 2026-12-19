@php
    $me = auth()->user();
@endphp
<x-app-layout title="Schedule" :subtitle="'Times shown in ' . str_replace('_', ' ', $me->timezone) . ' (the student\'s own time is shown under it)'">
    <x-slot name="actions">
        <a href="{{ route('admin.schedule.import') }}" class="btn btn-s"><x-icon name="calendar" /> Upload Excel</a>
        <a href="{{ route('admin.schedule.create') }}" class="btn btn-p"><x-icon name="plus" /> Add class</a>
    </x-slot>

    <form method="GET" class="card" style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;padding:16px 20px">
        <div class="field" style="width:170px"><label for="from">From</label><input class="in" type="date" id="from" name="from" value="{{ $from->toDateString() }}"></div>
        <div class="field" style="width:130px"><label for="days">Show</label>
            <select class="in" id="days" name="days">
                @foreach ([1 => '1 day', 7 => '7 days', 30 => '30 days'] as $d => $l)<option value="{{ $d }}" @selected($days === $d)>{{ $l }}</option>@endforeach
            </select></div>
        <div class="field" style="width:200px"><label for="teacher_id">Teacher</label>
            <select class="in" id="teacher_id" name="teacher_id"><option value="">All teachers</option>
                @foreach ($teachers as $t)<option value="{{ $t->id }}" @selected(request('teacher_id') == $t->id)>{{ $t->name }}</option>@endforeach
            </select></div>
        <div class="field" style="width:200px"><label for="student_id">Student</label>
            <select class="in" id="student_id" name="student_id"><option value="">All students</option>
                @foreach ($students as $s)<option value="{{ $s->id }}" @selected(request('student_id') == $s->id)>{{ $s->name }}</option>@endforeach
            </select></div>
        <button class="btn btn-s">Apply</button>
    </form>

    @forelse ($grouped as $date => $classes)
        <section class="card" style="padding:0">
            <div class="cardhead"><h2>{{ \Illuminate\Support\Carbon::parse($date)->format('l, d M Y') }}</h2><span class="pill mute">{{ $classes->count() }} {{ str('class')->plural($classes->count()) }}</span></div>
            <div style="padding:6px 22px 10px">
                @foreach ($classes as $c)
                    @php
                        $tb = $c->teacherBadge();
                        $sb = $c->statusBadge();
                    @endphp
                    <div class="rowline" style="flex-wrap:wrap">
                        <div style="width:96px;flex:none">
                            <div style="font-weight:700;font-size:15px">{{ $c->startsFor($me)->format('H:i') }}</div>
                            <div class="muted" style="font-size:12px">{{ $c->duration_minutes }} min</div>
                            <div class="muted" style="font-size:12px">{{ $c->startsFor($c->student)->format('H:i') }} student</div>
                        </div>
                        <x-avatar :user="$c->student" />
                        <div style="flex:1 1 200px;min-width:0">
                            <div style="font-weight:700;font-size:14px">{{ $c->student->name }} <span class="muted" style="font-weight:500">· {{ $c->subject }}</span></div>
                            <div class="muted" style="font-size:13px">with {{ $c->teacher->name }}@if($c->student_joined_at) · student joined {{ $c->student_joined_at->timezone($me->timezone)->format('H:i') }}@endif</div>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
                            <x-resched :c="$c" :viewer="$me" />
                            @if ($c->status !== 'cancelled')<span class="pill {{ $tb[0] }}">Teacher: {{ $tb[1] }}</span>@endif
                            <span class="pill {{ $sb[0] }}">{{ $sb[1] }}</span>
                        </div>
                        @if ($c->isScheduled())
                            <div style="display:flex;gap:6px;flex-wrap:wrap">
                                @if (now()->gte($c->starts_at))
                                    <form method="POST" action="{{ route('admin.schedule.complete', $c) }}" data-confirm="This deducts 1 class from {{ $c->student->name }}." data-confirm-title="Mark as completed?" data-confirm-btn="Yes, deduct 1 class">@csrf<button class="btn btn-s btn-sm">Mark completed</button></form>
                                @endif
                                @unless ($c->teacher_joined_at || $c->student_joined_at)
                                    <a class="btn btn-s btn-sm" href="{{ route('admin.schedule.edit', $c) }}">Reschedule</a>
                                @endunless
                                <form method="POST" action="{{ route('admin.schedule.cancel', $c) }}" data-confirm="No class will be deducted from the student." data-confirm-title="Cancel this class?" data-confirm-btn="Yes, cancel it" data-danger="1">
                                    @csrf
                                    @if ($c->isLocked())<input type="hidden" name="override" value="1">@endif
                                    <button class="btn btn-d btn-sm">{{ $c->isLocked() ? 'Cancel anyway' : 'Cancel' }}</button>
                                </form>
                            </div>
                        @endif
                        @if ($c->status === 'completed')
                            <form method="POST" action="{{ route('admin.schedule.recording', $c) }}" style="display:flex;gap:6px;flex-wrap:wrap;flex:1 1 100%">
                                @csrf
                                <input class="in" type="url" name="recording_url" value="{{ $c->recording_url }}" placeholder="Recording link (Drive, YouTube...)" style="flex:1 1 240px;min-height:38px">
                                <button class="btn btn-s btn-sm">{{ $c->recording_url ? 'Update link' : 'Save link' }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <section class="card"><div class="empty">No classes in this period. Use <b>Add class</b> or <b>Upload Excel</b>.</div></section>
    @endforelse
</x-app-layout>
