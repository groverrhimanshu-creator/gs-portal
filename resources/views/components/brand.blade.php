@props(['dark' => false, 'size' => 38, 'stacked' => false])
@php
    $name = config('app.name', 'The Learning Solutions');
    $mark = collect(preg_split('/\s+/', trim($name)))
        ->reject(fn ($w) => in_array(strtolower($w), ['the', 'a', 'an'], true))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    // Drop the client's logo at public/images/logo.png and it replaces the letter mark everywhere.
    $logo = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null;
@endphp
<div {{ $attributes->merge(['class' => 'brand' . ($dark ? ' brand-dark' : '') . ($stacked ? ' brand-stacked' : '')]) }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="{{ $name }}" class="brand-logo">
    @else
        <span class="brand-mark" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.4) }}px">{{ $mark }}</span>
    @endif
    <span class="brand-name">{{ $name }}</span>
</div>
