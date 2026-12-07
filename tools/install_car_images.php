<?php

/**
 * Download the selected Wikimedia Commons photos at high resolution,
 * normalise them to 1600 px JPEG and write the attribution file.
 *
 * Usage: php tools/install_car_images.php
 */
$base = dirname(__DIR__);
$candidatesDir = $base.'/storage/app/image-candidates';
$targetDir = $base.'/storage/app/public/cars';

$selection = [
    1 => [8, 2],
    2 => [10, 2],
    3 => [4, 2],
    4 => [10, 9],
    5 => [2, 1],
    6 => [4, 10],
    7 => [10, 1],
    8 => [3, 7],
    9 => [5, 7],
    10 => [2, 4],
    11 => [9, 7],
    12 => [6, 3],
];

$userAgent = 'NahyaLuxuryMotors/1.0 (educational project; contact: sales@nahya-motors.com)';

function fetchBinary(string $url, string $userAgent): ?string
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: {$userAgent}\r\n",
            'timeout' => 90,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);

    $data = @file_get_contents($url, false, $context);

    return ($data === false || strlen($data) < 5000) ? null : $data;
}

function normalise(string $binary, string $target): bool
{
    $src = @imagecreatefromstring($binary);

    if (! $src) {
        return false;
    }

    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $maxW = 1600;

    if ($srcW > $maxW) {
        $newW = $maxW;
        $newH = (int) round($srcH * ($maxW / $srcW));
    } else {
        $newW = $srcW;
        $newH = $srcH;
    }

    $canvas = imagecreatetruecolor($newW, $newH);

    if (! $canvas) {
        imagedestroy($src);

        return false;
    }

    imagecopyresampled($canvas, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
    $ok = imagejpeg($canvas, $target, 87);

    imagedestroy($src);
    imagedestroy($canvas);

    return (bool) $ok;
}

if (! is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

$credits = [];

foreach ($selection as $carId => $indexes) {
    $jsonPath = "{$candidatesDir}/candidates-{$carId}.json";

    if (! is_file($jsonPath)) {
        echo "Missing candidates for car {$carId}\n";

        continue;
    }

    $candidates = json_decode(file_get_contents($jsonPath), true);

    foreach ($indexes as $position => $index) {
        $candidate = $candidates[$index - 1] ?? null;

        if (! $candidate) {
            echo "Car {$carId}: candidate {$index} not found\n";

            continue;
        }

        $url = preg_replace('/\/\d+px-/', '/1600px-/', $candidate['thumb']);
        $url = strtok($url, '?');

        $binary = fetchBinary($url, $userAgent);

        if (! $binary && isset($candidate['descriptionurl'])) {
            // Fall back to the 560 px thumbnail if the 1600 px variant is unavailable.
            $binary = fetchBinary($candidate['thumb'], $userAgent);
        }

        if (! $binary) {
            echo "Car {$carId}: download failed for {$candidate['title']}\n";

            continue;
        }

        $fileName = sprintf('nlm-%02d-%d.jpg', $carId, $position + 1);
        $target = "{$targetDir}/{$fileName}";

        if (! normalise($binary, $target)) {
            echo "Car {$carId}: could not write {$fileName}\n";

            continue;
        }

        $credits[] = [
            'car_id' => $carId,
            'file' => "cars/{$fileName}",
            'title' => $candidate['title'],
            'artist' => trim($candidate['artist']) ?: 'Unknown author',
            'license' => $candidate['license'] ?: 'See source page',
            'source' => $candidate['descriptionurl'],
            'position' => $position + 1,
        ];

        echo "Car {$carId}: saved {$fileName} (".round(filesize($target) / 1024)." KB)\n";
    }
}

$dataDir = $base.'/resources/data';

if (! is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

file_put_contents("{$dataDir}/image-credits.json", json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

$creditsDir = $base.'/docs/05-credits';

if (! is_dir($creditsDir)) {
    mkdir($creditsDir, 0777, true);
}

$markdown = "# Image Credits\n\n";
$markdown .= 'All vehicle photographs are sourced from **Wikimedia Commons** and are used under the licence stated for each file. ';
$markdown .= "The images are illustrations of the model type, not photographs of the actual vehicles offered for sale.\n\n";
$markdown .= "| Car | File | Commons title | Author | Licence | Source |\n";
$markdown .= "|---|---|---|---|---|---|\n";

foreach ($credits as $credit) {
    $markdown .= sprintf(
        "| %d | `%s` | %s | %s | %s | [file page](%s) |\n",
        $credit['car_id'],
        $credit['file'],
        str_replace('|', '\\|', $credit['title']),
        str_replace('|', '\\|', $credit['artist']),
        str_replace('|', '\\|', $credit['license']),
        $credit['source']
    );
}

$markdown .= "\n> If a licence requires attribution in the user interface, the credit above must be shown alongside the image. ";
$markdown .= "Replacing these photos with the showroom's own photographs removes this requirement.\n";

file_put_contents("{$creditsDir}/IMAGE_CREDITS.md", $markdown);

echo "Credits written to docs/05-credits/IMAGE_CREDITS.md\n";
