@extends('emails.layout')
@section('content')
    <h2 style="margin:0 0 8px;font-size:20px">Hi {{ \Illuminate\Support\Str::of($to->name)->before(' ') }},</h2>
    @if ($kind === 'cancelled')
        <p style="margin:0 0 14px">Your <b>{{ $class->subject }}</b> class with {{ $other->name }} has been <b>cancelled</b>. No class was deducted.</p>
        <p style="color:#56625B;margin:0 0 14px">It was planned for {{ $when->format('l, d M Y, H:i') }} ({{ $tz }}).</p>
    @else
        <p style="margin:0 0 14px">Your <b>{{ $class->subject }}</b> class with {{ $other->name }} has been <b>rescheduled</b>.</p>
        <table style="border-collapse:collapse;width:100%;margin-bottom:16px">
            <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">New time</td><td style="padding:10px;border:1px solid #E3E8E4"><b>{{ $when->format('l, d M Y, H:i') }}</b> ({{ $tz }})</td></tr>
            <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Length</td><td style="padding:10px;border:1px solid #E3E8E4">{{ $class->duration_minutes }} minutes</td></tr>
        </table>
    @endif
    <p style="margin:0"><a href="{{ route('login') }}" style="display:inline-block;background:#157A34;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">Open the portal</a></p>
@endsection
