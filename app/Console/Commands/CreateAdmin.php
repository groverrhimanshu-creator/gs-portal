<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'portal:create-admin
        {email : Login email of the coordinator}
        {name : Full name}
        {--head : Make this person the head coordinator (main rights)}
        {--timezone=Asia/Kolkata : IANA time zone}
        {--country=IN : Country code (CA, US, GB, AU, IN)}';

    protected $description = 'Create or update a coordinator (admin) login. Safe to run on production.';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');
            return self::FAILURE;
        }
        if (!in_array($this->option('timezone'), timezone_identifiers_list(), true)) {
            $this->error('Unknown time zone.');
            return self::FAILURE;
        }

        $password = $this->secret('Password (min 10 characters)');
        if (strlen((string) $password) < 10) {
            $this->error('Password must be at least 10 characters.');
            return self::FAILURE;
        }
        if ($password !== $this->secret('Repeat password')) {
            $this->error('Passwords do not match.');
            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $this->argument('name'),
            'username' => $existing?->username ?: User::makeUsername($this->argument('name')),
            'password' => $password, // hashed by the model cast
            'must_change_password' => false,
            'role' => User::ROLE_ADMIN,
            'timezone' => $this->option('timezone'),
            'country' => strtoupper($this->option('country')),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        if ($this->option('head')) {
            $user->forceFill(['is_head' => true])->save();
        }

        $this->info("Ready: {$user->name} ({$user->email}, login ID {$user->username})" . ($user->is_head ? ' as HEAD coordinator' : ' as coordinator'));

        return self::SUCCESS;
    }
}
