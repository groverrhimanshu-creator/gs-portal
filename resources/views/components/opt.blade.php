@props(['name', 'value', 'label', 'hint' => null, 'checked' => false])
<label class="opt">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked)>
    <span class="dot"></span>
    <span>{{ $label }}@if ($hint)<small>{{ $hint }}</small>@endif</span>
</label>
