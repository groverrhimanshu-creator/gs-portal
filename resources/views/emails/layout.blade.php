<!doctype html>
<html>
<body style="margin:0;padding:24px 12px;background:#F5F7F5;font-family:Arial,Helvetica,sans-serif;color:#0F1A14">
<div style="max-width:540px;margin:0 auto">
    <div style="font-weight:800;font-size:20px;color:#0F2A1A;padding:0 4px 14px">{{ config('app.name', 'The Learning Solutions') }}</div>
    <div style="background:#fff;border:1px solid #E3E8E4;border-radius:14px;padding:26px;line-height:1.6;font-size:15px">
        @yield('content')
    </div>
    <p style="color:#56625B;font-size:12px;padding:0 4px">This is an automatic message from {{ config('app.name', 'The Learning Solutions') }}.</p>
</div>
</body>
</html>
