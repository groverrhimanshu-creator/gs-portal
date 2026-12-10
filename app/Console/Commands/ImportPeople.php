<?php

namespace App\Console\Commands;

use App\Services\PeopleImporter;
use Illuminate\Console\Command;

class ImportPeople extends Command
{
    protected $signature = 'portal:import-people
        {file : Path to the .xlsx or .csv list}
        {--role=student : student or teacher}
        {--commit : Actually create the logins (without this it is a dry run)}
        {--csv= : Where to write the login list (default: storage/app/private)}';

    protected $description = 'Bulk-create student or teacher logins from an Excel/CSV list. Dry run unless --commit.';

    public function handle(PeopleImporter $importer): int
    {
        $role = $this->option('role');
        if (!in_array($role, ['student', 'teacher'], true)) {
            $this->error('--role must be student or teacher.');
            return self::FAILURE;
        }
        $file = $this->argument('file');
        if (!is_file($file)) {
            $this->error("File not found: {$file}");
            return self::FAILURE;
        }

        $plan = $importer->plan($importer->read($file, pathinfo($file, PATHINFO_EXTENSION)), $role);
        $new = array_filter($plan, fn ($r) => $r['status'] === 'new');

        $this->table(['Row', 'Name', 'Username', 'Time zone', 'Result'], array_map(fn ($r) => [
            $r['line'], $r['name'], $r['username'] ?? '-', $r['timezone'] ?? '-',
            $r['status'] === 'new' ? 'new' . ($r['tz_assumed'] ?? false ? ' (time zone assumed)' : '') : 'skip: ' . $r['reason'],
        ], $plan));
        $this->info(count($new) . ' to create, ' . (count($plan) - count($new)) . ' skipped.');

        if (!$this->option('commit')) {
            $this->warn('Dry run only. Add --commit to create them.');
            return self::SUCCESS;
        }

        $creds = $importer->commit($plan);
        $path = $this->option('csv') ?: storage_path('app/private/logins-' . $role . 's-' . now()->format('Ymd-His') . '.csv');
        @mkdir(dirname($path), 0700, true);
        $h = fopen($path, 'w');
        fwrite($h, "\xEF\xBB\xBF");
        fputcsv($h, ['Name', 'Login ID', 'Temporary password', 'Grade', 'Country', 'Time zone', 'Check']);
        foreach ($creds as $c) {
            fputcsv($h, [$c['name'], $c['username'], $c['password'], $c['grade'], $c['country'], $c['timezone'], $c['notes']]);
        }
        fclose($h);
        @chmod($path, 0600);

        $this->info(count($creds) . ' logins created.');
        $this->warn("Passwords are in: {$path}\nDownload it, hand the logins out, then DELETE the file from the server.");

        return self::SUCCESS;
    }
}
