<x-app-layout title="Logins created" subtitle="Save the list now. The passwords are shown only on this page">
    <x-slot name="actions"><a href="{{ route('admin.users.index', ['tab' => $role === 'teacher' ? 'teachers' : 'students']) }}" class="btn btn-s">Go to the list</a></x-slot>

    <div class="flash ok" role="status"><x-icon name="check" /> {{ count($credentials) }} {{ $role }} {{ str('login')->plural(count($credentials)) }} created. Each person must choose a new password at first sign-in.</div>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" id="dl" class="btn btn-p">Download login list (Excel/CSV)</button>
        <button type="button" onclick="window.print()" class="btn btn-s">Print</button>
    </div>
    <p class="hint" style="margin:0">If you leave this page the passwords cannot be shown again. You can always make a new one with Manage, then Reset password.</p>

    <section class="card" style="padding:0">
        <div class="scroll">
            <table class="tbl" style="min-width:560px">
                <thead><tr><th>Name</th><th>Login ID</th><th>Temporary password</th><th>To check</th></tr></thead>
                <tbody>
                @foreach ($credentials as $c)
                    <tr>
                        <td style="font-weight:600">{{ $c['name'] }}</td>
                        <td><code>{{ $c['username'] }}</code></td>
                        <td><code>{{ $c['password'] }}</code></td>
                        <td class="muted" style="font-size:12px">{{ $c['notes'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <script>
        (function () {
            var rows = @json($credentials);
            document.getElementById('dl').addEventListener('click', function () {
                var q = function (v) { v = v == null ? '' : String(v); return '"' + v.replace(/"/g, '""') + '"'; };
                var lines = [['Name', 'Login ID', 'Temporary password', 'Grade', 'Country', 'Time zone', 'Check'].map(q).join(',')];
                rows.forEach(function (r) { lines.push([r.name, r.username, r.password, r.grade, r.country, r.timezone, r.notes].map(q).join(',')); });
                var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'logins-{{ $role }}s.csv';
                document.body.appendChild(a); a.click(); a.remove();
            });
        })();
    </script>
</x-app-layout>
