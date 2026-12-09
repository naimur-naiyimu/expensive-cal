<?php

declare(strict_types=1);

/**
 * One-time setup for AmarHisab on shared hosting without SSH/Artisan.
 * Upload next to the extracted app (htdocs/), fill in .env, then open:
 *   https://YOUR-SUBDOMAIN/setup.php?key=DEPLOY_KEY
 * Delete this file after the deployment is verified.
 */

const DEPLOY_KEY = '509de8b495130aa9a2cb0ba43db42a94d4efbf57df1f8862';

$key = (string) ($_GET['key'] ?? '');
if (! hash_equals(DEPLOY_KEY, $key)) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/plain; charset=utf-8');
set_time_limit(300);
@ini_set('display_errors', '1');
error_reporting(E_ALL);

echo "AmarHisab setup\n";
echo str_repeat('=', 44), "\n\n";

echo 'PHP: ', PHP_VERSION, "\n";
foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'ctype', 'json', 'tokenizer', 'xml', 'curl', 'zip'] as $extension) {
    printf("  %-10s %s\n", $extension, extension_loaded($extension) ? 'ok' : 'MISSING');
}
echo "\n";

$envPath = __DIR__ . '/.env';
if (! is_file($envPath)) {
    exit("ERROR: .env not found at htdocs/.env\n");
}

$env = (string) file_get_contents($envPath);
$placeholders = [
    'APP_URL=https://REPLACE-WITH-YOUR-SUBDOMAIN',
    'DB_HOST=sqlXXX.infinityfree.com',
    'DB_DATABASE=if0_XXXXXXXX_amarhisab',
    'DB_PASSWORD=REPLACE-WITH-DB-PASSWORD',
];
foreach ($placeholders as $placeholder) {
    if (str_contains($env, $placeholder)) {
        exit("ERROR: .env still contains a placeholder value:\n  {$placeholder}\n\nEdit htdocs/.env with your real values and reload this page.\n");
    }
}

$writable = [
    'bootstrap/cache',
    'storage/app/private',
    'storage/app/public',
    'storage/framework/cache/data',
    'storage/framework/cache/locks',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
];
foreach ($writable as $directory) {
    $path = __DIR__ . '/' . $directory;
    if (! is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    @chmod($path, 0755);
}

require __DIR__ . '/vendor/autoload.php';

try {
    $app = require __DIR__ . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
} catch (Throwable $e) {
    exit('ERROR booting Laravel: ' . $e->getMessage() . "\n");
}

$commands = [
    'config:clear' => [],
    'cache:clear' => [],
    'migrate' => ['--force' => true],
    'config:cache' => [],
    'route:cache' => [],
    'view:cache' => [],
];

$failed = false;
foreach ($commands as $command => $parameters) {
    echo "> artisan {$command}\n";
    try {
        $status = $kernel->call($command, $parameters);
        echo trim((string) $kernel->output()), "\n";
        if ($status !== 0) {
            $failed = true;
            echo "  !! exited with status {$status}\n";
        }
    } catch (Throwable $e) {
        $failed = true;
        echo '  !! ', $e->getMessage(), "\n";
    }
    echo "\n";
}

if ($failed) {
    echo "SETUP FINISHED WITH ERRORS.\n";
    echo "Fix the messages above and run this page again.\n";
    exit;
}

echo "SETUP COMPLETE.\n\n";
echo "Next steps:\n";
echo "1. Open your site and register the first account.\n";
echo "2. Delete setup.php, unzip.php and amarhisab-app.zip from htdocs.\n";
echo "3. Add an external cron job (see DEPLOY_INFINITYFREE.md) that calls:\n";
echo "   {APP_URL}/internal/scheduler/{SCHEDULER_TOKEN}\n";
