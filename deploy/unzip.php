<?php

declare(strict_types=1);

/**
 * One-time extractor for amarhisab-app.zip on shared hosting without SSH.
 * Upload this file and amarhisab-app.zip to htdocs, then open:
 *   https://YOUR-SUBDOMAIN/unzip.php?key=DEPLOY_KEY
 * Delete this file (and the zip) after the deployment is verified.
 */

const DEPLOY_KEY = '509de8b495130aa9a2cb0ba43db42a94d4efbf57df1f8862';

$key = (string) ($_GET['key'] ?? '');
if (! hash_equals(DEPLOY_KEY, $key)) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/plain; charset=utf-8');
set_time_limit(300);

$zipPath = __DIR__ . '/amarhisab-app.zip';

if (! is_file($zipPath)) {
    exit("amarhisab-app.zip was not found next to unzip.php.\n");
}

if (! class_exists('ZipArchive')) {
    exit("The PHP zip extension is not available on this host.\n");
}

// Preserve an already-configured .env across re-deployments.
$existingEnv = is_file(__DIR__ . '/.env') ? file_get_contents(__DIR__ . '/.env') : null;

$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    exit("Could not open amarhisab-app.zip.\n");
}

$ok = $zip->extractTo(__DIR__);
$zip->close();

if ($existingEnv !== null) {
    file_put_contents(__DIR__ . '/.env', $existingEnv);
}

if (! $ok) {
    exit("Extraction failed. Check the zip file and try again.\n");
}

$directories = [
    'bootstrap/cache',
    'storage/app/private',
    'storage/app/public',
    'storage/framework/cache/data',
    'storage/framework/cache/locks',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
];

foreach ($directories as $directory) {
    $path = __DIR__ . '/' . $directory;
    if (! is_dir($path)) {
        @mkdir($path, 0755, true);
    }
    @chmod($path, 0755);
}

echo "Extraction complete.\n\n";
echo "Next steps:\n";
echo "1. Edit htdocs/.env and fill in DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL.\n";
echo "2. Open setup.php?key=DEPLOY_KEY to run migrations and build caches.\n";
echo "3. Delete unzip.php, setup.php and amarhisab-app.zip when finished.\n";
