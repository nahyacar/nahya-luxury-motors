<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private DocumentPdf $pdf) {}

    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $documents = $query
            ->with(['sale.customer', 'sale.car', 'creator'])
            ->latest('issued_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Tax invoices keep their VAT in the ledger even when cancelled;
        // the credit note issued against them offsets it below.
        $taxVat = (float) Document::query()
            ->whereIn('type', [
                Document::TYPE_TAX_INVOICE,
                Document::TYPE_TAX_INVOICE_RECEIPT,
            ])
            ->sum('vat_amount');

        $creditVat = (float) Document::query()
            ->whereNull('cancelled_at')
            ->where('type', Document::TYPE_CREDIT_NOTE)
            ->sum('vat_amount');

        $stats = [
            'count' => Document::query()->count(),
            'tax_total' => (float) Document::query()
                ->whereIn('type', [
                    Document::TYPE_TAX_INVOICE,
                    Document::TYPE_TAX_INVOICE_RECEIPT,
                    Document::TYPE_BUSINESS_INVOICE,
                ])
                ->whereNull('cancelled_at')
                ->sum('gross_total'),
            'vat_total' => round($taxVat - $creditVat, 2),
            'allocation_missing' => Document::query()
                ->where('allocation_status', Document::ALLOCATION_MISSING)
                ->whereNull('cancelled_at')
                ->count(),
        ];

        return view('admin.documents.index', [
            'documents' => $documents,
            'stats' => $stats,
            'types' => [
                Document::TYPE_TAX_INVOICE,
                Document::TYPE_TAX_INVOICE_RECEIPT,
                Document::TYPE_BUSINESS_INVOICE,
                Document::TYPE_RECEIPT,
                Document::TYPE_CREDIT_NOTE,
                Document::TYPE_SALE_CONFIRMATION,
            ],
        ]);
    }

    /**
     * Accountant-friendly CSV export for a month or a date range.
     */
    public function export(Request $request): StreamedResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $documents = $this->filteredQuery($request)
            ->with(['sale.customer', 'creator'])
            ->orderBy('issued_at')
            ->orderBy('id')
            ->get();

        $filename = 'tax-documents-'.($request->filled('month') ? $request->query('month') : now()->format('Y-m-d')).'.csv';

        return response()->streamDownload(function () use ($documents) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'סוג מסמך',
                'מספר מסמך',
                'תאריך הפקה',
                'תאריך עסקה',
                'חשבונית פנימית',
                'לקוח',
                'ת.ז / ח.פ',
                'סה״כ',
                'לפני מע״מ',
                'מע״מ',
                'מסלול מע״מ',
                'מספר הקצאה',
                'סטטוס',
            ]);

            foreach ($documents as $document) {
                $customer = $document->customer_snapshot ?? [];
                $isBusiness = ($customer['entity_type'] ?? 'private') === 'business';

                fputcsv($handle, [
                    $document->label(),
                    $document->number_display,
                    $document->issued_at?->format('Y-m-d H:i'),
                    $document->sale_date?->format('Y-m-d'),
                    $document->sale?->invoice_no,
                    $isBusiness
                        ? (($customer['business_name'] ?? '') ?: ($customer['full_name'] ?? ''))
                        : ($customer['full_name'] ?? ''),
                    $isBusiness
                        ? ($customer['business_number'] ?? '')
                        : ($customer['national_id'] ?? ''),
                    number_format((float) $document->gross_total, 2, '.', ''),
                    number_format((float) $document->net_total, 2, '.', ''),
                    number_format((float) $document->vat_amount, 2, '.', ''),
                    $document->trackLabel(),
                    $document->allocation_status === Document::ALLOCATION_PROVIDED
                        ? $document->allocation_number
                        : ($document->allocation_status === Document::ALLOCATION_MISSING ? 'חסר' : ''),
                    $document->isCancelled() ? 'מבוטל' : ($document->status === Document::STATUS_ISSUED ? 'הופק' : $document->status),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Request $request, Document $document)
    {
        return $this->pdf->response($document, $request->boolean('copy'));
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Document::query();

        if ($request->filled('search')) {
            $term = trim((string) $request->query('search'));

            $query->where(function (Builder $inner) use ($term) {
                $inner->where('number_display', 'like', "%{$term}%")
                    ->orWhere('allocation_number', 'like', "%{$term}%")
                    ->orWhereHas('sale', function (Builder $sale) use ($term) {
                        $sale->where('invoice_no', 'like', "%{$term}%")
                            ->orWhereHas('customer', function (Builder $customer) use ($term) {
                                $customer->where('full_name', 'like', "%{$term}%")
                                    ->orWhere('business_name', 'like', "%{$term}%")
                                    ->orWhere('business_number', 'like', "%{$term}%")
                                    ->orWhere('national_id', 'like', "%{$term}%");
                            });
                    });
            });
        }

        if ($request->filled('type') && in_array($request->query('type'), [
            Document::TYPE_TAX_INVOICE,
            Document::TYPE_TAX_INVOICE_RECEIPT,
            Document::TYPE_BUSINESS_INVOICE,
            Document::TYPE_RECEIPT,
            Document::TYPE_CREDIT_NOTE,
            Document::TYPE_SALE_CONFIRMATION,
        ], true)) {
            $query->where('type', $request->query('type'));
        }

        if ($request->query('status') === 'cancelled') {
            $query->whereNotNull('cancelled_at');
        } elseif ($request->query('status') === 'issued') {
            $query->whereNull('cancelled_at');
        }

        if ($request->filled('month')) {
            [$year, $month] = explode('-', (string) $request->query('month'));

            if (checkdate((int) $month, 1, (int) $year)) {
                $query->whereYear('issued_at', (int) $year)
                    ->whereMonth('issued_at', (int) $month);
            }
        }

        if ($request->filled('from')) {
            $query->whereDate('issued_at', '>=', $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('issued_at', '<=', $request->query('to'));
        }

        return $query;
    }
}
