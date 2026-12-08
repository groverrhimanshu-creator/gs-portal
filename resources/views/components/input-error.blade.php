@props(['messages'])
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'err']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
