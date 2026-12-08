@php
    $u = auth()->user();
    $roleLabel = ['admin' => 'Head coordinator', 'teacher' => 'Teacher', 'student' => 'Student'][$u->role] ?? ucfirst($u->role);
@endphp
<x-app-layout title="My profile" subtitle="Change your password here. Other details are managed by your coordinator">
    <section class="card" style="max-width:760px;display:flex;flex-direction:column;gap:18px">
        <div style="display:flex;align-items:center;gap:14px">
            <x-avatar :user="$u" :size="52" />
            <div><div style="font-size:18px;font-weight:800">{{ $u->name }}</div><div class="muted" style="font-size:13px">{{ $roleLabel }}</div></div>
        </div>
        <div class="form-grid">
            <div class="field"><label>Login ID (email)</label><input class="in" value="{{ $u->email }}" disabled></div>
            <div class="field"><label>Time zone</label><input class="in" value="{{ str_replace('_', ' ', $u->timezone) }}" disabled></div>
        </div>
        <p class="hint" style="margin:0">To change your name, email or time zone, please ask your coordinator.</p>
    </section>

    <section class="card" style="max-width:760px">
        @include('profile.partials.update-password-form')
    </section>
</x-app-layout>
