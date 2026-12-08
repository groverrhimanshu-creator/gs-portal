@php
    $b = $hw->badge();
@endphp
<x-app-layout :title="$hw->title" :subtitle="$hw->student->name . ($hw->type === 'school' ? ' · school homework' : ' · assigned homework')">
    <x-slot name="actions"><a href="{{ route('teacher.homework.index') }}" class="btn btn-s"><x-icon name="back" /> Back</a></x-slot>

    <section class="card" style="display:flex;flex-direction:column;gap:14px">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:space-between">
            <h2 style="font-size:17px;font-weight:700">{{ $hw->type === 'school' ? 'What the student sent' : 'What you assigned' }}</h2>
            <span class="pill {{ $b[0] }}">{{ $b[1] }}</span>
        </div>
        @if ($hw->instructions)<p style="margin:0;font-size:14px;line-height:1.6;white-space:pre-line">{{ $hw->instructions }}</p>@endif
        <div class="muted" style="font-size:13px">Due: {{ $hw->due_date ? $hw->due_date->format('d M Y') : 'no date' }}</div>
        @if ($hw->attachment_path)
            <div><a class="btn btn-s btn-sm" href="{{ route('homework.file', [$hw, 'attachment']) }}"><x-icon name="book" :size="16" /> {{ $hw->attachment_name ?: 'Download file' }}</a></div>
        @endif
    </section>

    @if ($hw->type === 'assigned')
        <section class="card" style="display:flex;flex-direction:column;gap:14px">
            <h2 style="font-size:17px;font-weight:700">Student's answer</h2>
            @if ($hw->submission_path)
                <div class="muted" style="font-size:13px">Submitted {{ $hw->submitted_at->timezone(auth()->user()->timezone)->format('d M Y, H:i') }}@if($hw->due_date && $hw->submitted_at->gt($hw->due_date->copy()->endOfDay())) · <span class="t-bad">after the due date</span>@endif</div>
                @if ($hw->submission_note)<p style="margin:0;font-size:14px;line-height:1.6;white-space:pre-line">{{ $hw->submission_note }}</p>@endif
                <div><a class="btn btn-s btn-sm" href="{{ route('homework.file', [$hw, 'submission']) }}"><x-icon name="book" :size="16" /> {{ $hw->submission_name ?: 'Download answer' }}</a></div>
            @else
                <div class="empty" style="padding:20px 0;text-align:left">Not submitted yet.</div>
            @endif
        </section>
    @endif

    @if ($hw->status !== 'assigned')
        <form method="POST" action="{{ route('teacher.homework.review', $hw) }}" class="card" style="display:flex;flex-direction:column;gap:14px;max-width:760px">
            @csrf
            <h2 style="font-size:17px;font-weight:700">{{ $hw->status === 'reviewed' ? 'Your feedback' : 'Give feedback' }}</h2>
            <div class="field">
                <textarea class="in" name="feedback" rows="5" style="padding:12px 14px;min-height:120px" placeholder="What went well, what to practise next" required>{{ old('feedback', $hw->feedback) }}</textarea>
                <x-input-error :messages="$errors->get('feedback')" />
            </div>
            <div style="display:flex;justify-content:flex-end"><button class="btn btn-p"><x-icon name="check" /> {{ $hw->status === 'reviewed' ? 'Update feedback' : 'Save and mark reviewed' }}</button></div>
        </form>
    @endif
</x-app-layout>
