<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** First sign-in with a temporary password: pick your own before using the portal. */
class ForcePasswordController extends Controller
{
    public function show(Request $request)
    {
        if (!$request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.force-password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Please choose a different password from the temporary one.']);
        }

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();

        return redirect()->route('dashboard')->with('status', 'Password saved. Welcome!');
    }
}
