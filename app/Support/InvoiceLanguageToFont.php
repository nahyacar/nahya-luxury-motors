<?php

namespace App\Support;

use Mpdf\Language\LanguageToFont;

/**
 * Chooses the invoice font per script.
 *
 * Latin text uses Selawik, Microsoft's open, metric-compatible replacement for
 * Segoe UI, so numbers, dates and car names match the approved design. Hebrew
 * and Arabic use Noto Sans, which keeps the same neutral look while covering
 * every letter used by customers of the showroom.
 */
class InvoiceLanguageToFont extends LanguageToFont
{
    private const FONTS = [
        'taameydavidclm' => 'notosanshebrew',
    ];

    /**
     * @return array{0: bool, 1: string}
     */
    public function getLanguageOptions($llcc, $adobeCJK)
    {
        [$coreSuitable, $unifont] = parent::getLanguageOptions($llcc, $adobeCJK);

        return [$coreSuitable, self::FONTS[$unifont] ?? $unifont];
    }
}
