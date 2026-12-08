@props(['label', 'value', 'note' => null, 'icon' => 'users', 'tone' => 'green'])
@php
    $tones = [
        'green' => ['#E3F4E8', '#157A34'],
        'red'   => ['#FDECEC', '#B42318'],
        'amber' => ['#FFF4DB', '#7A4A00'],
        'blue'  => ['#E8EEFD', '#1D3FAE'],
    ];
    [$bg, $fg] = $tones[$tone] ?? $tones['green'];
@endphp
<div class="card stat" style="display:flex;gap:16px;align-items:flex-start">
    <span class="chip" style="background:{{ $bg }};color:{{ $fg }}"><x-icon :name="$icon" /></span>
    <div>
        <div class="muted" style="font-size:13px;font-weight:600">{{ $label }}</div>
        <div class="num">{{ $value }}</div>
        @if ($note)<div class="muted" style="font-size:12px;margin-top:2px">{{ $note }}</div>@endif
    </div>
</div>
