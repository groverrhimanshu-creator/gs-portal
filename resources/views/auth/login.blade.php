<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · {{ config('app.name', 'The Learning Solutions') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=1">
</head>
<body>
<div class="auth">
    <section class="hero">
        <div class="brandtag">{{ config('app.name', 'The Learning Solutions') }}</div>
        <div style="max-width:460px">
            <h1 style="font-size:40px;line-height:1.15;font-weight:800">Every class, every student, one place.</h1>
            <p style="margin:16px 0 0;font-size:16px;line-height:1.6;color:#C6D8CC">Schedules in each family's own time zone, attendance that tracks itself, and simple class renewals.</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:24px;font-size:14px;color:#C6D8CC">
            <span style="display:inline-flex;align-items:center;gap:8px"><x-icon name="clock" style="color:#6FD08C" /> Join with one click</span>
            <span style="display:inline-flex;align-items:center;gap:8px"><x-icon name="globe" style="color:#6FD08C" /> USA · Canada · UK · Australia · India</span>
        </div>
    </section>

    <section class="formside">
        <form method="POST" action="{{ route('login') }}" class="formbox">
            @csrf
            <div>
                <h2 style="font-size:28px;font-weight:800">Sign in</h2>
                <p class="muted" style="margin:6px 0 0;font-size:15px">Use the login ID and password shared by your coordinator.</p>
            </div>

            <x-auth-session-status :status="session('status')" />

            <div class="field">
                <x-input-label for="login" value="Login ID (your name or email)" />
                <x-text-input id="login" type="text" name="login" :value="old('login')" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="e.g. neha.parihar" />
                <x-input-error :messages="$errors->get('login')" />
            </div>

            <div class="field">
                <x-input-label for="password" value="Password" />
                <div style="position:relative">
                    <x-text-input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Your password" style="padding-right:52px" />
                    <button type="button" id="togglePw" aria-label="Show password" title="Show password" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);width:38px;height:38px;border:0;background:transparent;border-radius:8px;cursor:pointer;color:#56625B;display:flex;align-items:center;justify-content:center">
                        <svg id="eyeOn" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg id="eyeOff" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.7C3.9 8.5 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;font-size:14px;gap:12px;flex-wrap:wrap">
                <label class="chk"><input type="checkbox" name="remember" checked> Keep me signed in</label>
            </div>

            <button class="btn btn-p btn-lg">Sign in</button>

            <p class="hint" style="text-align:center;margin:0">Forgot your login or password? Please ask your coordinator.</p>

        </form>
    </section>
    <script>
        document.getElementById('togglePw').addEventListener('click', function () {
            var f = document.getElementById('password'), show = f.type === 'password';
            f.type = show ? 'text' : 'password';
            document.getElementById('eyeOn').style.display = show ? 'none' : '';
            document.getElementById('eyeOff').style.display = show ? '' : 'none';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    </script>
</div>
</body>
</html>
