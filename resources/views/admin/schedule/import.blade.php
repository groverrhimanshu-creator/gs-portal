<x-app-layout title="Upload schedule" subtitle="Excel (.xlsx) or CSV. You will see a preview before anything is saved">
    <x-slot name="actions"><a href="{{ route('admin.schedule.index') }}" class="btn btn-s"><x-icon name="back" /> Back</a></x-slot>

    <form method="POST" action="{{ route('admin.schedule.import.parse') }}" enctype="multipart/form-data" class="card" style="max-width:820px;display:flex;flex-direction:column;gap:22px">
        @csrf
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between">
            <div><h2 style="font-size:17px;font-weight:700">Step 1 of 2: choose the file</h2>
                <p class="muted" style="margin:4px 0 0;font-size:13px">Columns: student_email, teacher_email (optional), subject, date (YYYY-MM-DD), time (24-hour HH:MM), duration (minutes, optional).</p></div>
            <a class="btn btn-s btn-sm" href="{{ route('admin.schedule.import.template') }}">Download template</a>
        </div>

        <div class="field">
            <label for="file">File</label>
            <input class="in" type="file" id="file" name="file" accept=".csv,.txt,.xlsx,.xls" required style="padding:10px 14px">
            <x-input-error :messages="$errors->get('file')" />
            @unless ($hasXlsx)<p class="hint">Only CSV works right now. For .xlsx run <code>composer require phpoffice/phpspreadsheet</code> once.</p>@endunless
        </div>

        <div class="field">
            <label>Times in the file are in</label>
            <div class="opts">
                <x-opt name="tz_mode" value="admin" label="My time zone" :hint="str_replace('_', ' ', auth()->user()->timezone)" checked />
                <x-opt name="tz_mode" value="student" label="Each student's own time zone" hint="Best when you wrote the student's local time" />
            </div>
        </div>
        <label class="chk"><input type="checkbox" name="override" value="1"> Allow classes with less than {{ \App\Models\ClassSession::LOCK_HOURS }} hours notice</label>

        <div style="display:flex;justify-content:flex-end"><button class="btn btn-p">Check file</button></div>
    </form>
</x-app-layout>
