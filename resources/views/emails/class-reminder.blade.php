@extends('emails.layout')
@section('content')
    <h2 style="margin:0 0 8px;font-size:20px">Hi {{ \Illuminate\Support\Str::of($to->name)->before(' ') }},</h2>
    <p style="margin:0 0 14px">Your <b>{{ $class->subject }}</b> class {{ $isStudent ? 'with ' . $other->name : 'with student ' . $other->name }} starts {{ $soon }}.</p>
    <table style="border-collapse:collapse;width:100%;margin-bottom:16px">
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">When</td><td style="padding:10px;border:1px solid #E3E8E4"><b>{{ $when->format('l, d M Y, H:i') }}</b> ({{ $tz }})</td></tr>
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Length</td><td style="padding:10px;border:1px solid #E3E8E4">{{ $class->duration_minutes }} minutes</td></tr>
    </table>
    @if ($isStudent && $to->classes_balance <= 0)
        <p style="background:#FDECEC;color:#7A1B14;padding:12px;border-radius:10px;margin:0 0 16px"><b>You have no classes left.</b> Please renew before the class so you can join.</p>
    @endif
    <p style="margin:0 0 6px"><a href="{{ route('login') }}" style="display:inline-block;background:#157A34;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">Open the portal</a></p>
    <p style="color:#56625B;font-size:13px;margin:12px 0 0">The Join button opens {{ \App\Models\ClassSession::EARLY_JOIN_MINUTES }} minutes before the class.</p>
@endsection
