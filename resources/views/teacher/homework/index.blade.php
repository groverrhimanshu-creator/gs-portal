<x-app-layout title="Homework" subtitle="Assign work, then review what students send back">
    <x-slot name="actions"><a href="{{ route('teacher.homework.create') }}" class="btn btn-p"><x-icon name="plus" /> Assign homework</a></x-slot>

    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
        <div class="seg" role="group" aria-label="Filter">
            <a href="{{ route('teacher.homework.index') }}" class="{{ !$status ? 'on' : '' }}">All</a>
            <a href="{{ route('teacher.homework.index', ['status' => 'submitted']) }}" class="{{ $status === 'submitted' ? 'on' : '' }}">To review{{ $waiting ? ' · ' . $waiting : '' }}</a>
            <a href="{{ route('teacher.homework.index', ['status' => 'assigned']) }}" class="{{ $status === 'assigned' ? 'on' : '' }}">Waiting for student</a>
            <a href="{{ route('teacher.homework.index', ['status' => 'reviewed']) }}" class="{{ $status === 'reviewed' ? 'on' : '' }}">Reviewed</a>
        </div>
    </div>

    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>Student</th><th>Homework</th><th>Due</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($items as $h)
                    @php
                        $b = $h->badge();
                    @endphp
                    <tr>
                        <td><div style="display:flex;align-items:center;gap:12px"><x-avatar :user="$h->student" /><b>{{ $h->student->name }}</b></div></td>
                        <td><a class="lnk" href="{{ route('teacher.homework.show', $h) }}">{{ $h->title }}</a>@if ($h->type === 'school')<span class="pill mute" style="margin-left:8px">School work</span>@endif</td>
                        <td>{{ $h->due_date ? $h->due_date->format('d M Y') : '-' }}</td>
                        <td><span class="pill {{ $b[0] }}">{{ $b[1] }}</span></td>
                        <td style="text-align:right"><a class="btn btn-s btn-sm" href="{{ route('teacher.homework.show', $h) }}">{{ $h->status === 'submitted' ? 'Review' : 'Open' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Nothing here yet. Use <b>Assign homework</b> to send the first one.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="pagi">{{ $items->links() }}</div>
</x-app-layout>
