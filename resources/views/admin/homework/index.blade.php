<x-app-layout title="Homework" subtitle="Everything teachers assigned and students handed in">
    <form method="GET" class="card" style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;padding:16px 20px">
        <div class="field" style="width:220px"><label for="student_id">Student</label>
            <select class="in" id="student_id" name="student_id"><option value="">All students</option>
                @foreach ($students as $s)<option value="{{ $s->id }}" @selected(request('student_id') == $s->id)>{{ $s->name }}</option>@endforeach
            </select></div>
        <div class="field" style="width:200px"><label for="status">Status</label>
            <select class="in" id="status" name="status"><option value="">All</option>
                @foreach (['assigned' => 'To do', 'submitted' => 'Submitted', 'reviewed' => 'Reviewed'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach
            </select></div>
        <button class="btn btn-s">Apply</button>
    </form>

    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>Student</th><th>Homework</th><th>Teacher</th><th>Due</th><th>Status</th><th>Files</th></tr></thead>
                <tbody>
                @forelse ($items as $h)
                    @php
                        $b = $h->badge();
                    @endphp
                    <tr>
                        <td><b>{{ $h->student->name }}</b></td>
                        <td>{{ $h->title }}@if ($h->type === 'school')<span class="pill mute" style="margin-left:8px">School work</span>@endif</td>
                        <td>{{ $h->teacher?->name ?? '-' }}</td>
                        <td>{{ $h->due_date ? $h->due_date->format('d M Y') : '-' }}</td>
                        <td><span class="pill {{ $b[0] }}">{{ $b[1] }}</span></td>
                        <td style="white-space:nowrap">
                            @if ($h->attachment_path)<a class="lnk" href="{{ route('homework.file', [$h, 'attachment']) }}">File</a>@endif
                            @if ($h->submission_path) · <a class="lnk" href="{{ route('homework.file', [$h, 'submission']) }}">Answer</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No homework yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="pagi">{{ $items->links() }}</div>
</x-app-layout>
