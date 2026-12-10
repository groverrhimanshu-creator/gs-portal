<?php

namespace App\Support;

/**
 * Pure helpers (no database, no framework) that turn the client's student / teacher sheets
 * into clean user rows. Kept separate so the rules are easy to read and test.
 */
class PeopleSheet
{
    /** Header text (letters and digits only, lower case) => our field name. */
    private const HEADERS = [
        'name' => 'name', 'studentname' => 'name', 'teachername' => 'name', 'fullname' => 'name',
        'studentid' => 'student_code', 'studentcode' => 'student_code', 'id' => 'student_code',
        'status' => 'status',
        'grade' => 'grade', 'class' => 'grade',
        'country' => 'country',
        'timezone' => 'timezone', 'tz' => 'timezone',
        'stateprovince' => 'state', 'state' => 'state', 'province' => 'state',
        'username' => 'username', 'loginid' => 'username', 'login' => 'username',
        'email' => 'email', 'emailid' => 'email', 'emailaddress' => 'email',
        'phone' => 'phone', 'mobile' => 'phone', 'phonenumber' => 'phone',
        'subjects' => 'subjects', 'subject' => 'subjects',
        'priceperclass' => 'price_per_class', 'price' => 'price_per_class',
        'currency' => 'currency',
    ];

    private const COUNTRY = [
        'ca' => 'CA', 'can' => 'CA', 'canada' => 'CA',
        'us' => 'US', 'usa' => 'US', 'unitedstates' => 'US', 'america' => 'US',
        'au' => 'AU', 'aus' => 'AU', 'australia' => 'AU',
        'gb' => 'GB', 'uk' => 'GB', 'unitedkingdom' => 'GB',
        'in' => 'IN', 'ind' => 'IN', 'india' => 'IN',
    ];

    /** Currency a student is billed in, by country (the coordinator can change it per student). */
    private const CURRENCY = ['CA' => 'CAD', 'US' => 'USD', 'AU' => 'USD', 'GB' => 'USD', 'IN' => 'INR'];

    /** State / province words that give the time zone directly. */
    private const STATE_TZ = [
        'ontario' => 'America/Toronto', 'waterloo' => 'America/Toronto', 'toronto' => 'America/Toronto',
        'quebec' => 'America/Toronto',
        'britishcolumbia' => 'America/Vancouver', 'britishcolombia' => 'America/Vancouver', 'vancouver' => 'America/Vancouver',
        'alberta' => 'America/Edmonton', 'calgary' => 'America/Edmonton', 'edmonton' => 'America/Edmonton',
        'manitoba' => 'America/Winnipeg',
        'novascotia' => 'America/Halifax', 'newbrunswick' => 'America/Halifax',
        'washington' => 'America/Los_Angeles', 'california' => 'America/Los_Angeles',
        'newyork' => 'America/New_York',
        'texas' => 'America/Chicago', 'illinois' => 'America/Chicago',
    ];

