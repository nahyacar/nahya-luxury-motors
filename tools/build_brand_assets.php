<?php

/**
 * Build the neutral bundled brand artwork used before the showroom uploads
 * its own logos: dark/light lockups, square mark and favicon.
 *
 * The generated PNGs are committed to the repository, so this script only
 * needs to be run when the placeholder artwork itself changes.
 *
 * Usage: php tools/build_brand_assets.php
 */
$target = __DIR__.'/../public/images/brand';

if (! is_dir($target) && ! mkdir($target, 0775, true) && ! is_dir($target)) {
    fwrite(STDERR, "Cannot create {$target}\n");
    exit(1);
}

$findFont = static function (array $names): string {
    $directories = [
        getenv('WINDIR').'/Fonts',
        '/usr/share/fonts/truetype/dejavu',
        '/usr/share/fonts/truetype/liberation',
        '/Library/Fonts',
    ];

    foreach ($directories as $directory) {
        if (! is_string($directory) || ! is_dir($directory)) {
            continue;
        }

        foreach ($names as $name) {
            if (is_file($directory.'/'.$name)) {
                return $directory.'/'.$name;
            }
        }
    }

    fwrite(STDERR, 'No suitable font found for: '.implode(', ', $names)."\n");
    exit(1);
};

$serifBold = $findFont(['georgiab.ttf', 'DejaVuSerif-Bold.ttf', 'LiberationSerif-Bold.ttf']);
$sans = $findFont(['segoeui.ttf', 'DejaVuSans.ttf', 'LiberationSans-Regular.ttf']);

$gold = [207, 167, 23];
$goldLight = [227, 196, 91];
$goldDark = [138, 107, 11];
$navy = [14, 26, 43];
$white = [255, 255, 255];

$canvas = static function (int $width, int $height) {
    $image = imagecreatetruecolor($width, $height);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

    return $image;
};

$color = static function ($image, array $rgb, int $alpha = 0): int {
    return imagecolorallocatealpha($image, $rgb[0], $rgb[1], $rgb[2], $alpha);
};

$resize = static function ($source, int $width, int $height) use ($canvas) {
    $destination = $canvas($width, $height);
    imagealphablending($destination, false);
    imagecopyresampled($destination, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

    return $destination;
};

$save = static function ($image, string $path): void {
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagepng($image, $path, 9);
    echo 'Wrote '.basename($path).' ('.imagesx($image).'x'.imagesy($image).")\n";
};

$textBox = static function (string $font, int $size, string $text): array {
    $box = imagettfbbox($size, 0, $font, $text);

    return [
        'left' => min($box[0], $box[6]),
        'right' => max($box[2], $box[4]),
        'top' => min($box[5], $box[7]),
        'bottom' => max($box[1], $box[3]),
        'width' => max($box[2], $box[4]) - min($box[0], $box[6]),
        'height' => max($box[1], $box[3]) - min($box[5], $box[7]),
    ];
};

$drawCenteredText = static function ($image, string $font, int $size, string $text, int $centerX, int $centerY, int $fill): void {
    $box = imagettfbbox($size, 0, $font, $text);
    $width = max($box[2], $box[4]) - min($box[0], $box[6]);
    $height = max($box[1], $box[3]) - min($box[5], $box[7]);
    $x = (int) round($centerX - $width / 2 - min($box[0], $box[6]));
    $y = (int) round($centerY - $height / 2 - min($box[5], $box[7]));
    imagettftext($image, $size, 0, $x, $y, $fill, $font, $text);
};

$drawTrackedText = static function ($image, string $font, int $size, string $text, int $tracking, int $x, int $y, int $fill): int {
    $cursor = $x;

    foreach (str_split($text) as $character) {
        imagettftext($image, $size, 0, (int) round($cursor), $y, $fill, $font, $character);
        $box = imagettfbbox($size, 0, $font, $character);
        $cursor += (max($box[2], $box[4]) - min($box[0], $box[6])) + $tracking;
    }

    return (int) round($cursor - $x - $tracking);
};

$drawRing = static function ($image, int $centerX, int $centerY, int $radius, int $thickness, int $fill): void {
    imagesetthickness($image, $thickness);
    imageellipse($image, $centerX, $centerY, $radius * 2, $radius * 2, $fill);
};

// Square mark: gold double ring with an "LS" monogram.
$mark = $canvas(1024, 1024);
imagealphablending($mark, true);
$markGold = $color($mark, $gold);
$drawRing($mark, 512, 512, 430, 44, $markGold);
$drawRing($mark, 512, 512, 376, 10, $markGold);
$drawCenteredText($mark, $serifBold, 330, 'LS', 512, 520, $markGold);

$save($resize($mark, 512, 512), $target.'/logo-mark.png');

// Favicon: a gold roundel with a navy monogram for strong tab contrast.
$faviconHigh = $canvas(256, 256);
imagealphablending($faviconHigh, true);
imagefilledellipse($faviconHigh, 128, 128, 244, 244, $color($faviconHigh, $gold));
$drawCenteredText($faviconHigh, $serifBold, 118, 'LS', 128, 132, $color($faviconHigh, $navy));
$save($resize($faviconHigh, 64, 64), __DIR__.'/../public/favicon.png');

// Also ship a matching .ico wrapper (embedded PNG, supported by all current browsers).
$faviconPng = file_get_contents(__DIR__.'/../public/favicon.png');
$ico = pack('vvv', 0, 1, 1)
    .pack('CCCCvvVV', 64, 64, 0, 0, 1, 32, strlen($faviconPng), 22)
    .$faviconPng;
file_put_contents(__DIR__.'/../public/favicon.ico', $ico);
echo "Wrote favicon.ico\n";

// Lockups: mark + two-line wordmark, in dark-on-light and light-on-dark variants.
$buildLockup = static function (array $wordColor, array $subColor) use (
    $canvas, $color, $resize, $save, $textBox, $drawTrackedText, $serifBold, $sans, $gold, $mark, $target
): void {
    $width = 1600;
    $height = 658;
    $lockup = $canvas($width, $height);
    imagealphablending($lockup, true);

    $markSize = 380;
    $markImage = $resize($mark, $markSize, $markSize);
    imagecopy($lockup, $markImage, 110, (int) round(($height - $markSize) / 2), 0, 0, $markSize, $markSize);

    $textLeft = 565;
    $headlineFont = 158;
    $headlineTop = 170;
    $headlineBox = $textBox($serifBold, $headlineFont, 'LUXURY');
    imagettftext(
        $lockup,
        $headlineFont,
        0,
        $textLeft - $headlineBox['left'],
        $headlineTop - $headlineBox['top'],
        $color($lockup, $wordColor),
        $serifBold,
        'LUXURY'
    );

    $ruleY = $headlineTop + $headlineBox['height'] + 44;
    imagefilledrectangle($lockup, $textLeft, $ruleY, $textLeft + 150, $ruleY + 7, $color($lockup, $gold));

    $subTop = $ruleY + 46;
    $subFont = 64;
    $subBox = $textBox($sans, $subFont, 'SHOWROOM');
    $subBaseline = $subTop - $subBox['top'];
    $drawTrackedText(
        $lockup,
        $sans,
        $subFont,
        'SHOWROOM',
        19,
        $textLeft,
        $subBaseline,
        $color($lockup, $subColor)
    );

    $save($resize($lockup, 800, 329), $target.'/'.($wordColor === [255, 255, 255] ? 'logo-light.png' : 'logo-dark.png'));
};

$buildLockup($navy, $goldDark);
$buildLockup($white, $goldLight);

echo "Done.\n";
