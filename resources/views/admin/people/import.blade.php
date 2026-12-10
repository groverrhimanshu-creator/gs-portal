<x-app-layout title="Import people" subtitle="Create many student or teacher logins from an Excel or CSV list. You will see a preview first">
    <x-slot name="actions"><a href="{{ route('admin.users.index') }}" class="btn btn-s"><x-icon name="back" /> Back</a></x-slot>

    <form method="POST" action="{{ route('admin.people.import.preview') }}" enctype="multipart/form-data" class="card" style="max-width:820px;display:flex;flex-direction:column;gap:22px">
        @csrf
        <div class="field">
            <label>Who is in this file?</label>
            <div class="opts">
                <x-opt name="role" value="student" label="Students" hint="Columns: Student ID, Student Name, Grade, Country, Timezone, State/Province" :checked="$role === 'student'" />
                <x-opt name="role" value="teacher" label="Teachers" hint="Columns: Name (Email, Phone, Subjects optional)" :checked="$role === 'teacher'" />
            </div>
        </div>

        <div class="field">
            <label for="file">File</label>
            <input class="in" type="file" id="file" name="file" accept=".csv,.txt,.xlsx,.xls" required style="padding:10px 14px">
            <x-input-error :messages="$errors->get('file')" />
            @unless ($hasXlsx)<p class="hint">Only CSV works right now. For .xlsx run <code>composer require phpoffice/phpspreadsheet</code> once.</p>@endunless
        </div>

        <div class="card" style="background:var(--soft, #F3F8F4);box-shadow:none;font-size:13px;line-height:1.6">
            <b>How logins are made</b>
            <ul style="margin:6px 0 0 18px;padding:0">
                <li>Login ID is the person's name, e.g. <code>neha.parihar</code>. Typing <i>Neha Parihar</i> also works.</li>
                <li>Everyone gets a random temporary password and must choose their own at first sign-in.</li>
                <li>People without an email are fine. They just will not get email reminders.</li>
                <li>Anyone who already has a login (same Student ID or name) is skipped, so it is safe to upload an updated list.</li>
            </ul>
            <p style="margin:8px 0 0">
                <a class="lnk" href="{{ route('admin.people.import.template', ['role' => 'student']) }}">Student template</a> ·
                <a class="lnk" href="{{ route('admin.people.import.template', ['role' => 'teacher']) }}">Teacher template</a>
            </p>
        </div>

        <div style="display:flex;justify-content:flex-end"><button class="btn btn-p">Check file</button></div>
    </form>
</x-app-layout>
