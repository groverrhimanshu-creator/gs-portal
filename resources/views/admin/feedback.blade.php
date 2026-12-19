<x-app-layout title="Feedback" subtitle="What students and teachers said after each class">
    <div class="grid-auto">
        <x-stat label="Students rate teachers" :value="$countStudents ? $avgStudents . ' / 5' : '-'" :note="$countStudents . ' ' . str('response')->plural($countStudents)" icon="check" tone="green" />
        <x-stat label="Teachers rate students" :value="$countTeachers ? $avgTeachers . ' / 5' : '-'" :note="$countTeachers . ' ' . str('response')->plural($countTeachers)" icon="check" tone="blue" />
    </div>

    @if ($byTeacher->isNotEmpty())
        <section class="card" style="padding:0">
            <div class="cardhead"><h2>Teacher ratings from students</h2></div>
            <div class="scroll">
                <table class="tbl" style="min-width:420px">
                    <thead><tr><th>Teacher</th><th>Average</th><th style="text-align:right">Responses</th></tr></thead>
                    <tbody>
                    @foreach ($byTeacher as $t)
                        <tr>
                            <td style="font-weight:700">{{ $t->teacher_name }}</td>
                            <td><span style="color:#F5A400">&#9733;</span> {{ number_format($t->avg_rating, 1) }}</td>
                            <td style="text-align:right">{{ $t->total }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="card" style="padding:0">
        <div class="cardhead">
            <h2>All feedback</h2>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-sm {{ !$role ? 'btn-p' : 'btn-s' }}" href="{{ route('admin.feedback.index') }}">All</a>
                <a class="btn btn-sm {{ $role === 'student' ? 'btn-p' : 'btn-s' }}" href="{{ route('admin.feedback.index', ['role' => 'student']) }}">From students</a>
                <a class="btn btn-sm {{ $role === 'teacher' ? 'btn-p' : 'btn-s' }}" href="{{ route('admin.feedback.index', ['role' => 'teacher']) }}">From teachers</a>
            </div>
        </div>
        <div class="scroll">
            <table class="tbl" style="min-width:720px">
                <thead><tr><th>Date</th><th>Class</th><th>From</th><th>Rating</th><th>Comment</th></tr></thead>
                <tbody>
                @forelse ($list as $f)
                    <tr>
                        <td>{{ $f->created_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}</td>
                        <td>
                            <div style="font-weight:700">{{ optional($f->session)->subject }}</div>
                            <div class="muted" style="font-size:12px">{{ optional(optional($f->session)->student)->name }} with {{ optional(optional($f->session)->teacher)->name }}</div>
                        </td>
                        <td>{{ optional($f->author)->name }} <span class="pill mute">{{ ucfirst($f->role) }}</span></td>
                        <td style="white-space:nowrap"><span style="color:#F5A400">{{ str_repeat("\u{2605}", $f->rating) }}</span><span style="color:#C9D1CB">{{ str_repeat("\u{2605}", 5 - $f->rating) }}</span></td>
                        <td style="max-width:320px">{{ $f->comment ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No feedback yet. It appears here after classes are completed.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="pagi">{{ $list->links() }}</div>
</x-app-layout>
