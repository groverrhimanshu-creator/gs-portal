@extends('emails.layout')
@section('content')
    <h2 style="margin:0 0 8px;font-size:20px">Hi {{ \Illuminate\Support\Str::of($student->name)->before(' ') }},</h2>
    @if ($student->classes_balance <= 0)
        <p style="margin:0 0 14px"><b>You have no classes left.</b> You can still use the portal, but joining class is paused until you renew.</p>
    @else
        <p style="margin:0 0 14px">You have <b>{{ $student->classes_balance }} {{ str('class')->plural($student->classes_balance) }} left</b>. Renew now so your lessons continue without a break.</p>
    @endif
    @if ($student->price_per_class)
        <p style="margin:0 0 14px;color:#56625B">Your price: {{ $student->currency }} {{ number_format($student->price_per_class, 2) }} per class.</p>
    @endif
    <p style="margin:0"><a href="{{ route('login') }}" style="display:inline-block;background:#157A34;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">Renew in the portal</a></p>
    <p style="color:#56625B;font-size:13px;margin:12px 0 0">Paid another way already? Tell your coordinator and they will add your classes.</p>
@endsection
