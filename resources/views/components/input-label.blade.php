@props(['value'])
<label {{ $attributes->merge(['class' => 'lbl2']) }}>{{ $value ?? $slot }}</label>
