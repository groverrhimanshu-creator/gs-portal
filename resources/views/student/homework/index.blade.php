<x-app-layout title="Homework" subtitle="Download what your teacher sent, upload your answers">
    <section class="card" style="padding:0">
        <div class="cardhead"><h2>To do</h2><span class="pill {{ $todo->count() ? 'warn' : 'ok' }}">{{ $todo->count() }}</span></div>
        <div style="padding:6px 22px 14px">
            @forelse ($todo as $h)
                @php
                    $b = $h->badge();
                @endphp
                <div class="rowline" style="flex-direction:column;align-items:stretch;gap:12px">
                    <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:space-between">
                        <div style="min-width:0">
                            <div style="font-weight:700;font-size:15px">{{ $h->title }}</div>
                            <div class="muted" style="font-size:13px">From {{ $h->teacher?->name ?? 'your teacher' }} · due {{ $h->due_date ? $h->due_date->format('d M Y') : 'any time' }}</div>
                        </div>
                        <span class="pill {{ $b[0] }}" style="align-self:flex-start">{{ $b[1] }}</span>
                    </div>
                    @if ($h->instructions)<p style="margin:0;font-size:14px;line-height:1.6;white-space:pre-line">{{ $h->instructions }}</p>@endif
                    @if ($h->attachment_path)<div><a class="btn btn-s btn-sm" href="{{ route('homework.file', [$h, 'attachment']) }}"><x-icon name="book" :size="16" /> {{ $h->attachment_name ?: 'Download file' }}</a></div>@endif
                    <form method="POST" action="{{ route('student.homework.submit', $h) }}" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;background:#F5F7F5;border-radius:12px;padding:14px">
                        @csrf
                        <div class="field" style="flex:1 1 240px"><label>Your answer (file)</label><input class="in" type="file" name="file" required style="padding:10px 14px;background:#fff"></div>
                        <div class="field" style="flex:2 1 260px"><label>Note to teacher (optional)</label><input class="in" name="note" maxlength="2000" placeholder="Anything your teacher should know"></div>
                        <button class="btn btn-p">Submit</button>
                    </form>
                </div>
            @empty
                <div class="empty">Nothing to do. Nice work!</div>
            @endforelse
        </div>
    </section>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Handed in</h2></div>
        <div style="padding:6px 22px 14px">
            @forelse ($done as $h)
                @php
                    $b = $h->badge();
                @endphp
                <div class="rowline" style="flex-direction:column;align-items:stretch;gap:8px">
                    <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:space-between">
                        <div><div style="font-weight:700;font-size:15px">{{ $h->title }}</div><div class="muted" style="font-size:13px">Submitted {{ $h->submitted_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}</div></div>
                        <span class="pill {{ $b[0] }}" style="align-self:flex-start">{{ $b[1] }}</span>
                    </div>
                    @if ($h->feedback)<div class="banner" style="background:#F3FAF5;border:1px solid #CFE8D6"><x-icon name="check" /><div><b>Teacher feedback</b><div style="white-space:pre-line;margin-top:4px">{{ $h->feedback }}</div></div></div>@endif
                </div>
            @empty
                <div class="empty">Nothing handed in yet.</div>
            @endforelse
        </div>
    </section>

    <section class="card" style="display:flex;flex-direction:column;gap:16px;max-width:760px">
        <div>
            <h2 style="font-size:17px;font-weight:700">Upload your school homework</h2>
            <p class="muted" style="margin:4px 0 0;font-size:13px">Stuck on something from school? Send it here and your teacher will help in class.</p>
        </div>
        <form method="POST" action="{{ route('student.homework.school') }}" enctype="multipart/form-data" class="form-grid">
            @csrf
            <div class="field full"><label for="stitle">What is it?</label><input class="in" id="stitle" name="title" value="{{ old('title') }}" placeholder="e.g. Maths chapter 5 questions" required><x-input-error :messages="$errors->get('title')" /></div>
            <div class="field"><label for="sfile">File</label><input class="in" type="file" id="sfile" name="file" required style="padding:10px 14px"><x-input-error :messages="$errors->get('file')" /></div>
            <div class="field"><label for="snote">Note (optional)</label><input class="in" id="snote" name="note" value="{{ old('note') }}" maxlength="2000"></div>
            <div class="full" style="display:flex;justify-content:flex-end"><button class="btn btn-p">Upload</button></div>
        </form>
        @if ($school->count())
            <div style="border-top:1px solid #EEF2EF;padding-top:10px">
                @foreach ($school as $h)
                    @php
                        $b = $h->badge();
                    @endphp
                    <div class="rowline" style="flex-direction:column;align-items:stretch;gap:6px">
                        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><b style="font-size:14px">{{ $h->title }}</b><span class="pill {{ $b[0] }}">{{ $b[1] }}</span></div>
                        @if ($h->feedback)<div class="muted" style="font-size:13px;white-space:pre-line"><b>Teacher:</b> {{ $h->feedback }}</div>@endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-app-layout>
