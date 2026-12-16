<?php

use Aws\S3\S3Client;

require __DIR__.'/../vendor/autoload.php';

$endpoint = getenv('SUPABASE_STORAGE_ENDPOINT');

if (! $endpoint) {
    fwrite(STDERR, "SUPABASE_STORAGE_ENDPOINT must be set.\n");
    exit(1);
}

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

try {
    $buckets = $client->listBuckets();
    foreach ($buckets['Buckets'] ?? [] as $bucket) {
        echo 'BUCKET ', $bucket['Name'], PHP_EOL;
    }
} catch (Throwable $e) {
    echo 'ERR: ', get_class($e), ' ', $e->getMessage(), PHP_EOL;
}
