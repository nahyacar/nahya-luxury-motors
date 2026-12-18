<?php

namespace App\Services;

use App\Models\Document;
use App\Support\InvoiceLanguageToFont;
use App\Support\InvoiceStamp;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

class DocumentPdf
{
    /**
     * Render a legal document (tax invoice, receipt, credit note or sale
     * confirmation) as a Hebrew, right-to-left PDF.
     */
    public function render(Document $document, bool $copy = false): string
    {
        $document->loadMissing([
            'sale.car.brand',
            'sale.customer',
            'sale.user',
            'sale.payments.receipt',
            'payment',
            'parent',
        ]);

        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $fontData['selawik'] = [
            'R' => 'Selawik-Regular.ttf',
            'B' => 'Selawik-Bold.ttf',
            'useOTL' => 0xFF,
        ];
        $fontData['notosanshebrew'] = [
            'R' => 'NotoSansHebrew-Regular.ttf',
            'B' => 'NotoSansHebrew-Bold.ttf',
            'useOTL' => 0,
        ];

        $previousLocale = app()->getLocale();
        app()->setLocale('he');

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
            'margin_left' => 11,
            'margin_right' => 11,
            'margin_top' => 12,
            'margin_bottom' => 16,
            'margin_footer' => 8,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($document->label().' '.$document->number_display);
        $mpdf->SetAuthor(showroom_name());
        $mpdf->SetCreator(showroom_name());

        try {
            $mpdf->WriteHTML(view('admin.documents.pdf', $this->viewData($document, $copy))->render());

            return $mpdf->Output('', Destination::STRING_RETURN);
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /**
     * Data for the document template, including the paid stamp.
     *
     * @return array<string, mixed>
     */
    public function viewData(Document $document, bool $copy = false): array
    {
        $document->loadMissing([
            'sale.payments.receipt',
            'sale.user',
            'sale.customer',
            'sale.car.brand',
            'payment.receipt',
            'parent',
        ]);

        $sale = $document->sale;
        $gross = (float) $document->gross_total;
        $paid = (float) ($sale?->payments?->sum('amount') ?? 0);
        $paidInFull = $gross > 0 && $paid + 0.009 >= $gross;

        $showStamp = $paidInFull
            && ! $document->isCreditNote()
            && ! $document->isReceipt()
            && ! $document->isCancelled();

        return [
            'document' => $document,
            'sale' => $sale,
            'seller' => $document->seller_snapshot ?? [],
            'customer' => $document->customer_snapshot ?? [],
            'car' => $document->car_snapshot ?? [],
            'payments' => $sale?->payments ?? collect(),
            'paid' => $paid,
            'paidInFull' => $paidInFull,
            'stamp' => $showStamp ? (new InvoiceStamp)->dataUri() : null,
            'copy' => $copy,
        ];
    }

    public function filename(Document $document, bool $copy = false): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $document->number_display) ?: 'document';

        return ($copy ? 'copy-' : 'document-').$safe.'.pdf';
    }

    public function response(Document $document, bool $copy = false): Response
    {
        return response($this->render($document, $copy), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->filename($document, $copy).'"',
        ]);
    }
}
