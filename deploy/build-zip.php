<?php

declare(strict_types=1);

/**
 * Builds deploy/amarhisab-app.zip from deploy/app with POSIX (forward-slash)
 * entry names so it extracts correctly on Linux shared hosting.
 */

$source = __DIR__ . '/app';
$target = __DIR__ . '/amarhisab-app.zip';

if (is_file($target)) {
    unlink($target);
}

$zip = new ZipArchive();
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot create {$target}\n");
    exit(1);
}

$source = str_replace('\\', '/', realpath($source));
$count = 0;

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $file) {
    /** @var SplFileInfo $file */
    if (! $file->isFile()) {
        continue;
    }

    $absolute = str_replace('\\', '/', $file->getPathname());
    $relative = ltrim(substr($absolute, strlen($source)), '/');

    if ($relative === '') {
        continue;
    }

    if (! $zip->addFile($absolute, $relative)) {
        fwrite(STDERR, "Failed to add {$relative}\n");
        exit(1);
    }

    $count++;
}

$zip->close();

printf("Zipped %d files into %s (%.2f MB)\n", $count, $target, filesize($target) / 1048576);