    public static function key(string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($text));
    }

    /** Maps a header row to [column index => field]. Null when no name column is found. */
    public static function mapHeaders(array $headerRow): ?array
    {
        $map = [];
        foreach ($headerRow as $i => $cell) {
            $field = self::HEADERS[self::key((string) $cell)] ?? null;
            if ($field && !in_array($field, $map, true)) {
                $map[$i] = $field;
            }
        }

        return in_array('name', $map, true) ? $map : null;
    }

    /**
     * Turns raw sheet rows into associative rows. If the sheet has no header (the teacher list is
     * just "number, name"), the column that holds the most words is used as the name.
     *
     * @return array<int, array{line:int, data:array}>
     */
    public static function rows(array $raw): array
    {
        $raw = array_values(array_filter($raw, fn ($r) => is_array($r) && array_filter($r, fn ($c) => trim((string) $c) !== '')));
        if (!$raw) {
            return [];
        }

        $map = self::mapHeaders($raw[0]);
        $first = 0;
        if ($map) {
            $first = 1;
        } else {
            $best = null; $bestCount = -1;
            foreach (array_keys($raw[0]) as $col) {
                $count = 0;
                foreach ($raw as $r) {
                    $v = trim((string) ($r[$col] ?? ''));
                    if ($v !== '' && !is_numeric($v)) { $count++; }
                }
                if ($count > $bestCount) { $best = $col; $bestCount = $count; }
            }
            $map = [$best => 'name'];
        }

        $out = [];
        for ($i = $first; $i < count($raw); $i++) {
            $data = [];
            foreach ($map as $col => $field) {
                $data[$field] = trim((string) ($raw[$i][$col] ?? ''));
            }
            $out[] = ['line' => $i + 1, 'data' => $data];
        }

        return $out;
    }

    /** "Harnoor (K ref)" => "Harnoor"; extra spaces removed. Returns [clean name, note|null]. */
    public static function cleanName(string $name): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $name));
        $note = null;
        if (preg_match('/\([^)]*\)/', $clean)) {
            $note = 'Removed "' . trim(preg_replace('/^.*?(\([^)]*\)).*$/', '$1', $clean)) . '" from the name.';
            $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/\([^)]*\)/', '', $clean)));
        }

        return [$clean, $note];
    }

    /** "Neha Parihar" => "neha.parihar". Typing the name with a space or capitals also works at login. */
    public static function usernameBase(string $name): string
    {
        $s = strtolower(trim($name));
        if (function_exists('iconv') && preg_match('/[^\x20-\x7e]/', $s)) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT', $s);
            $s = $t !== false ? strtolower($t) : $s;
        }
        $s = trim(preg_replace('/[^a-z0-9]+/', '.', $s), '.');

        return $s !== '' ? substr($s, 0, 50) : 'user';
    }

    /** Same rule applied to whatever a person types in the login box (when it is not an email). */
    public static function loginKey(string $typed): string
    {
        $s = strtolower(trim($typed));

        return preg_replace('/\s+/', '.', $s);
    }

    /** First free username: base, base2, base3 ... */
    public static function uniqueUsername(string $base, array $taken): string
    {
        $name = $base; $n = 2;
        while (isset($taken[$name])) {
            $name = $base . $n++;
        }

        return $name;
    }

    public static function country(?string $text): ?string
    {
        $k = self::key((string) $text);

        return $k === '' ? null : (self::COUNTRY[$k] ?? null);
    }

    public static function currencyFor(?string $country): ?string
    {
        return $country ? (self::CURRENCY[$country] ?? null) : null;
    }

    /** "G9" => "Grade 9"; "Adult" stays. */
    public static function grade(?string $text): ?string
    {
        $t = trim((string) $text);
        if ($t === '' || $t === '-') {
            return null;
        }
        if (preg_match('/^g(?:rade)?\s*-?\s*(\d{1,2})$/i', $t, $m)) {
            return 'Grade ' . (int) $m[1];
        }

        return $t;
    }

    /**
     * Best time zone for a row. Returns [IANA zone, assumed?]. Order: the state/province,
     * then the zone letters (EST, PST...), then a default for the country.
     */
    public static function timezone(?string $abbr, ?string $state, ?string $country, ?string $iana = null): array
    {
        if ($iana && in_array($iana, \DateTimeZone::listIdentifiers(), true)) {
            return [$iana, false];
        }
        $s = self::key((string) $state);
        if ($s !== '' && isset(self::STATE_TZ[$s])) {
            return [self::STATE_TZ[$s], false];
        }
        $us = $country === 'US';
        $a = strtoupper(trim((string) $abbr));
        $byAbbr = [
            'EST' => $us ? 'America/New_York' : 'America/Toronto', 'EDT' => $us ? 'America/New_York' : 'America/Toronto',
            'CST' => $us ? 'America/Chicago' : 'America/Winnipeg', 'CDT' => $us ? 'America/Chicago' : 'America/Winnipeg',
            'MST' => $us ? 'America/Denver' : 'America/Edmonton', 'MDT' => $us ? 'America/Denver' : 'America/Edmonton',
            'PST' => $us ? 'America/Los_Angeles' : 'America/Vancouver', 'PDT' => $us ? 'America/Los_Angeles' : 'America/Vancouver',
            'AST' => 'America/Halifax', 'ADT' => 'America/Halifax',
            'AEST' => 'Australia/Sydney', 'AEDT' => 'Australia/Sydney',
            'IST' => 'Asia/Kolkata',
        ];
        if (isset($byAbbr[$a])) {
            return [$byAbbr[$a], false];
        }

        return [['CA' => 'America/Toronto', 'US' => 'America/New_York', 'AU' => 'Australia/Sydney', 'GB' => 'Europe/London', 'IN' => 'Asia/Kolkata'][$country] ?? 'America/Toronto', true];
    }

    /** Readable temporary password with no look-alike characters (no 0/O, 1/l/I). */
    public static function tempPassword(int $length = 9): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $out;
    }

    /**
     * One sheet row => one user row ready to save, plus notes for the coordinator.
     * $role is 'student' or 'teacher'.
     */
    public static function build(array $d, string $role): array
    {
        $notes = [];
        [$name, $nameNote] = self::cleanName($d['name'] ?? '');
        if ($nameNote) { $notes[] = $nameNote; }

        $row = ['role' => $role, 'name' => $name, 'skip' => null];
        if ($name === '') {
            $row['skip'] = 'No name.';

            return $row + ['notes' => $notes];
        }
        $status = strtolower(trim((string) ($d['status'] ?? '')));
        if ($status !== '' && $status !== 'active') {
            $row['skip'] = 'Status is "' . $d['status'] . '", not Active.';
        }

        $email = strtolower(trim((string) ($d['email'] ?? '')));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $notes[] = 'Email "' . $email . '" is not valid, so it was left blank.';
            $email = '';
        }

        if ($role === 'teacher') {
            $country = self::country($d['country'] ?? null) ?? 'IN';
            [$tz, $assumed] = self::timezone($d['timezone'] ?? null, $d['state'] ?? null, $country, $d['timezone'] ?? null);
            if (($d['timezone'] ?? '') === '' && ($d['country'] ?? '') === '') {
                [$tz, $assumed] = ['Asia/Kolkata', true];
                $notes[] = 'Time zone and country not in the sheet; assumed India (Asia/Kolkata).';
            }
            $row += [
                'timezone' => $tz, 'country' => $country, 'subjects' => ($d['subjects'] ?? '') ?: null,
            ];
        } else {
            $country = self::country($d['country'] ?? null);
            if (($d['country'] ?? '') !== '' && !$country) {
                $notes[] = 'Country "' . $d['country'] . '" not recognised.';
            }
            if (!$country) {
                $notes[] = 'Country missing in the sheet. Please confirm.';
            }
            [$tz, $assumed] = self::timezone($d['timezone'] ?? null, $d['state'] ?? null, $country, $d['timezone'] ?? null);
            if ($assumed) {
                $notes[] = 'Time zone not in the sheet; assumed ' . $tz . '. Please confirm with the family.';
            }
            $currency = ($d['currency'] ?? '') !== '' ? strtoupper($d['currency']) : self::currencyFor($country);
            if (!$country) { $currency = null; }
            if ($country === 'AU') {
                $notes[] = 'Australia: billing currency set to USD for now. Confirm with the client.';
            }
            $price = is_numeric($d['price_per_class'] ?? null) ? (float) $d['price_per_class'] : null;
            $row += [
                'timezone' => $tz, 'country' => $country, 'grade' => self::grade($d['grade'] ?? null),
                'currency' => $currency, 'price_per_class' => $price,
                'student_code' => ($d['student_code'] ?? '') !== '' ? (string) $d['student_code'] : null,
            ];
        }

        $row['tz_assumed'] = $assumed;
        $row['email'] = $email !== '' ? $email : null;
        $row['phone'] = ($d['phone'] ?? '') !== '' ? $d['phone'] : null;
        $row['username_wanted'] = ($d['username'] ?? '') !== '' ? self::loginKey($d['username']) : null;
        $row['notes'] = $notes;

        return $row;
    }
}
