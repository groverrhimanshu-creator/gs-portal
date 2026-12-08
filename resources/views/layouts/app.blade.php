@php
    $title = $attributes->get('title');
    $subtitle = $attributes->get('subtitle');
    $u = auth()->user();
    $nav = match ($u->role) {
        'admin' => [
            ['Dashboard', 'home', route('admin.dashboard'), request()->routeIs('admin.dashboard')],
            ['Students & teachers', 'users', route('admin.users.index'), request()->routeIs('admin.users.*')],
            ['Schedule', 'calendar', route('admin.schedule.index'), request()->routeIs('admin.schedule.*')],
            ['Homework', 'book', route('admin.homework.index'), request()->routeIs('admin.homework.*')],
            ['Payments', 'card', route('admin.payments.index'), request()->routeIs('admin.payments.*')],
            ['Reports', 'chart', route('admin.reports.index'), request()->routeIs('admin.reports.*')],
        ],
        'teacher' => [
            ['My classes', 'home', route('teacher.dashboard'), request()->routeIs('teacher.dashboard')],
            ['Homework', 'book', route('teacher.homework.index'), request()->routeIs('teacher.homework.*')],
            ['Performance', 'chart', route('teacher.performance'), request()->routeIs('teacher.performance')],
        ],
        default => [
            ['Home', 'home', route('student.dashboard'), request()->routeIs('student.dashboard')],
            ['Homework', 'book', route('student.homework.index'), request()->routeIs('student.homework.*')],
            ['Recordings', 'video', route('student.recordings'), request()->routeIs('student.recordings')],
            ['Billing', 'card', route('student.billing.index'), request()->routeIs('student.billing.*')],
        ],
    };
    $roleLabel = ['admin' => 'Head coordinator', 'teacher' => 'Teacher', 'student' => 'Student'][$u->role] ?? ucfirst($u->role);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#157A34">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23157A34'/%3E%3Cpath d='M10 8v13h9' fill='none' stroke='white' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <title>{{ $title ? $title . ' · ' : '' }}{{ config('app.name', 'The Learning Solutions') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=3">
</head>
<body>
<div class="shell">
    <aside class="side">
        <a href="{{ route('dashboard') }}" class="brand-link" aria-label="Home"><x-brand /></a>
        <div class="lbl" style="padding:22px 14px 8px">Menu</div>
        <nav aria-label="Main menu" style="display:flex;flex-direction:column;gap:4px">
            @foreach ($nav as [$label, $icon, $href, $on])
                @if ($href)
                    <a href="{{ $href }}" class="nav {{ $on ? 'on' : '' }}" @if($on) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                @else
                    <span class="nav off" aria-disabled="true"><x-icon :name="$icon" />{{ $label }}<span class="soon">Soon</span></span>
                @endif
            @endforeach
        </nav>
        <div style="flex:1;min-height:24px"></div>
        <div class="usercard">
            <x-avatar :user="$u" />
            <a href="{{ route('profile.edit') }}" style="flex:1;min-width:0;text-decoration:none;color:inherit" title="My profile">
                <div style="font-weight:700;font-size:14px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $u->name }}</div>
                <div class="muted" style="font-size:12px">{{ $roleLabel }}</div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="iconbtn" style="border:0" aria-label="Sign out" title="Sign out"><x-icon name="logout" /></button>
            </form>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <div class="mainwrap">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0">
                <button type="button" class="iconbtn menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
            <div style="min-width:0">
                @isset($header)
                    {{ $header }}
                @else
                    <h1 style="font-size:22px;font-weight:800">{{ $title }}</h1>
                @endisset
                <div class="muted" style="font-size:13px;margin-top:2px;display:inline-flex;align-items:center;gap:6px">
                    <x-icon name="globe" :size="14" /> {{ $subtitle ?? 'Times shown in ' . str_replace('_', ' ', $u->timezone) }}
                </div>
            </div>
            </div>
            @isset($actions)
                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">{{ $actions }}</div>
            @endisset
        </header>

        <main class="content">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="{{ asset('js/portal.js') }}?v=2"></script>
</body>
</html>
