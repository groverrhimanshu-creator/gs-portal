<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CredentialsMail;
use App\Models\User;
use App\Services\BalanceService;
use App\Support\PeopleSheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class UserController extends Controller
{
    public const COUNTRIES = ['CA' => 'Canada', 'US' => 'USA', 'GB' => 'UK', 'AU' => 'Australia', 'IN' => 'India'];

    public const TIMEZONES = [
        'America/Toronto' => 'Toronto (Eastern)',
        'America/Vancouver' => 'Vancouver (Pacific)',
        'America/Edmonton' => 'Edmonton (Mountain)',
        'America/Winnipeg' => 'Winnipeg (Central)',
        'America/Regina' => 'Regina (Saskatchewan)',
        'America/Halifax' => 'Halifax (Atlantic)',
        'America/St_Johns' => "St. John's (Newfoundland)",
        'America/New_York' => 'New York (Eastern)',
        'America/Chicago' => 'Chicago (Central)',
        'America/Denver' => 'Denver (Mountain)',
        'America/Phoenix' => 'Phoenix (Arizona)',
        'America/Los_Angeles' => 'Los Angeles (Pacific)',
        'America/Anchorage' => 'Anchorage (Alaska)',
        'Pacific/Honolulu' => 'Honolulu (Hawaii)',
        'Europe/London' => 'London',
        'Australia/Sydney' => 'Sydney',
        'Australia/Melbourne' => 'Melbourne',
        'Australia/Brisbane' => 'Brisbane',
        'Australia/Adelaide' => 'Adelaide',
        'Australia/Perth' => 'Perth',
        'Asia/Kolkata' => 'India (IST)',
    ];

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'teachers' ? 'teachers' : 'students';
        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->where('role', $tab === 'teachers' ? User::ROLE_TEACHER : User::ROLE_STUDENT)
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")->orWhere('student_code', $q)
            ))
            ->with('teacher')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'tab' => $tab,
            'q' => $q,
            'counts' => [
                'students' => User::where('role', User::ROLE_STUDENT)->count(),
                'teachers' => User::where('role', User::ROLE_TEACHER)->count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $role = $request->query('role') === 'teacher' ? User::ROLE_TEACHER : User::ROLE_STUDENT;

        return view('admin.users.create', $this->formData(new User(['role' => $role]), $role));
    }

    public function store(Request $request, BalanceService $balance): RedirectResponse
    {
        $data = $this->validated($request, null);
        $role = $data['role'];
        $password = PeopleSheet::tempPassword();

        $user = User::create([
            ...collect($data)->except(['opening_classes', 'send_email', 'username'])->filter(fn ($v) => $v !== null)->all(),
            'username' => $data['username'] ?: User::makeUsername($data['name']),
            'password' => $password,
            'must_change_password' => true,   // they choose their own password at first sign-in
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        if ($role === User::ROLE_STUDENT && (int) ($data['opening_classes'] ?? 0) > 0) {
            $balance->adjust($user, (int) $data['opening_classes'], 'opening', 'Opening classes', $request->user()->id);
        }

        $emailed = false;
        if ($request->boolean('send_email', true) && filled($user->email)) {
            try {
                Mail::to($user->email)->send(new CredentialsMail($user, $password));
                $emailed = true;
            } catch (\Throwable $e) {
                report($e); // the account is saved; the coordinator still sees the password below
            }
        }

        return redirect()
            ->route('admin.users.index', ['tab' => $role === User::ROLE_TEACHER ? 'teachers' : 'students'])
            ->with('status', ucfirst($role) . ' added. Login ID: ' . $user->username . ' · Temporary password: ' . $password
                . ($emailed ? ' (also emailed)' : ' (share it with them)'));
    }

    public function edit(User $user)
    {
        abort_if($user->isAdmin(), 404);

        return view('admin.users.edit', $this->formData($user, $user->role) + [
            'entries' => $user->balanceEntries()->with('creator')->limit(25)->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);

        $data = $this->validated($request, $user);
        unset($data['opening_classes'], $data['send_email'], $data['role']);
        $user->update(array_filter($data, fn ($v, $k) => $v !== null || $k === 'teacher_id', ARRAY_FILTER_USE_BOTH));

        return redirect()->route('admin.users.edit', $user)->with('status', 'Saved.');
    }

    public function payment(Request $request, User $user, BalanceService $balance): RedirectResponse
    {
        abort_unless($user->isStudent(), 404);

        $input = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(['Bank transfer', 'Interac e-Transfer', 'Cash', 'Other'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $balance->recordPayment(
                $user, (float) $input['amount'], $input['method'], $input['note'] ?? null, $request->user()->id
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        $msg = "Payment recorded. {$result['classes']} classes added. {$user->name} can join classes now.";
        if ($result['leftover'] > 0) {
            $msg .= ' ' . $user->currency . ' ' . number_format($result['leftover'], 2) . ' kept as credit.';
        }

        return back()->with('status', $msg);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);

        $password = PeopleSheet::tempPassword();
        $user->update(['password' => $password, 'must_change_password' => true]);

        $emailed = false;
        if (filled($user->email)) {
            try {
                Mail::to($user->email)->send(new CredentialsMail($user, $password));
                $emailed = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('status', 'New temporary password for ' . $user->name . ': ' . $password . ($emailed ? ' (also emailed)' : ' (share it with them)'));
    }

    public function toggle(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);
        $user->update(['is_active' => !$user->is_active]);

        return back()->with('status', $user->name . ($user->is_active ? ' is active again.' : ' has been deactivated.'));
    }

    private function formData(User $user, string $role): array
    {
        return [
            'user' => $user,
            'role' => $role,
            'teachers' => User::where('role', User::ROLE_TEACHER)->where('is_active', true)->orderBy('name')->get(),
            'timezones' => self::TIMEZONES,
            'countries' => self::COUNTRIES,
        ];
    }

    private function validated(Request $request, ?User $existing): array
    {
        $role = $existing?->role ?? $request->input('role');
        $isStudent = $role === User::ROLE_STUDENT;

        // Teachers (and coordinators) always work in India time. Students pick their own.
        if (!$isStudent) {
            $request->merge(['timezone' => 'Asia/Kolkata']);
        }

        // Tidy what was typed: email lower case, login ID in the same style as at sign-in.
        $request->merge([
            'email' => filled($request->input('email')) ? strtolower(trim($request->input('email'))) : null,
            'username' => filled($request->input('username')) ? PeopleSheet::loginKey($request->input('username')) : null,
        ]);

        return $request->validate([
            'role' => [$existing ? 'nullable' : 'required', Rule::in([User::ROLE_STUDENT, User::ROLE_TEACHER])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($existing?->id)],
            'username' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($existing?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'timezone' => ['required', Rule::in(array_keys(self::TIMEZONES))],
            'country' => [$isStudent ? 'required' : 'nullable', Rule::in(array_keys(self::COUNTRIES))],
            'grade' => ['nullable', 'string', 'max:20'],
            'subjects' => ['nullable', 'string', 'max:190'],
            'currency' => [$isStudent ? 'required' : 'nullable', Rule::in(['USD', 'CAD'])],
            'price_per_class' => [$isStudent && !$existing ? 'required' : 'nullable', 'numeric', 'min:0.01', 'max:100000'],
            'teacher_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_TEACHER)],
            'opening_classes' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'send_email' => ['nullable', 'boolean'],
        ]);
    }
}
