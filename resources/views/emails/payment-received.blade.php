@extends('emails.layout')
@section('content')
    <h2 style="margin:0 0 8px;font-size:20px">Thank you, {{ \Illuminate\Support\Str::of($student->name)->before(' ') }}!</h2>
    <p style="margin:0 0 14px">We received your payment.</p>
    <table style="border-collapse:collapse;width:100%;margin-bottom:16px">
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Amount</td><td style="padding:10px;border:1px solid #E3E8E4"><b>{{ $student->currency }} {{ number_format($amount, 2) }}</b> ({{ $method }})</td></tr>
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Classes added</td><td style="padding:10px;border:1px solid #E3E8E4"><b>{{ $classes }}</b></td></tr>
        <tr><td style="padding:10px;border:1px solid #E3E8E4;color:#56625B">Classes left now</td><td style="padding:10px;border:1px solid #E3E8E4"><b>{{ $student->classes_balance }}</b></td></tr>
    </table>
    <p style="margin:0"><a href="{{ route('login') }}" style="display:inline-block;background:#157A34;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">Open the portal</a></p>
@endsection
