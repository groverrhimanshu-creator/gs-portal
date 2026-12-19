@php
    $me = auth()->user();
    $hour = now($me->timezone)->hour;
@endphp
<x-app-layout title="Dashboard">
    <x-slot name="actions">
        <a href="{{ route('admin.schedule.import') }}" class="btn btn-s"><x-icon name="calendar" /> Upload schedule</a>
        <a href="{{ route('admin.schedule.create') }}" class="btn btn-p"><x-icon name="plus" /> Add class</a>
    </x-slot>

    <div>
        <div style="font-size:24px;font-weight:800">{{ $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') }}, {{ \Illuminate\Support\Str::of($me->name)->before(' ') }}</div>
        <div class="muted" style="font-size:14px;margin-top:4px">{{ $today->count() }} {{ str('class')->plural($today->count()) }} today. {{ $noShows->count() + $lateToday->count() }} need attention.</div>
    </div>

    <div class="grid-auto">
        <x-stat label="Classes today" :value="$today->count()" :note="$today->where('status', 'completed')->count() . ' completed'" icon="calendar" tone="green" />
        <x-stat label="Late joins today" :value="$lateToday->count()" note="After the 3-minute grace" icon="clock" tone="red" />
        <x-stat label="Running low" :value="$low" note="1 or 2 classes left" icon="alert" tone="amber" />
        <x-stat label="Payment due" :value="$noClasses" note="0 classes, join blocked" icon="card" tone="blue" />
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start">
        <section class="card" style="flex:3 1 560px;min-width:0;padding:0">
            <div class="cardhead"><h2>Today's classes</h2><a href="{{ route('admin.schedule.index') }}" class="btn btn-g">Open schedule</a></div>
            <div style="padding:6px 22px 10px">
                @forelse ($today as $c)
                    @php
                        $tb = $c->teacherBadge();
                        $sb = $c->statusBadge();
                    @endphp
                    <div class="rowline" style="flex-wrap:wrap">
                        <div style="width:76px;flex:none"><div style="font-weight:700;font-size:15px">{{ $c->startsFor($me)->format('H:i') }}</div><div class="muted" style="font-size:12px">{{ $c->duration_minutes }} min</div></div>
                        <x-avatar :user="$c->student" />
                        <div style="flex:1 1 200px;min-width:0">
                            <div style="font-weight:700;font-size:14px">{{ $c->student->name }} <span class="muted" style="font-weight:500">· {{ $c->subject }}</span></div>
                            <div class="muted" style="font-size:13px">with {{ $c->teacher->name }} · student time {{ $c->startsFor($c->student)->format('H:i') }}</div>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
                            <x-resched :c="$c" :viewer="$me" />
                            @if ($c->status !== 'cancelled')<span class="pill {{ $tb[0] }}">Teacher: {{ $tb[1] }}</span>@endif
                            <span class="pill {{ $sb[0] }}">{{ $sb[1] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="empty">No classes today.</div>
                @endforelse
            </div>
        </section>

        <section class="card" style="flex:2 1 340px;min-width:0;padding:0">
            <div class="cardhead"><h2>Needs attention</h2><span class="pill late">{{ $noShows->count() + $lateToday->count() + $toComplete->count() }}</span></div>
            <div style="padding:6px 22px 12px">
                @foreach ($noShows as $c)
                    <div class="rowline" style="align-items:flex-start"><span class="chip" style="width:36px;height:36px;background:#FDECEC;color:#B42318"><x-icon name="alert" :size="18" /></span>
                        <div style="flex:1;font-size:14px"><b>{{ $c->teacher->name }} has not joined</b><div class="muted" style="font-size:13px;margin-top:2px">{{ $c->student->name }} · {{ $c->subject }} · {{ $c->startsFor($me)->format('H:i') }} (15+ min)</div></div></div>
                @endforeach
                @foreach ($lateToday as $c)
                    <div class="rowline" style="align-items:flex-start"><span class="chip" style="width:36px;height:36px;background:#FFF4DB;color:#7A4A00"><x-icon name="clock" :size="18" /></span>
                        <div style="flex:1;font-size:14px"><b>{{ $c->teacher->name }} joined {{ $c->teacherLateMinutes() }} min late</b><div class="muted" style="font-size:13px;margin-top:2px">{{ $c->student->name }} · {{ $c->subject }} · {{ $c->startsFor($me)->format('H:i') }}</div></div></div>
                @endforeach
                @foreach ($toComplete as $c)
                    <div class="rowline" style="align-items:flex-start"><span class="chip" style="width:36px;height:36px;background:#E8EEFD;color:#1D3FAE"><x-icon name="check" :size="18" /></span>
                        <div style="flex:1;font-size:14px"><b>Not marked completed</b><div class="muted" style="font-size:13px;margin-top:2px">{{ $c->student->name }} · {{ $c->subject }} · {{ $c->startsFor($me)->format('d M, H:i') }}</div></div>
                        <form method="POST" action="{{ route('admin.schedule.complete', $c) }}">@csrf<button class="btn btn-s btn-sm">Complete</button></form></div>
                @endforeach
                @if ($noShows->isEmpty() && $lateToday->isEmpty() && $toComplete->isEmpty())
                    <div class="empty" style="padding:24px 0">All clear.</div>
                @endif
            </div>
        </section>
    </div>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Students who need to pay</h2><a href="{{ route('admin.users.index') }}" class="btn btn-g">All students</a></div>
        <div class="scroll">
            <table class="tbl" style="min-width:560px">
                <thead><tr><th>Student</th><th>Status</th><th>Price per class</th><th style="text-align:right">Action</th></tr></thead>
                <tbody>
                @forelse ($lowList as $s)
                    <tr>
                        <td><div style="display:flex;align-items:center;gap:12px"><x-avatar :user="$s" /><div><a class="lnk" href="{{ route('admin.users.edit', $s) }}">{{ $s->name }}</a><div class="muted" style="font-size:12px">{{ $s->login_id }}</div></div></div></td>
                        <td>@if ($s->classes_balance <= 0)<span class="pill late">No classes left</span>@else<span class="pill warn">{{ $s->classes_balance }} left</span>@endif</td>
                        <td>{{ $s->price_per_class ? $s->currency . ' ' . number_format($s->price_per_class, 2) : 'Not set' }}</td>
                        <td style="text-align:right"><a href="{{ route('admin.users.edit', $s) }}" class="btn btn-s btn-sm">Record payment</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Everyone is paid up.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
