<?php

namespace App\Support;

/**
 * Renders the round "שולם" (paid) rubber stamp used on sale invoices.
 *
 * mPDF cannot draw CSS circles, so the stamp is painted with GD at four times
 * the final resolution, tilted like a real rubber stamp, then downscaled to a
 * crisp PNG. The image is cached in storage and reused by every invoice.
 */
class InvoiceStamp
{
    /**
     * The ink colour of the stamp. It is the showroom green (#227a42) blended
     * with white at 85% opacity, which is how the stamp looks on paper.
     */
    private const INK = [67, 142, 94];

    /**
     * Bump when the painting changes so cached PNGs are rebuilt.
     */
    private const VERSION = 3;

    /**
     * A data URI of the paid stamp, or null when GD or the font is missing.
     */
    public function dataUri(): ?string
    {
        $font = resource_path('fonts/mpdf/NotoSansHebrew-Bold.ttf');

        if (! is_file($font) || ! function_exists('imagettftext')) {
            return null;
        }

        $directory = storage_path('app/mpdf');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $target = $directory.'/stamp-'.md5($font.filemtime($font).'|'.self::VERSION).'.png';

        if (! is_file($target)) {
            $this->paint($font, $target);
        }

        $png = @file_get_contents($target);

        return $png === false ? null : 'data:image/png;base64,'.base64_encode($png);
    }

    private function paint(string $font, string $target): void
    {
        $size = 600;
        $canvas = $size * 4;

        $image = imagecreatetruecolor($canvas, $canvas);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, $canvas - 1, $canvas - 1, $white);
        imageantialias($image, true);

        $ink = imagecolorallocate($image, ...self::INK);

        // The mock-up draws a 2px ring around an 84px circle. GD ignores
        // thickness for ellipses, so the ring is an outer disc with a white
        // disc punched out of its middle.
        $thickness = (int) round($canvas * 2 / 84);
        $margin = (int) round($canvas * 2 / 84);
        $diameter = $canvas - 2 * $margin;
        imagefilledellipse($image, intdiv($canvas, 2), intdiv($canvas, 2), $diameter, $diameter, $ink);
        imagefilledellipse(
            $image,
            intdiv($canvas, 2),
            intdiv($canvas, 2),
            $diameter - 2 * $thickness,
            $diameter - 2 * $thickness,
            $white
        );

        // GD draws left to right, so the Hebrew word is reversed for display.
        $text = implode('', array_reverse(mb_str_split('שולם')));
        $fontSize = (int) round($canvas * 13 / 84);
        $box = imagettfbbox($fontSize, 0, $font, $text);

        $x = intdiv($canvas, 2) - intdiv($box[0] + $box[2], 2);
        $y = intdiv($canvas, 2) - intdiv($box[1] + $box[7], 2);

        imagettftext($image, $fontSize, 0, $x, $y, $ink, $font, $text);

        // Tilt the stamp the way it is pressed on paper (CSS rotate(-12deg)).
        $tilted = imagerotate($image, 12, $white);
        imagedestroy($image);

        $width = imagesx($tilted);
        $height = imagesy($tilted);
        $cropped = imagecrop($tilted, [
            'x' => intdiv($width - $canvas, 2),
            'y' => intdiv($height - $canvas, 2),
            'width' => $canvas,
            'height' => $canvas,
        ]);
        imagedestroy($tilted);

        $final = imagescale($cropped, $size, $size, IMG_BICUBIC);
        imagedestroy($cropped);

        // Interpolation can leave the white background a shade off pure white
        // (#fdfdfd), which shows up as a faint square around the stamp on the
        // page. Snap every near-white pixel back to white so the stamp blends
        // into the paper.
        $pureWhite = imagecolorallocate($final, 255, 255, 255);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $rgb = imagecolorat($final, $x, $y);

                if ((($rgb >> 16) & 0xFF) >= 250 && (($rgb >> 8) & 0xFF) >= 250 && ($rgb & 0xFF) >= 250) {
                    imagesetpixel($final, $x, $y, $pureWhite);
                }
            }
        }

        imagepng($final, $target, 9);
        imagedestroy($final);
    }
}
