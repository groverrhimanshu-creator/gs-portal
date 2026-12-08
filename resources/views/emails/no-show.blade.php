@extends('emails.layout')
@section('content')
    <h2 style="margin:0 0 8px;font-size:20px">Teacher has not joined</h2>
    <p style="margin:0 0 14px"><b>{{ $class->teacher->name }}</b> has not joined the {{ $class->subject }} class with <b>{{ $class->student->name }}</b>.</p>
    <table style="border-collapse:collapse;width:100%;margin-bottom:16px">
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Started</td><td style="padding:10px;border:1px solid #E3E8E4"><b>{{ $when->format('D d M, H:i') }}</b> ({{ $tz }})</td></tr>
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Student joined</td><td style="padding:10px;border:1px solid #E3E8E4">{{ $class->student_joined_at ? 'Yes' : 'Not yet' }}</td></tr>
    </table>
    <p style="margin:0"><a href="{{ route('admin.schedule.index') }}" style="display:inline-block;background:#157A34;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">Open the schedule</a></p>
@endsection
