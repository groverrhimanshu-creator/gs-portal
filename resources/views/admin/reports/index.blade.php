@php
    $me = auth()->user();
    $revByCurrency = $revenue->groupBy('currency');
@endphp
<x-app-layout title="Reports" :subtitle="$from->format('d M Y') . ' to ' . $to->format('d M Y')">
    <x-slot name="actions">
        <a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-s"><x-icon name="chart" /> Download CSV</a>
    </x-slot>

    <form method="GET" class="card" style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;padding:16px 20px">
        <div class="field" style="width:170px"><label for="from">From</label><input class="in" type="date" id="from" name="from" value="{{ $from->toDateString() }}"></div>
        <div class="field" style="width:170px"><label for="to">To</label><input class="in" type="date" id="to" name="to" value="{{ $to->toDateString() }}"></div>
        <button class="btn btn-s">Apply</button>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-left:auto">
            @foreach ([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $d => $l)
                <a class="btn btn-g btn-sm" href="{{ route('admin.reports.index', ['from' => now($me->timezone)->subDays($d - 1)->toDateString(), 'to' => now($me->timezone)->toDateString()]) }}">{{ $l }}</a>
            @endforeach
        </div>
    </form>

    <div class="grid-auto">
        <x-stat label="Classes" :value="$counts['total']" :note="$counts['completed'] . ' completed'" icon="calendar" tone="green" />
        <x-stat label="Cancelled" :value="$counts['cancelled']" note="No class deducted" icon="alert" tone="amber" />
        <x-stat label="Late joins" :value="$counts['late']" note="Teacher after 3 minutes" icon="clock" tone="red" />
        <x-stat label="No join recorded" :value="$counts['noJoin']" note="Teacher never joined" icon="alert" tone="red" />
    </div>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Classes per day</h2><span class="muted" style="font-size:13px">Green = completed</span></div>
        <div class="scroll" style="padding:18px 22px 14px">
            <div style="display:flex;align-items:flex-end;gap:6px;height:170px;min-width:{{ max(360, count($daily) * 22) }}px">
                @foreach ($daily as $d)
                    <div title="{{ $d['date']->format('D d M') }}: {{ $d['total'] }} classes, {{ $d['completed'] }} completed" style="flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:4px;height:100%">
                        <span style="font-size:11px;color:#56625B">{{ $d['total'] ?: '' }}</span>
                        <div style="width:100%;max-width:26px;height:{{ round($d['total'] / $dailyMax * 120) }}px;min-height:{{ $d['total'] ? 4 : 0 }}px;background:#C9D2CC;border-radius:6px 6px 0 0;position:relative;overflow:hidden">
                            <div style="position:absolute;left:0;right:0;bottom:0;height:{{ $d['total'] ? round($d['completed'] / $d['total'] * 100) : 0 }}%;background:#157A34"></div>
                        </div>
                        <span style="font-size:10px;color:#56625B;white-space:nowrap">{{ count($daily) > 31 ? '' : $d['date']->format('d') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <div style="display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start">
        <section class="card" style="flex:1 1 440px;min-width:0;padding:0">
            <div class="cardhead"><h2>Teachers</h2></div>
            <div class="scroll"><table class="tbl" style="min-width:440px">
                <thead><tr><th>Teacher</th><th>Classes</th><th>Completed</th><th>Late</th><th>On time</th></tr></thead>
                <tbody>
                @forelse ($teachers as $t)
                    <tr><td><b>{{ $t['name'] }}</b></td><td>{{ $t['classes'] }}</td><td>{{ $t['completed'] }}</td><td>{{ $t['late'] }}</td>
                        <td>@if ($t['on_time_rate'] === null)-@else<span class="pill {{ $t['on_time_rate'] >= 90 ? 'ok' : ($t['on_time_rate'] >= 70 ? 'warn' : 'late') }}">{{ $t['on_time_rate'] }}%</span>@endif</td></tr>
                @empty
                    <tr><td colspan="5" class="empty">No classes in this period.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>

        <section class="card" style="flex:1 1 440px;min-width:0;padding:0">
            <div class="cardhead"><h2>Money received</h2></div>
            <div style="padding:6px 22px 14px">
                @forelse ($revByCurrency as $cur => $rows)
                    <div class="rowline">
                        <div style="flex:1"><b style="font-size:18px">{{ $cur }} {{ number_format($rows->sum('total'), 2) }}</b><div class="muted" style="font-size:13px">{{ $rows->sum('n') }} {{ str('payment')->plural($rows->sum('n')) }}</div></div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            @foreach ($rows as $r)<span class="pill {{ $r->reason === 'stripe' ? 'info' : 'mute' }}">{{ $r->reason === 'stripe' ? 'Card' : 'Manual' }} {{ number_format($r->total, 2) }}</span>@endforeach
                        </div>
                    </div>
                @empty
                    <div class="empty">No payments in this period.</div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Late joins and missing teachers</h2></div>
        <div class="scroll"><table class="tbl">
            <thead><tr><th>Date</th><th>Teacher</th><th>Student</th><th>Subject</th><th>Result</th></tr></thead>
            <tbody>
            @foreach ($late as $c)
                <tr><td>{{ $c->startsFor($me)->format('D d M, H:i') }}</td><td>{{ $c->teacher->name }}</td><td>{{ $c->student->name }}</td><td>{{ $c->subject }}</td><td><span class="pill warn">Joined {{ $c->teacherLateMinutes() }} min late</span></td></tr>
            @endforeach
            @foreach ($noJoin as $c)
                <tr><td>{{ $c->startsFor($me)->format('D d M, H:i') }}</td><td>{{ $c->teacher->name }}</td><td>{{ $c->student->name }}</td><td>{{ $c->subject }}</td><td><span class="pill late">No join recorded</span></td></tr>
            @endforeach
            @if ($late->isEmpty() && $noJoin->isEmpty())
                <tr><td colspan="5" class="empty">Nothing to report. Every teacher joined on time.</td></tr>
            @endif
            </tbody>
        </table></div>
    </section>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Students</h2></div>
        <div class="scroll"><table class="tbl" style="min-width:560px">
            <thead><tr><th>Student</th><th>Scheduled</th><th>Completed</th><th>Joined</th><th>Cancelled</th></tr></thead>
            <tbody>
            @forelse ($students as $s)
                <tr><td><b>{{ $s['name'] }}</b></td><td>{{ $s['scheduled'] }}</td><td>{{ $s['completed'] }}</td><td>{{ $s['attended'] }}</td><td>{{ $s['cancelled'] }}</td></tr>
            @empty
                <tr><td colspan="5" class="empty">No classes in this period.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Low balance now</h2><a href="{{ route('admin.payments.index') }}" class="btn btn-g">Open payments</a></div>
        <div class="scroll"><table class="tbl" style="min-width:480px">
            <thead><tr><th>Student</th><th>Classes left</th><th style="text-align:right">Action</th></tr></thead>
            <tbody>
            @forelse ($low as $s)
                <tr><td><b>{{ $s->name }}</b></td><td>@if ($s->classes_balance <= 0)<span class="pill late">0 · join blocked</span>@else<span class="pill warn">{{ $s->classes_balance }} left</span>@endif</td><td style="text-align:right"><a class="btn btn-s btn-sm" href="{{ route('admin.users.edit', $s) }}">Record payment</a></td></tr>
            @empty
                <tr><td colspan="3" class="empty">Everyone is paid up.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</x-app-layout>
