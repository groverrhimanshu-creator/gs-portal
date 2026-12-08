<x-app-layout title="Assign homework" subtitle="The student sees it on their Homework page">
    <x-slot name="actions"><a href="{{ route('teacher.homework.index') }}" class="btn btn-s"><x-icon name="back" /> Back</a></x-slot>

    <form method="POST" action="{{ route('teacher.homework.store') }}" enctype="multipart/form-data" class="card" style="max-width:760px;display:flex;flex-direction:column;gap:22px">
        @csrf
        <div class="form-grid">
            <div class="field full">
                <label for="student_id">Student</label>
                <select class="in" id="student_id" name="student_id" required>
                    <option value="">Choose student</option>
                    @foreach ($students as $s)<option value="{{ $s->id }}" @selected(old('student_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
                <x-input-error :messages="$errors->get('student_id')" />
            </div>
            <div class="field full"><label for="title">Title</label><input class="in" id="title" name="title" value="{{ old('title') }}" placeholder="e.g. Fractions worksheet 3" required><x-input-error :messages="$errors->get('title')" /></div>
            <div class="field full"><label for="instructions">Instructions (optional)</label><textarea class="in" id="instructions" name="instructions" rows="4" style="padding:12px 14px;min-height:110px">{{ old('instructions') }}</textarea></div>
            <div class="field"><label for="due_date">Due date (optional)</label><input class="in" type="date" id="due_date" name="due_date" value="{{ old('due_date') }}"><x-input-error :messages="$errors->get('due_date')" /></div>
            <div class="field"><label for="file">Attach a file (optional)</label><input class="in" type="file" id="file" name="file" style="padding:10px 14px"><x-input-error :messages="$errors->get('file')" /><p class="hint">PDF, Word, PowerPoint, Excel, image, zip. Up to 10 MB.</p></div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px">
            <a href="{{ route('teacher.homework.index') }}" class="btn btn-s">Cancel</a>
            <button class="btn btn-p">Send homework</button>
        </div>
    </form>
</x-app-layout>
