<?php

/**
 * Build the brand image assets from the supplied emblem artwork.
 *
 * Usage: php tools/build_brand_assets.php "C:\path\to\emblem.png"
 */
$source = $argv[1] ?? __DIR__.'/../storage/app/brand-source.png';
$target = __DIR__.'/../public/images/brand';

if (! is_file($source)) {
    fwrite(STDERR, "Source image not found: {$source}\n");
    exit(1);
}

if (! is_dir($target) && ! mkdir($target, 0775, true) && ! is_dir($target)) {
    fwrite(STDERR, "Cannot create {$target}\n");
    exit(1);
}

$image = imagecreatefrompng($source);

if (! $image) {
    fwrite(STDERR, "Cannot read {$source}\n");
    exit(1);
}

$width = imagesx($image);
$height = imagesy($image);

/**
 * Resize a transparent PNG and keep the alpha channel.
 */
$resize = static function ($image, int $newWidth, int $newHeight) {
    $canvas = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
    imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, imagesx($image), imagesy($image));

    return $canvas;
};

$save = static function ($image, string $path): void {
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagepng($image, $path, 9);
    echo "Wrote {$path} (".imagesx($image).'x'.imagesy($image).")\n";
};

/**
 * Remove the dark plate from the artwork so the gold logo can sit on a light
 * header. Pixels are kept in proportion to their luminance and opacity, which
 * leaves the gold strokes intact and drops the near-black background.
 */
$keyDark = static function ($image, int $floor = 52, int $range = 74) {
    $width = imagesx($image);
    $height = imagesy($image);
    $canvas = imagecreatetruecolor($width, $height);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $color = imagecolorat($image, $x, $y);
            $alpha = ($color >> 24) & 0x7F;
            $red = ($color >> 16) & 0xFF;
            $green = ($color >> 8) & 0xFF;
            $blue = $color & 0xFF;

            $luminance = 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
            $keep = max(0, min(1, ($luminance - $floor) / $range));
            $opacity = (1 - $alpha / 127) * $keep;
            $newAlpha = 127 - (int) round($opacity * 127);

            imagesetpixel($canvas, $x, $y, imagecolorallocatealpha($canvas, $red, $green, $blue, $newAlpha));
        }
    }

    return $canvas;
};

// Full lockup: emblem + "Nahya" + "Luxury Motors Ltd."
$lockup = $resize($image, 480, (int) round($height * 480 / $width));
$save($lockup, $target.'/nahya-lockup.png');

// The same lockup without the dark plate, for light headers and sign-in cards.
$save($keyDark($lockup), $target.'/nahya-lockup-light.png');

// Emblem only (wings, car arc and the N), used beside the wordmark.
$crop = imagecrop($image, ['x' => 120, 'y' => 55, 'width' => 1300, 'height' => 478]);
$emblem = $resize($crop, 360, (int) round(478 * 360 / 1300));
$save($emblem, $target.'/nahya-emblem.png');

// Square mark for compact placements (favicon, app icon).
$square = imagecrop($image, ['x' => 500, 'y' => 60, 'width' => 470, 'height' => 470]);
$mark = $resize($square, 256, 256);
$save($mark, $target.'/nahya-mark.png');

$icon = $resize($square, 64, 64);
$save($icon, __DIR__.'/../public/favicon.png');

echo "Done.\n";
