<x-app-layout title="Students &amp; teachers">
    <x-slot name="actions">
        @if (auth()->user()->isHead())
            <a href="{{ route('admin.people.import', ['role' => $tab === 'teachers' ? 'teacher' : 'student']) }}" class="btn btn-s">Import list</a>
        @endif
        <a href="{{ route('admin.users.create', ['role' => $tab === 'teachers' ? 'teacher' : 'student']) }}" class="btn btn-p"><x-icon name="plus" /> Add {{ $tab === 'teachers' ? 'teacher' : 'student' }}</a>
    </x-slot>

    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
        <div class="seg" role="group" aria-label="Show">
            <a href="{{ route('admin.users.index', ['tab' => 'students']) }}" class="{{ $tab === 'students' ? 'on' : '' }}">Students · {{ $counts['students'] }}</a>
            <a href="{{ route('admin.users.index', ['tab' => 'teachers']) }}" class="{{ $tab === 'teachers' ? 'on' : '' }}">Teachers · {{ $counts['teachers'] }}</a>
        </div>
        <form method="GET">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search name, login ID or email" class="search" aria-label="Search">
        </form>
    </div>

    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl">
                <thead>
                @if ($tab === 'students')
                    <tr><th>Student</th><th>Country · time zone</th><th>Price per class</th><th>Classes left</th><th>Status</th><th></th></tr>
                @else
                    <tr><th>Teacher</th><th>Subjects</th><th>Time zone</th><th>Status</th><th></th></tr>
                @endif
                </thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:12px">
                                <x-avatar :user="$u" />
                                <div><a class="lnk" href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a><div class="muted" style="font-size:12px">{{ $u->login_id }}@if ($u->student_code) · ID {{ $u->student_code }}@endif</div></div>
                            </div>
                        </td>
                        @if ($tab === 'students')
                            <td>{{ $u->country }} · {{ str_replace('_', ' ', $u->timezone) }}</td>
                            <td style="font-weight:600">{{ $u->price_per_class ? $u->currency . ' ' . number_format($u->price_per_class, 2) : 'Not set' }}</td>
                            <td>
                                @if ($u->classes_balance <= 0)
                                    <span class="pill late">0 · join blocked</span>
                                @elseif ($u->classes_balance <= 2)
                                    <span class="pill warn">{{ $u->classes_balance }} left</span>
                                @else
                                    <span class="pill ok">{{ $u->classes_balance }} left</span>
                                @endif
                            </td>
                        @else
                            <td>{{ $u->subjects ?: '-' }}</td>
                            <td>{{ str_replace('_', ' ', $u->timezone) }}</td>
                        @endif
                        <td><span class="pill {{ $u->is_active ? 'ok' : 'mute' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td style="text-align:right"><a class="btn btn-s btn-sm" href="{{ route('admin.users.edit', $u) }}">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Nobody here yet. Use the green button to add the first {{ $tab === 'teachers' ? 'teacher' : 'student' }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="pagi">{{ $users->links() }}</div>
</x-app-layout>
