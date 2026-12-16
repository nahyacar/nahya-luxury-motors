<?php

use Aws\S3\S3Client;

/**
 * One-off helper: upload the local public storage tree to the Supabase bucket.
 *
 * Usage (PowerShell):
 *   $env:SUPABASE_STORAGE_KEY='...'; $env:SUPABASE_STORAGE_SECRET='...'
 *   php tools/s3-sync-media.php
 */

require __DIR__.'/../vendor/autoload.php';

$bucket = getenv('SUPABASE_STORAGE_BUCKET') ?: 'media';
$endpoint = getenv('SUPABASE_STORAGE_ENDPOINT');

if (! $endpoint) {
    fwrite(STDERR, "SUPABASE_STORAGE_ENDPOINT must be set.\n");
    exit(1);
}
$root = __DIR__.'/../storage/app/public';

$options = [
    'version' => 'latest',
    'region' => getenv('SUPABASE_STORAGE_REGION') ?: 'eu-west-2',
    'endpoint' => $endpoint,
    'use_path_style_endpoint' => true,
    'credentials' => [
        'key' => getenv('SUPABASE_STORAGE_KEY'),
        'secret' => getenv('SUPABASE_STORAGE_SECRET'),
    ],
];

if (getenv('CA_BUNDLE_PATH')) {
    $options['http'] = ['verify' => getenv('CA_BUNDLE_PATH')];
}

$client = new S3Client($options);

$mime = static function (string $path): string {
    return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'pdf' => 'application/pdf',
        default => 'application/octet-stream',
    };
};

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$uploaded = 0;
$skipped = 0;

foreach ($files as $file) {
    if (! $file->isFile()) {
        continue;
    }

    $path = $file->getPathname();
    $key = str_replace('\\', '/', substr($path, strlen($root) + 1));

    if (in_array(basename($key), ['.gitignore'], true)) {
        $skipped++;

        continue;
    }

    $client->putObject([
        'Bucket' => $bucket,
        'Key' => $key,
        'Body' => fopen($path, 'rb'),
        'ContentType' => $mime($path),
        'CacheControl' => 'public, max-age=31536000, immutable',
    ]);

    $uploaded++;
    echo "uploaded {$key}", PHP_EOL;
}

echo "done: {$uploaded} uploaded, {$skipped} skipped", PHP_EOL;
