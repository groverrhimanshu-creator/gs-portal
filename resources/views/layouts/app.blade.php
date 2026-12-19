@php
    $title = $attributes->get('title');
    $subtitle = $attributes->get('subtitle');
    $u = auth()->user();
    $pendingEt = 0;
    if ($u->role === 'admin') {
        try { $pendingEt = \App\Models\EtransferPayment::where('status', 'pending')->count(); } catch (\Throwable $e) { $pendingEt = 0; }
    }
    $onUsers = request()->routeIs('admin.users.*');
    $teacherTab = request('tab') === 'teachers' || request('role') === 'teacher' || (request()->routeIs('admin.users.edit') && optional(request()->route('user'))->role === 'teacher');
    $nav = match ($u->role) {
        'admin' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'href' => route('admin.dashboard'), 'on' => request()->routeIs('admin.dashboard')],
            ['label' => 'People', 'icon' => 'users', 'children' => [
                ['label' => 'Students', 'href' => route('admin.users.index', ['tab' => 'students']), 'on' => $onUsers && !$teacherTab],
                ['label' => 'Teachers', 'href' => route('admin.users.index', ['tab' => 'teachers']), 'on' => $onUsers && $teacherTab],
                ...($u->isHead() ? [['label' => 'Import list', 'href' => route('admin.people.import'), 'on' => request()->routeIs('admin.people.*')]] : []),
            ]],
            ['label' => 'Classes', 'icon' => 'calendar', 'children' => [
                ['label' => 'Schedule', 'href' => route('admin.schedule.index'), 'on' => request()->routeIs('admin.schedule.index', 'admin.schedule.edit')],
                ['label' => 'Add class', 'href' => route('admin.schedule.create'), 'on' => request()->routeIs('admin.schedule.create')],
                ['label' => 'Upload schedule', 'href' => route('admin.schedule.import'), 'on' => request()->routeIs('admin.schedule.import*')],
            ]],
            ['label' => 'Homework', 'icon' => 'book', 'href' => route('admin.homework.index'), 'on' => request()->routeIs('admin.homework.*')],
            ['label' => 'Payments' . ($pendingEt ? ' (' . $pendingEt . ')' : ''), 'icon' => 'card', 'href' => route('admin.payments.index'), 'on' => request()->routeIs('admin.payments.*')],
            ['label' => 'Feedback', 'icon' => 'check', 'href' => route('admin.feedback.index'), 'on' => request()->routeIs('admin.feedback.*')],
            ['label' => 'Reports', 'icon' => 'chart', 'href' => route('admin.reports.index'), 'on' => request()->routeIs('admin.reports.*')],
            ...($u->isHead() ? [['label' => 'Coordinators', 'icon' => 'user', 'href' => route('admin.coordinators.index'), 'on' => request()->routeIs('admin.coordinators.*')]] : []),
        ],
        'teacher' => [
            ['label' => 'My classes', 'icon' => 'home', 'href' => route('teacher.dashboard'), 'on' => request()->routeIs('teacher.dashboard')],
            ['label' => 'Homework', 'icon' => 'book', 'children' => [
                ['label' => 'All homework', 'href' => route('teacher.homework.index'), 'on' => request()->routeIs('teacher.homework.index', 'teacher.homework.show')],
                ['label' => 'Assign homework', 'href' => route('teacher.homework.create'), 'on' => request()->routeIs('teacher.homework.create')],
            ]],
            ['label' => 'Performance', 'icon' => 'chart', 'href' => route('teacher.performance'), 'on' => request()->routeIs('teacher.performance')],
        ],
        default => [
            ['label' => 'Home', 'icon' => 'home', 'href' => route('student.dashboard'), 'on' => request()->routeIs('student.dashboard')],
            ['label' => 'Homework', 'icon' => 'book', 'href' => route('student.homework.index'), 'on' => request()->routeIs('student.homework.*')],
            ['label' => 'Recordings', 'icon' => 'video', 'href' => route('student.recordings'), 'on' => request()->routeIs('student.recordings')],
            ['label' => 'Billing', 'icon' => 'card', 'href' => route('student.billing.index'), 'on' => request()->routeIs('student.billing.*')],
        ],
    };
    $roleLabel = ['admin' => $u->is_head ? 'Head coordinator' : 'Coordinator', 'teacher' => 'Teacher', 'student' => 'Student'][$u->role] ?? ucfirst($u->role);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <script>try{if(localStorage.getItem('ls_side')==='1'&&window.innerWidth>=900)document.documentElement.classList.add('side-collapsed')}catch(e){}</script>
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
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=5">
</head>
<body>
<div class="shell">
    <aside class="side" id="side">
        <a href="{{ route('dashboard') }}" class="brand-link" aria-label="Home"><x-brand :stacked="true" :size="50" /></a>
        <nav aria-label="Main menu" class="sidenav">
            @foreach ($nav as $item)
                @if (isset($item['children']))
                    @php
                        $open = collect($item['children'])->contains(fn ($c) => $c['on']);
                    @endphp
                    <div class="grp {{ $open ? 'open has-active' : '' }}">
                        <button type="button" class="nav grp-btn" aria-expanded="{{ $open ? 'true' : 'false' }}" title="{{ $item['label'] }}">
                            <x-icon :name="$item['icon']" /><span class="lab">{{ $item['label'] }}</span><x-icon name="chevron" :size="16" class="chev" />
                        </button>
                        <div class="subwrap"><div class="sub">
                            @foreach ($item['children'] as $child)
                                <a href="{{ $child['href'] }}" class="{{ $child['on'] ? 'on' : '' }}" @if($child['on']) aria-current="page" @endif>{{ $child['label'] }}</a>
                            @endforeach
                        </div></div>
                    </div>
                @else
                    <a href="{{ $item['href'] }}" class="nav {{ $item['on'] ? 'on' : '' }}" title="{{ $item['label'] }}" @if($item['on']) aria-current="page" @endif><x-icon :name="$item['icon']" /><span class="lab">{{ $item['label'] }}</span></a>
                @endif
            @endforeach
        </nav>
        <div style="flex:1;min-height:24px"></div>
        <div class="usercard">
            <x-avatar :user="$u" />
            <a href="{{ route('profile.edit') }}" class="uinfo" title="My profile">
                <div class="uname">{{ $u->name }}</div>
                <div class="urole">{{ $roleLabel }}</div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="ulogout">
                @csrf
                <button class="iconbtn" aria-label="Sign out" title="Sign out"><x-icon name="logout" /></button>
            </form>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <div class="mainwrap">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0">
                <button type="button" class="iconbtn menu-btn" id="menuBtn" aria-label="Toggle menu" aria-expanded="false" title="Toggle menu"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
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
<script src="{{ asset('js/portal.js') }}?v=3"></script>
</body>
</html>
