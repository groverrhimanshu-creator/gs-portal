<div style="font-family: Arial, sans-serif; max-width: 520px; margin: 0 auto; color: #0F1A14">
    <h2>Welcome to The Learning Solutions, {{ $user->name }}</h2>
    <p>Your portal account is ready. Use these details to sign in:</p>
    <table style="border-collapse: collapse; width: 100%">
        <tr><td style="padding: 8px; border: 1px solid #ddd">Login ID</td><td style="padding: 8px; border: 1px solid #ddd"><b>{{ $user->login_id }}</b></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd">Temporary password</td><td style="padding: 8px; border: 1px solid #ddd"><b>{{ $password }}</b></td></tr>
    </table>
    <p><a href="{{ url('/login') }}" style="display: inline-block; background: #157A34; color: #fff; padding: 12px 20px; border-radius: 8px; text-decoration: none">Sign in</a></p>
    <p style="color: #56625B; font-size: 13px">You will be asked to choose your own password the first time you sign in.</p>
</div>
