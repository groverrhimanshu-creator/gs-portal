@php($ok = collect($rows)->filter(fn ($r) => !$r['errors'])->count())
@php($bad = count($rows) - $ok)
<x-app-layout title="Check schedule" subtitle="Step 2 of 2: nothing is saved until you confirm">
    <x-slot name="actions"><a href="{{ route('admin.schedule.import') }}" class="btn btn-s">Upload a different file</a></x-slot>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <span class="pill ok">{{ $ok }} ready</span>
        @if ($bad)<span class="pill late">{{ $bad }} with problems (will be skipped)</span>@endif
    </div>

    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>Row</th><th>When</th><th>Student</th><th>Teacher</th><th>Subject</th><th>Result</th></tr></thead>
                <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td>{{ $r['line'] }}</td>
                        <td>{{ $r['when'] ?? '-' }}</td>
                        <td>{{ $r['student'] }}</td>
                        <td>{{ $r['teacher'] }}</td>
                        <td>{{ $r['subject'] }} · {{ $r['minutes'] }} min</td>
                        <td>@if ($r['errors'])<span class="pill late">Problem</span><div class="t-bad" style="font-size:12px;margin-top:4px">{{ implode(' ', $r['errors']) }}</div>@else<span class="pill ok">Ready</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" action="{{ route('admin.schedule.import.confirm') }}" style="display:flex;justify-content:flex-end;gap:10px">
        @csrf
        <a href="{{ route('admin.schedule.import') }}" class="btn btn-s">Cancel</a>
        <button class="btn btn-p" @disabled($ok === 0)>Add {{ $ok }} {{ str('class')->plural($ok) }}</button>
    </form>
</x-app-layout>
