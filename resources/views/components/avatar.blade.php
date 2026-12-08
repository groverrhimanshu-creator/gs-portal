@props(['user', 'size' => 36])
@php
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $colors = match ($user->role) {
        'admin'   => ['#E3F4E8', '#0E5A25'],
        'teacher' => ['#E8EEFD', '#1D3FAE'],
        default   => ['#FFF4DB', '#7A4A00'],
    };
@endphp
<span {{ $attributes->merge(['class' => 'av']) }} style="width:{{ $size }}px;height:{{ $size }}px;background:{{ $colors[0] }};color:{{ $colors[1] }}">{{ $initials }}</span>
