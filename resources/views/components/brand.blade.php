@props(['dark' => false, 'size' => 38])
@php
    $name = config('app.name', 'The Learning Solutions');
    $mark = collect(preg_split('/\s+/', trim($name)))
        ->reject(fn ($w) => in_array(strtolower($w), ['the', 'a', 'an'], true))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div {{ $attributes->merge(['class' => 'brand' . ($dark ? ' brand-dark' : '')]) }}>
    <span class="brand-mark" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.4) }}px">{{ $mark }}</span>
    <span class="brand-name">{{ $name }}</span>
</div>
