<x-guest-layout>
    <form method="POST" action="{{ route('password.force.update') }}" style="display:flex;flex-direction:column;gap:18px">
        @csrf
        <div>
            <h2 style="font-size:22px;font-weight:800">Choose your password</h2>
            <p class="muted" style="margin:6px 0 0;font-size:14px">You signed in with a temporary password. Please set your own to continue.</p>
        </div>

        <div class="field">
            <x-input-label for="password" value="New password (at least 8 characters)" />
            <x-text-input id="password" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div class="field">
            <x-input-label for="password_confirmation" value="Repeat the new password" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <button class="btn btn-p btn-lg">Save and continue</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" style="margin-top:14px;text-align:center">
        @csrf
        <button class="lnk" style="background:none;border:0;cursor:pointer;font-size:13px">Sign out</button>
    </form>
</x-guest-layout>
