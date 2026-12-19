<?php
/**
 * Run once from the project folder, after copying this source over a fresh Laravel + Breeze install:
 *     php setup/apply-skeleton-edits.php
 * It makes the three small edits to Laravel's own files that the portal needs. Safe to run twice.
 */
$root = dirname(__DIR__);
$done = [];
$manual = [];

// 1. bootstrap/app.php: let Stripe's webhook through the CSRF check
$file = $root . '/bootstrap/app.php';
$s = is_file($file) ? file_get_contents($file) : null;
if ($s === null) {
    $manual[] = 'bootstrap/app.php not found.';
} elseif (str_contains($s, 'stripe/webhook')) {
    $done[] = 'bootstrap/app.php: already has the Stripe webhook exemption.';
} elseif (preg_match('/->withMiddleware\(function \(Middleware \$middleware\)(?:: void)? \{/', $s, $m, PREG_OFFSET_CAPTURE)) {
    $pos = $m[0][1] + strlen($m[0][0]);
    $s = substr($s, 0, $pos) . "\n        \$middleware->validateCsrfTokens(except: ['stripe/webhook']);" . substr($s, $pos);
    file_put_contents($file, $s);
    $done[] = 'bootstrap/app.php: added the Stripe webhook CSRF exemption.';
} else {
    $manual[] = "bootstrap/app.php: inside ->withMiddleware(function (Middleware \$middleware) { ... }) add:\n        \$middleware->validateCsrfTokens(except: ['stripe/webhook']);";
}

// 2. config/services.php: Google Meet and Stripe settings
$file = $root . '/config/services.php';
$s = is_file($file) ? file_get_contents($file) : null;
$block = <<<'PHP'

    'meet' => [
        'enabled' => env('GOOGLE_MEET_ENABLED', false),
        'fallback_url' => env('MEET_FALLBACK_URL'),
        'organizer_email' => env('GOOGLE_ORGANIZER_EMAIL'),
        'credentials_file' => env('GOOGLE_CREDENTIALS_FILE', 'google-service-account.json'),
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

PHP;
if ($s === null) {
    $manual[] = 'config/services.php not found.';
} elseif (str_contains($s, "'meet' =>") && str_contains($s, "'stripe' =>")) {
    $done[] = 'config/services.php: already has the meet and stripe blocks.';
} elseif (($end = strrpos($s, '];')) !== false) {
    file_put_contents($file, substr($s, 0, $end) . ltrim($block, "\n") . "\n" . substr($s, $end));
    $done[] = 'config/services.php: added the meet and stripe blocks.';
} else {
    $manual[] = "config/services.php: add the 'meet' and 'stripe' blocks from README-SETUP.md.";
}

// 3. routes/auth.php: no public sign-up. Only the coordinator creates logins.
$file = $root . '/routes/auth.php';
$s = is_file($file) ? file_get_contents($file) : null;
if ($s === null) {
    $manual[] = 'routes/auth.php not found (run php artisan breeze:install blade first).';
} elseif (!str_contains($s, 'RegisteredUserController')) {
    $done[] = 'routes/auth.php: sign-up routes already removed.';
} else {
    $s = preg_replace('/^use App\\\\Http\\\\Controllers\\\\Auth\\\\RegisteredUserController;\R/m', '', $s);
    $s = preg_replace('/\s*Route::(?:get|post)\(\'register\'.*?;/s', '', $s);
    file_put_contents($file, $s);
    $done[] = str_contains($s, 'RegisteredUserController')
        ? 'routes/auth.php: PARTLY changed, please delete the remaining RegisteredUserController lines by hand.'
        : 'routes/auth.php: removed the sign-up routes.';
}

foreach ($done as $line) { echo "  ok   $line\n"; }
foreach ($manual as $line) { echo "  TODO $line\n"; }
echo $manual ? "\nDo the TODO items by hand, then continue.\n" : "\nAll edits are in place.\n";
