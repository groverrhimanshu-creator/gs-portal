<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F2A1A">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23157A34'/%3E%3Cpath d='M10 8v13h9' fill='none' stroke='white' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <title>Sign in · {{ config('app.name', 'The Learning Solutions') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=3">
</head>
<body>
<div class="auth">
    <section class="hero">
        <x-brand :dark="true" :size="44" />
        <div style="max-width:480px">
            <h1 style="font-size:42px;line-height:1.12;font-weight:800;letter-spacing:-.02em">Every class, every student, one place.</h1>
            <p style="margin:16px 0 0;font-size:16px;line-height:1.65;color:#C6D8CC">Schedules in each family's own time zone, attendance that tracks itself, and simple class renewals.</p>
            <div class="hero-feat">
                <div><span class="tick"><x-icon name="video" :size="16" /></span><span><b style="color:#fff">One-click join.</b> Your class link opens right when it should.</span></div>
                <div><span class="tick"><x-icon name="book" :size="16" /></span><span><b style="color:#fff">Homework and recordings</b> kept with every lesson.</span></div>
                <div><span class="tick"><x-icon name="card" :size="16" /></span><span><b style="color:#fff">Pay as you go.</b> Buy classes by card, see what is left at a glance.</span></div>
            </div>
        </div>
        <div class="hero-regions"><span>USA</span><span>Canada</span><span>UK</span><span>Australia</span><span>India</span></div>
    </section>

    <section class="formside">
        <form method="POST" action="{{ route('login') }}" class="formbox">
            @csrf
            <div>
                <h2 style="font-size:28px;font-weight:800">Sign in</h2>
                <p class="muted" style="margin:6px 0 0;font-size:15px">Use the login ID sent to your email.</p>
            </div>

            <x-auth-session-status :status="session('status')" />

            <div class="field">
                <x-input-label for="email" value="Login ID or email" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="you@example.com" />
                <x-input-error :messages="$errors->get('email')" />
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
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>

            <button class="btn btn-p btn-lg">Sign in</button>

            <p class="hint" style="text-align:center;margin:0">Need an account? Your coordinator creates logins for students and teachers.</p>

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
<script src="{{ asset('js/portal.js') }}?v=2"></script>
</body>
</html>
