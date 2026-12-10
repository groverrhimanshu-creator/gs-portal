<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CredentialsMail;
use App\Models\User;
use App\Support\PeopleSheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Head coordinator only: add, reset and switch off other coordinator accounts. */
class CoordinatorController extends Controller
{
    public function index()
    {
        return view('admin.coordinators', [
            'coordinators' => User::where('role', User::ROLE_ADMIN)->orderByDesc('is_head')->orderBy('name')->get(),
            'timezones' => UserController::TIMEZONES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'timezone' => ['required', 'in:' . implode(',', array_keys(UserController::TIMEZONES))],
        ]);

        $password = PeopleSheet::tempPassword();
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'username' => User::makeUsername($data['name']),
            'password' => $password, 'must_change_password' => true, 'role' => User::ROLE_ADMIN, 'is_head' => false,
            'timezone' => $data['timezone'], 'email_verified_at' => now(), 'is_active' => true,
        ]);

        $sent = $this->mail($user, $password);

        return back()->with('status', "Coordinator added. Login ID: {$user->username} · Temporary password: {$password}" . ($sent ? '' : ' (email could not be sent, please share it yourself)'));
    }

    public function reset(User $user): RedirectResponse
    {
        $this->guard($user);
        $password = PeopleSheet::tempPassword();
        $user->update(['password' => $password, 'must_change_password' => true]);
        $sent = $this->mail($user, $password);

        return back()->with('status', "New temporary password for {$user->name}: {$password}" . ($sent ? '' : ' (email could not be sent)'));
    }

    public function toggle(User $user): RedirectResponse
    {
        $this->guard($user);
        $user->update(['is_active' => !$user->is_active]);

        return back()->with('status', $user->name . ($user->is_active ? ' is active again.' : ' can no longer sign in.'));
    }

    private function guard(User $user): void
    {
        abort_unless($user->isAdmin(), 404);
        abort_if($user->is_head, 403, 'The head coordinator account cannot be changed here.');
    }

    private function mail(User $user, string $password): bool
    {
        if (blank($user->email)) {
            return false;
        }
        try {
            Mail::to($user->email)->send(new CredentialsMail($user, $password));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
