<?php

$files = ['nahya-lockup.png', 'nahya-mark.png', 'nahya-emblem.png'];

foreach ($files as $name) {
    $path = dirname(__DIR__).'/public/images/brand/'.$name;

    if (! file_exists($path)) {
        echo "missing $name\n";

        continue;
    }

    $im = imagecreatefrompng($path);
    $w = imagesx($im);
    $h = imagesy($im);
    imagealphablending($im, false);
    imagesavealpha($im, true);

    $transparent = 0;

    for ($x = 0; $x < $w; $x++) {
        for ($y = 0; $y < $h; $y++) {
            $color = imagecolorat($im, $x, $y);
            $r = ($color >> 16) & 0xFF;
            $g = ($color >> 8) & 0xFF;
            $b = $color & 0xFF;
            $a = ($color >> 24) & 0x7F;

            if ($a >= 100) {
                continue;
            }

            $luma = ($r * 299 + $g * 587 + $b * 114) / 1000;

            // Turn near-black background pixels transparent, keep the gold artwork.
            if ($luma <= 24) {
                $alpha = 127;
            } elseif ($luma < 60) {
                $alpha = (int) round(127 * (1 - (($luma - 24) / 36)));
                $alpha = max(0, min(127, $alpha));
            } else {
                continue;
            }

            imagesetpixel($im, $x, $y, imagecolorallocatealpha($im, $r, $g, $b, $alpha));
            $transparent++;
        }
    }

    imagepng($im, $path);
    imagedestroy($im);

    echo "$name: $transparent pixels softened\n";
}
