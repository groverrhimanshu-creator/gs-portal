@props(['c', 'viewer', 'detail' => false])
@if ($c->isRescheduled())
    @php
        $tz = $viewer->timezone ?: 'UTC';
        $was = $c->original_starts_at ? $c->original_starts_at->copy()->timezone($tz)->format('D d M, H:i') : null;
    @endphp
    <span class="pill" style="background:#EEE8FF;color:#4B2FB0" @if($was) title="Originally booked for {{ $was }}" @endif>Rescheduled{{ $c->reschedule_count > 1 ? ' x' . $c->reschedule_count : '' }}</span>
    @if ($detail && $was)<span class="muted" style="font-size:12px;width:100%;text-align:right">was {{ $was }}</span>@endif
@endif
