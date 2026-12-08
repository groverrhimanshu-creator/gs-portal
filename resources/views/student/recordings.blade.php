<x-app-layout title="Recordings" subtitle="Watch a class again after it ends">
    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl" style="min-width:560px">
                <thead><tr><th>Class</th><th>Date</th><th>Teacher</th><th style="text-align:right">Recording</th></tr></thead>
                <tbody>
                @forelse ($classes as $c)
                    <tr>
                        <td style="font-weight:700">{{ $c->subject }}</td>
                        <td>{{ $c->startsFor(auth()->user())->format('D d M Y, H:i') }}</td>
                        <td>{{ $c->teacher->name }}</td>
                        <td style="text-align:right">
                            @if ($c->recording_url)<a class="btn btn-p btn-sm" href="{{ $c->recording_url }}" target="_blank" rel="noopener"><x-icon name="video" :size="16" /> Watch</a>
                            @else<span class="pill mute">Not added yet</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Completed classes will appear here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="pagi">{{ $classes->links() }}</div>
</x-app-layout>
