<?php

namespace App\Services;

use App\Models\User;
use App\Support\PeopleSheet;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Bulk-creates student or teacher logins from an Excel / CSV list.
 * Step 1 plan() shows what would happen; step 2 commit() saves it and returns the temporary passwords.
 */
class PeopleImporter
{
    /** Raw rows (arrays of cells) from .xlsx / .xls / .csv. */
    public function read(string $path, string $ext): array
    {
        $ext = strtolower($ext);
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                throw new RuntimeException('Excel files need: composer require phpoffice/phpspreadsheet. Or save the file as CSV.');
            }

            return \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        }

        $rows = [];
        if (($h = fopen($path, 'r')) !== false) {
            $first = (string) fgets($h);
            rewind($h);
            $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            while (($r = fgetcsv($h, 0, $delim)) !== false) {
                $rows[] = $r;
            }
            fclose($h);
        }
        if ($rows && isset($rows[0][0])) {
            $rows[0][0] = ltrim((string) $rows[0][0], "\xEF\xBB\xBF"); // Excel's byte-order mark
        }

        return $rows;
    }

    /**
     * @return array<int, array> one entry per sheet row: the cleaned user data plus
     *                           'line', 'status' (new|skip), 'reason', 'username', 'notes'
     */
    public function plan(array $raw, string $role): array
    {
        $existing = User::query()->where('role', $role)->get(['name', 'student_code']);
        $haveCodes = $existing->pluck('student_code')->filter()->map(fn ($c) => (string) $c)->flip()->all();
        $haveNames = $existing->pluck('name')->map(fn ($n) => strtolower(trim($n)))->flip()->all();
        $takenEmails = User::query()->whereNotNull('email')->pluck('email')->map('strtolower')->flip()->all();
        $taken = User::query()->whereNotNull('username')->pluck('username')->flip()->all();

        $seen = [];
        $plan = [];
        foreach (PeopleSheet::rows($raw) as $r) {
            $row = PeopleSheet::build($r['data'], $role);
            $row['line'] = $r['line'];
            $row['status'] = 'skip';
            $row['reason'] = $row['skip'];
            $row['username'] = null;

            if (!$row['skip']) {
                $code = $row['student_code'] ?? null;
                $nameKey = strtolower($row['name']);
                $fileKey = $code !== null ? 'c:' . $code : 'n:' . $nameKey;

                if (isset($seen[$fileKey])) {
                    $row['reason'] = 'Same ' . ($code !== null ? 'Student ID' : 'name') . ' appears earlier in the file.';
                } elseif (($code !== null && isset($haveCodes[$code])) || ($code === null && isset($haveNames[$nameKey]))) {
                    $row['reason'] = 'Already has a login.';
                } elseif ($role === 'teacher' && isset($haveNames[$nameKey])) {
                    $row['reason'] = 'Already has a login.';
                } elseif ($row['email'] && isset($takenEmails[$row['email']])) {
                    $row['reason'] = 'Email ' . $row['email'] . ' belongs to another account.';
                } else {
                    $seen[$fileKey] = true;
                    $base = $row['username_wanted'] ?: PeopleSheet::usernameBase($row['name']);
                    $row['username'] = PeopleSheet::uniqueUsername($base, $taken);
                    $taken[$row['username']] = true;
                    if ($row['email']) { $takenEmails[$row['email']] = true; }
                    $row['status'] = 'new';
                    $row['reason'] = null;
                }
            }
            $plan[] = $row;
        }

        return $plan;
    }

    /**
     * Saves every 'new' row (all or nothing) and returns the login details to hand out.
     *
     * @return array<int, array{name:string, role:string, username:string, password:string, grade:?string, country:?string, timezone:string, notes:string}>
     */
    public function commit(array $plan): array
    {
        $hasher = Hash::driver();
        $rounds = (int) config('hashing.bcrypt.rounds', 12);
        if ($hasher instanceof BcryptHasher) {
            $hasher->setRounds(10); // 100+ passwords in one go: a little quicker, and they are temporary anyway
        }

        try {
            return DB::transaction(function () use ($plan) {
                $taken = User::query()->whereNotNull('username')->pluck('username')->flip()->all();
                $out = [];

                foreach ($plan as $row) {
                    if (($row['status'] ?? '') !== 'new') {
                        continue;
                    }
                    $username = PeopleSheet::uniqueUsername($row['username'], $taken); // re-checked: someone may have added a person since the preview
                    $taken[$username] = true;
                    $password = PeopleSheet::tempPassword();

                    User::create(array_filter([
                        'role' => $row['role'],
                        'name' => $row['name'],
                        'username' => $username,
                        'email' => $row['email'] ?? null,
                        'phone' => $row['phone'] ?? null,
                        'password' => $password,
                        'must_change_password' => true,
                        'email_verified_at' => now(),
                        'is_active' => true,
                        'timezone' => $row['timezone'],
                        'country' => $row['country'] ?? null,
                        'grade' => $row['grade'] ?? null,
                        'subjects' => $row['subjects'] ?? null,
                        'currency' => $row['currency'] ?? null,
                        'price_per_class' => $row['price_per_class'] ?? null,
                        'student_code' => $row['student_code'] ?? null,
                    ], fn ($v) => $v !== null));

                    $out[] = [
                        'name' => $row['name'], 'role' => $row['role'], 'username' => $username, 'password' => $password,
                        'grade' => $row['grade'] ?? null, 'country' => $row['country'] ?? null, 'timezone' => $row['timezone'],
                        'notes' => implode(' ', $row['notes'] ?? []),
                    ];
                }

                return $out;
            });
        } finally {
            if ($hasher instanceof BcryptHasher) {
                $hasher->setRounds($rounds);
            }
        }
    }
}
