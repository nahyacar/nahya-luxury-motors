<?php

/**
 * Fetch candidate photos for each seeded car from Wikimedia Commons
 * and build one contact-sheet montage per car for manual selection.
 *
 * Usage: php tools/fetch_car_images.php
 */
$base = dirname(__DIR__);
$outDir = $base.'/storage/app/image-candidates';

$cars = [
    1 => ['label' => 'Mercedes-Benz S 580 (W223)', 'query' => 'Mercedes-Benz W223'],
    2 => ['label' => 'BMW 740i (G70)', 'query' => 'BMW 7 Series G70'],
    3 => ['label' => 'Audi A8 L (D5)', 'query' => 'Audi A8 D5'],
    4 => ['label' => 'Porsche 911 Carrera S (992)', 'query' => 'Porsche 911 992'],
    5 => ['label' => 'Range Rover (L460)', 'query' => 'Range Rover L460'],
    6 => ['label' => 'Lexus LX 600', 'query' => 'Lexus LX 600'],
    7 => ['label' => 'Bentley Continental GT', 'query' => 'Bentley Continental GT 2018'],
    8 => ['label' => 'Rolls-Royce Ghost', 'query' => 'Rolls-Royce Ghost 2020'],
    9 => ['label' => 'Ferrari Roma', 'query' => 'Ferrari Roma'],
    10 => ['label' => 'Lamborghini Urus', 'query' => 'Lamborghini Urus'],
    11 => ['label' => 'Tesla Model S Plaid', 'query' => 'Tesla Model S Plaid'],
    12 => ['label' => 'GMC Yukon Denali', 'query' => 'GMC Yukon Denali 2021'],
];

if (isset($argv[1], $argv[2])) {
    $cars = [(int) $argv[1] => ['label' => $argv[2], 'query' => $argv[2]]];
}

$blacklist = [
    'interior', 'dashboard', 'engine', 'seat', 'badge', 'logo', 'wheel',
    'rear', 'back', 'boot', 'trunk', 'night', 'police', 'taxi', 'crash',
    'wreck', 'concept', 'render', 'drawing', 'blueprint',
];

$userAgent = 'NahyaLuxuryMotors/1.0 (educational project; contact: sales@nahya-motors.com)';

function apiGet(string $url, string $userAgent): ?array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: {$userAgent}\r\nAccept: application/json\r\n",
            'timeout' => 45,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);

    $raw = @file_get_contents($url, false, $context);

    if ($raw === false) {
        return null;
    }

    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : null;
}

function download(string $url, string $target, string $userAgent): bool
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: {$userAgent}\r\n",
            'timeout' => 60,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);

    $data = @file_get_contents($url, false, $context);

    if ($data === false || strlen($data) < 5000) {
        return false;
    }

    return file_put_contents($target, $data) !== false;
}

function coverCopy($src, $dstW, $dstH, $target)
{
    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $scale = max($dstW / $srcW, $dstH / $srcH);
    $newW = (int) ceil($srcW * $scale);
    $newH = (int) ceil($srcH * $scale);
    $offX = (int) (($newW - $dstW) / 2);
    $offY = (int) (($newH - $dstH) / 2);

    $canvas = imagecreatetruecolor($dstW, $dstH);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 18, 22, 30));
    imagecopyresampled($canvas, $src, 0, 0, $offX, $offY, $newW, $newH, $srcW, $srcH);

    return $canvas;
}

if (! is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

foreach ($cars as $carId => $car) {
    $dir = "{$outDir}/{$carId}";

    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $url = 'https://commons.wikimedia.org/w/api.php?'.http_build_query([
        'action' => 'query',
        'generator' => 'search',
        'gsrsearch' => $car['query'],
        'gsrnamespace' => 6,
        'gsrlimit' => 12,
        'prop' => 'imageinfo',
        'iiprop' => 'url|mime|size|extmetadata',
        'iiurlwidth' => 560,
        'format' => 'json',
        'formatversion' => 2,
    ]);

    $json = apiGet($url, $userAgent);

    if (! $json || empty($json['query']['pages'])) {
        echo "NO RESULTS for car {$carId} ({$car['query']})\n";

        continue;
    }

    $candidates = [];

    foreach ($json['query']['pages'] as $page) {
        $title = $page['title'] ?? '';
        $lower = mb_strtolower($title);

        if (! isset($page['imageinfo'][0])) {
            continue;
        }

        $info = $page['imageinfo'][0];

        if (! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
            continue;
        }

        if (($info['width'] ?? 0) < 1000) {
            continue;
        }

        $skip = false;

        foreach ($blacklist as $word) {
            if (str_contains($lower, $word)) {
                $skip = true;
                break;
            }
        }

        if ($skip) {
            continue;
        }

        $thumb = $info['thumburl'] ?? $info['url'];

        if (! $thumb) {
            continue;
        }

        $candidates[] = [
            'title' => $title,
            'thumb' => $thumb,
            'descriptionurl' => $info['descriptionurl'] ?? '',
            'artist' => strip_tags($info['extmetadata']['Artist']['value'] ?? ''),
            'license' => $info['extmetadata']['LicenseShortName']['value'] ?? '',
            'width' => $info['width'],
        ];
    }

    $candidates = array_slice($candidates, 0, 10);

    if (count($candidates) < 1) {
        echo "NO USABLE CANDIDATES for car {$carId}\n";

        continue;
    }

    $cellW = 420;
    $cellH = 270;
    $labelH = 26;
    $cols = 5;
    $rows = (int) ceil(count($candidates) / $cols);

    $sheet = imagecreatetruecolor($cellW * $cols, ($cellH + $labelH) * $rows);
    imagefill($sheet, 0, 0, imagecolorallocate($sheet, 10, 13, 18));
    $white = imagecolorallocate($sheet, 240, 245, 255);
    $gold = imagecolorallocate($sheet, 212, 175, 55);

    foreach ($candidates as $index => $candidate) {
        $file = "{$dir}/candidate-".($index + 1).'.jpg';

        if (! download($candidate['thumb'], $file, $userAgent)) {
            continue;
        }

        $info = @getimagesize($file);

        if (! $info) {
            continue;
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            default => null,
        };

        if (! $src) {
            continue;
        }

        $col = $index % $cols;
        $row = (int) floor($index / $cols);
        $x = $col * $cellW;
        $y = $row * ($cellH + $labelH);

        $cover = coverCopy($src, $cellW, $cellH, $file);
        imagecopy($sheet, $cover, $x, $y, 0, 0, $cellW, $cellH);

        $meta = sprintf('#%d  %dx%d  %s', $index + 1, $candidate['width'], 0, mb_substr($candidate['license'], 0, 24));
        imagestring($sheet, 4, $x + 10, $y + $cellH + 5, $meta, $white);

        imagedestroy($src);
        imagedestroy($cover);
    }

    $montage = "{$outDir}/montage-{$carId}.jpg";
    imagefilledrectangle($sheet, 0, ($cellH + $labelH) * $rows - 2, $cellW * $cols, ($cellH + $labelH) * $rows, $gold);
    imagejpeg($sheet, $montage, 88);
    imagedestroy($sheet);

    file_put_contents("{$outDir}/candidates-{$carId}.json", json_encode($candidates, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    echo "Car {$carId} ({$car['label']}): ".count($candidates)." candidates -> {$montage}\n";
}

echo "Done.\n";
