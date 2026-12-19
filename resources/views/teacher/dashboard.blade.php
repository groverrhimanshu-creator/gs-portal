@php
    $me = auth()->user();
@endphp
<x-app-layout title="My classes">
    <div>
        <div style="font-size:24px;font-weight:800">Hello, {{ \Illuminate\Support\Str::of($me->name)->before(' ') }}</div>
        <div class="muted" style="font-size:14px;margin-top:4px">{{ $today->count() }} {{ str('class')->plural($today->count()) }} today. Join opens {{ \App\Models\ClassSession::EARLY_JOIN_MINUTES }} minutes before start; you have {{ \App\Models\ClassSession::GRACE_MINUTES }} minutes before it counts as late.</div>
    </div>

    <div class="grid-auto">
        <x-stat label="Classes today" :value="$today->count()" icon="calendar" tone="green" />
        <x-stat label="Joined on time" :value="$onTimeCount" note="Within 3 minutes" icon="check" tone="blue" />
        <x-stat label="Late joins" :value="$lateCount" note="After the grace period" icon="clock" tone="red" />
    </div>

    @if ($pendingFeedback > 0)
        <div class="banner warn">
            <x-icon name="alert" />
            <div><b>{{ $pendingFeedback }} completed {{ str('class')->plural($pendingFeedback) }} waiting for your feedback.</b> Rate each class in "Recent completed classes" below.</div>
        </div>
    @endif

    @foreach ([["Today's classes", $today, 'Nothing scheduled today.'], ['Coming up (next 14 days)', $upcoming, 'No upcoming classes.']] as [$heading, $list, $emptyText])
        <section class="card" style="padding:0">
            <div class="cardhead"><h2>{{ $heading }}</h2></div>
            <div style="padding:6px 22px 10px">
                @forelse ($list as $c)
                    @php
                        $tb = $c->teacherBadge();
                        $sb = $c->statusBadge();
                    @endphp
                    <div class="rowline" style="flex-wrap:wrap">
                        <div style="width:96px;flex:none"><div style="font-weight:700;font-size:15px">{{ $c->startsFor($me)->format('H:i') }}</div><div class="muted" style="font-size:12px">{{ $c->startsFor($me)->format('D d M') }} · {{ $c->duration_minutes }} min</div></div>
                        <x-avatar :user="$c->student" />
                        <div style="flex:1 1 200px;min-width:0">
                            <div style="font-weight:700;font-size:14px">{{ $c->student->name }} <span class="muted" style="font-weight:500">· {{ $c->subject }}</span></div>
                            <div class="muted" style="font-size:13px">Student in {{ str_replace('_', ' ', $c->student->timezone) }} · {{ $c->startsFor($c->student)->format('H:i') }} their time</div>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
                            <x-resched :c="$c" :viewer="$me" />
                            <span class="pill {{ $tb[0] }}">{{ $tb[1] }}</span>
                            <span class="pill {{ $sb[0] }}">{{ $sb[1] }}</span>
                        </div>
                        @if ($c->isScheduled())
                            <div style="display:flex;gap:6px;flex-wrap:wrap">
                                @if ($c->isJoinable())
                                    <form method="POST" action="{{ route('teacher.classes.join', $c) }}">@csrf<button class="btn btn-p btn-sm"><x-icon name="video" :size="16" /> Join class</button></form>
                                @else
                                    <button class="btn btn-s btn-sm" disabled>Opens {{ $c->startsFor($me)->subMinutes(\App\Models\ClassSession::EARLY_JOIN_MINUTES)->format('H:i') }}</button>
                                @endif
                                @if (now()->gte($c->starts_at))
                                    <form method="POST" action="{{ route('teacher.classes.complete', $c) }}" data-confirm="One class will be deducted from the student's balance." data-confirm-title="Mark class completed?" data-confirm-btn="Yes, completed">@csrf<button class="btn btn-s btn-sm">Mark completed</button></form>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="empty">{{ $emptyText }}</div>
                @endforelse
            </div>
        </section>
    @endforeach

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Recent completed classes</h2><span class="muted" style="font-size:13px">Paste the recording link so the student can watch again</span></div>
        <div style="padding:6px 22px 10px">
            @forelse ($completed as $c)
                <div class="rowline" style="flex-wrap:wrap">
                    <div style="width:150px;flex:none"><div style="font-weight:700;font-size:14px">{{ $c->student->name }}</div><div class="muted" style="font-size:12px">{{ $c->subject }} · {{ $c->startsFor($me)->format('d M, H:i') }}</div></div>
                    <form method="POST" action="{{ route('teacher.classes.recording', $c) }}" style="flex:1 1 320px;display:flex;gap:8px;flex-wrap:wrap">
                        @csrf
                        <input class="in" type="url" name="recording_url" value="{{ $c->recording_url }}" placeholder="https://drive.google.com/..." style="flex:1 1 220px;min-height:40px">
                        <button class="btn btn-s btn-sm" style="min-height:40px">{{ $c->recording_url ? 'Update' : 'Save link' }}</button>
                    </form>
                    @php
                        $mine = $c->feedback->firstWhere('user_id', $me->id);
                    @endphp
                    <div style="flex:1 1 100%;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                        @if ($mine)
                            <span class="pill ok">Your feedback: {{ $mine->rating }}/5</span>@if ($mine->comment)<span class="muted" style="font-size:13px">{{ $mine->comment }}</span>@endif
                        @else
                            <span class="muted" style="font-size:13px;flex:none">Rate this class:</span>
                            <x-feedback-form :c="$c" :action="route('teacher.feedback.store', $c)" prompt="How did the student do? (optional)" />
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty">Completed classes will show here.</div>
            @endforelse
        </div>
    </section>
</x-app-layout>
