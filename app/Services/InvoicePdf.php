<?php

namespace App\Services;

use App\Models\Sale;
use App\Support\InvoiceLanguageToFont;
use App\Support\InvoiceStamp;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class InvoicePdf
{
    /**
     * Render the sale invoice as a Hebrew, right-to-left PDF document.
     */
    public function render(Sale $sale): string
    {
        $sale->loadMissing(['car.brand', 'customer', 'user', 'payments']);

        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        // Selawik is Microsoft's open, metric-compatible replacement for
        // Segoe UI, the face used by the approved invoice design. Hebrew and
        // Arabic runs switch to Noto Sans (see InvoiceLanguageToFont) because
        // Selawik only covers Latin, Greek and Cyrillic.
        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $fontData['selawik'] = [
            'R' => 'Selawik-Regular.ttf',
            'B' => 'Selawik-Bold.ttf',
            'useOTL' => 0xFF,
        ];
        $fontData['notosanshebrew'] = [
            'R' => 'NotoSansHebrew-Regular.ttf',
            'B' => 'NotoSansHebrew-Bold.ttf',
            // Noto Sans Hebrew ships a GDEF table mPDF cannot parse, and plain
            // Hebrew needs no OpenType shaping, so the font is used without OTL.
            'useOTL' => 0,
        ];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'selawik',
            'default_font_size' => 10,
            'tempDir' => $tempDir,
            'fontDir' => array_merge(
                (new ConfigVariables)->getDefaults()['fontDir'],
                [resource_path('fonts/mpdf')]
            ),
            'fontdata' => $fontData,
            'backupSubsFont' => ['notosanshebrew'],
            'useSubstitutions' => true,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'languageToFont' => new InvoiceLanguageToFont,
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 18,
            'margin_footer' => 8,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle('חשבונית '.$sale->invoice_no);
        $mpdf->SetAuthor('Nahya Luxury Motors');
        $mpdf->SetCreator('Nahya Luxury Motors');

        $mpdf->WriteHTML(view('admin.sales.invoice-pdf', $this->viewData($sale))->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * The data the invoice template needs, including the paid stamp.
     *
     * @return array<string, mixed>
     */
    public function viewData(Sale $sale): array
    {
        $sale->loadMissing(['car.brand', 'customer', 'user', 'payments']);

        $paid = (float) $sale->payments->sum('amount');
        $paidInFull = $paid >= (float) $sale->total_amount && (float) $sale->total_amount > 0;

        return [
            'sale' => $sale,
            'customer' => $sale->customer,
            'car' => $sale->car,
            'payments' => $sale->payments,
            'paid' => $paid,
            'paidInFull' => $paidInFull,
            'stamp' => $paidInFull ? (new InvoiceStamp)->dataUri() : null,
        ];
    }

    /**
     * A filesystem-safe file name for the invoice download.
     */
    public function filename(Sale $sale): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $sale->invoice_no) ?: 'invoice';

        return 'invoice-'.$safe.'.pdf';
    }

    /**
     * Stream the invoice inline to the browser.
     */
    public function response(Sale $sale): Response
    {
        return response($this->render($sale), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->filename($sale).'"',
        ]);
    }
}
