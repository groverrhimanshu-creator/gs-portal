@php($isStudent = $role === 'student')
@php($f = fn ($key, $default = '') => old($key, $user->{$key} ?? $default))

<div class="form-grid">
    <div class="field full">
        <x-input-label for="name" value="Full name" />
        <x-text-input id="name" name="name"  :value="$f('name')" required />
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div class="field">
        <x-input-label for="username" value="Login ID" />
        <x-text-input id="username" name="username" :value="$f('username')" placeholder="Leave empty to use the name, e.g. neha.parihar" autocapitalize="none" />
        <p class="hint">Letters, numbers, dot, dash. They can also type their name with spaces.</p>
        <x-input-error :messages="$errors->get('username')" />
    </div>

    <div class="field">
        <x-input-label for="email" value="Email (optional)" />
        <x-text-input id="email" type="email" name="email"  :value="$f('email')" />
        <p class="hint">Needed only for email reminders and receipts.</p>
        <x-input-error :messages="$errors->get('email')" />
    </div>

    <div class="field">
        <x-input-label for="phone" value="Phone (optional)" />
        <x-text-input id="phone" name="phone"  :value="$f('phone')" />
    </div>

    @if ($isStudent)
        <div class="field">
            <x-input-label for="timezone" value="Student's time zone" />
            <select id="timezone" name="timezone" class="in" required>
                @unless ($user->exists)<option value="">Select the student's time zone</option>@endunless
                @foreach ($timezones as $tz => $label)
                    <option value="{{ $tz }}" @selected($f('timezone', '') === $tz)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="hint">Class times are shown to the student in this time zone.</p>
            <x-input-error :messages="$errors->get('timezone')" />
        </div>
    @else
        <div class="field">
            <x-input-label for="tz_fixed" value="Time zone" />
            <input class="in" id="tz_fixed" value="India (IST), the same for every teacher" disabled>
            <input type="hidden" name="timezone" value="Asia/Kolkata">
        </div>
    @endif

    @if ($isStudent)
        <div class="field">
            <x-input-label for="country" value="Country" />
            <select id="country" name="country" class="in">
                @foreach ($countries as $code => $label)
                    <option value="{{ $code }}" @selected($f('country', 'CA') === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <x-input-label for="grade" value="Grade" />
            <x-text-input id="grade" name="grade"  :value="$f('grade')" placeholder="e.g. Grade 7" />
        </div>

        <div class="field">
            <x-input-label for="currency" value="Currency" />
            <select id="currency" name="currency" class="in">
                @foreach (['USD', 'CAD'] as $c)
                    <option value="{{ $c }}" @selected($f('currency', 'CAD') === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <x-input-label for="price_per_class" value="Price per class" />
            <x-text-input id="price_per_class" type="number" step="0.01" min="0.01" name="price_per_class"  :value="$f('price_per_class')" placeholder="e.g. 13.00" :required="!$user->exists" />
            @if ($user->exists && !$user->price_per_class)<p class="hint">Not set yet. Set it before this student pays.</p>@endif
            <x-input-error :messages="$errors->get('price_per_class')" />
        </div>

        <div class="field full">
            <x-input-label for="teacher_id" value="Teacher" />
            <select id="teacher_id" name="teacher_id" class="in">
                <option value="">Not assigned</option>
                @foreach ($teachers as $t)
                    <option value="{{ $t->id }}" @selected((string) $f('teacher_id') === (string) $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>
        </div>

        @if (!$user->exists)
            <div class="field full">
                <x-input-label for="opening_classes" value="Opening classes (optional)" />
                <x-text-input id="opening_classes" type="number" min="0" name="opening_classes"  :value="old('opening_classes', 0)" />
                <p class="hint">For students who already paid outside the portal.</p>
            </div>
        @endif
    @else
        <div class="field full">
            <x-input-label for="subjects" value="Subjects" />
            <x-text-input id="subjects" name="subjects"  :value="$f('subjects')" placeholder="e.g. Maths, Physics" />
        </div>
    @endif

    @if (!$user->exists)
        <label class="chk full">
            <input type="hidden" name="send_email" value="0">
            <input type="checkbox" name="send_email" value="1" checked >
            Also email the login (only if an email address is entered)
        </label>
    @endif
</div>
