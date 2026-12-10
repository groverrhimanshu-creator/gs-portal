<x-app-layout title="Coordinators" subtitle="Only the head coordinator sees this page">
    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl" style="min-width:560px">
                <thead><tr><th>Name</th><th>Login ID</th><th>Role</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach ($coordinators as $c)
                    <tr>
                        <td><div style="display:flex;align-items:center;gap:12px"><x-avatar :user="$c" /><div><b>{{ $c->name }}</b><div class="muted" style="font-size:12px">{{ $c->email }}</div></div></div></td>
                        <td>{{ $c->username }}</td>
                        <td><span class="pill {{ $c->is_head ? 'ok' : 'mute' }}">{{ $c->is_head ? 'Head coordinator' : 'Coordinator' }}</span></td>
                        <td><span class="pill {{ $c->is_active ? 'ok' : 'mute' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td style="text-align:right">
                            @unless ($c->is_head)
                                <div style="display:inline-flex;gap:8px">
                                    <form method="POST" action="{{ route('admin.coordinators.reset', $c) }}" data-confirm="A new temporary password will be created for {{ $c->name }}." data-confirm-title="Reset password?" data-confirm-btn="Yes, reset it">@csrf<button class="btn btn-s btn-sm">Reset password</button></form>
                                    <form method="POST" action="{{ route('admin.coordinators.toggle', $c) }}" @if($c->is_active) data-confirm="{{ $c->name }} will be signed out and cannot log in." data-confirm-title="Deactivate?" data-confirm-btn="Yes, deactivate" data-danger="1" @endif>@csrf<button class="btn {{ $c->is_active ? 'btn-d' : 'btn-s' }} btn-sm">{{ $c->is_active ? 'Deactivate' : 'Activate' }}</button></form>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" action="{{ route('admin.coordinators.store') }}" class="card" style="max-width:820px;display:flex;flex-direction:column;gap:20px">
        @csrf
        <div><h2 style="font-size:17px;font-weight:700">Add a coordinator</h2>
            <p class="muted" style="margin:4px 0 0;font-size:13px">Coordinators can schedule classes, add students and teachers, and see reports. Payments, imports and this page stay with the head coordinator.</p></div>
        <div class="form-grid">
            <div class="field"><x-input-label for="name" value="Full name" /><x-text-input id="name" name="name" :value="old('name')" required /><x-input-error :messages="$errors->get('name')" /></div>
            <div class="field"><x-input-label for="email" value="Email" /><x-text-input id="email" type="email" name="email" :value="old('email')" required /><x-input-error :messages="$errors->get('email')" /></div>
            <div class="field"><x-input-label for="timezone" value="Time zone" />
                <select id="timezone" name="timezone" class="in">@foreach ($timezones as $tz => $label)<option value="{{ $tz }}" @selected(old('timezone', 'Asia/Kolkata') === $tz)>{{ $label }}</option>@endforeach</select></div>
        </div>
        <div style="display:flex;justify-content:flex-end"><button class="btn btn-p">Add coordinator</button></div>
    </form>
</x-app-layout>
