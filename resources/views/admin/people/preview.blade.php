@php
    $new = collect($plan)->where('status', 'new');
    $skipped = count($plan) - $new->count();
    $assumed = $new->filter(fn ($r) => $r['tz_assumed'] ?? false)->count();
@endphp
<x-app-layout title="Check the list" subtitle="Nothing is saved until you confirm">
    <x-slot name="actions"><a href="{{ route('admin.people.import', ['role' => $role]) }}" class="btn btn-s">Upload a different file</a></x-slot>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <span class="pill ok">{{ $new->count() }} logins will be created</span>
        @if ($skipped)<span class="pill mute">{{ $skipped }} skipped</span>@endif
        @if ($assumed)<span class="pill warn">{{ $assumed }} with an assumed time zone</span>@endif
    </div>
    @if ($assumed)
        <p class="hint" style="margin:0">A wrong time zone shows a family the wrong class time. You can fix each one later from Students (Manage), but it is best to confirm them.</p>
    @endif

    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl" style="min-width:820px">
                <thead><tr><th>Row</th><th>Name</th><th>Login ID</th><th>{{ $role === 'student' ? 'Grade · country' : 'Country' }}</th><th>Time zone</th><th>Result</th></tr></thead>
                <tbody>
                @foreach ($plan as $r)
                    <tr>
                        <td>{{ $r['line'] }}</td>
                        <td style="font-weight:600">{{ $r['name'] ?: '-' }}</td>
                        <td>{{ $r['username'] ?? '-' }}</td>
                        <td>{{ $role === 'student' ? (($r['grade'] ?? '-') . ' · ' . ($r['country'] ?? '?')) : ($r['country'] ?? '-') }}</td>
                        <td>{{ isset($r['timezone']) ? str_replace('_', ' ', $r['timezone']) : '-' }}@if ($r['tz_assumed'] ?? false) <span class="pill warn">assumed</span>@endif</td>
                        <td>
                            @if ($r['status'] === 'new')
                                <span class="pill ok">New</span>
                                @foreach ($r['notes'] ?? [] as $n)<div class="muted" style="font-size:12px;margin-top:3px">{{ $n }}</div>@endforeach
                            @else
                                <span class="pill mute">Skipped</span><div class="muted" style="font-size:12px;margin-top:3px">{{ $r['reason'] }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" action="{{ route('admin.people.import.confirm') }}" style="display:flex;justify-content:flex-end;gap:10px">
        @csrf
        <a href="{{ route('admin.people.import', ['role' => $role]) }}" class="btn btn-s">Cancel</a>
        <button class="btn btn-p" @disabled($new->count() === 0)>Create {{ $new->count() }} {{ $role === 'teacher' ? 'teacher' : 'student' }} {{ str('login')->plural($new->count()) }}</button>
    </form>
</x-app-layout>
