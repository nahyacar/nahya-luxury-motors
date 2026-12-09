<?php

namespace App\Services;

use App\Models\Sale;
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

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'default_font_size' => 10,
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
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

        $mpdf->WriteHTML(view('admin.sales.invoice-pdf', [
            'sale' => $sale,
            'customer' => $sale->customer,
            'car' => $sale->car,
            'payments' => $sale->payments,
            'paid' => (float) $sale->payments->sum('amount'),
        ])->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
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
