@php
    $brandName = $seller['name'] ?? showroom_name();
    $theme = showroom_color_palette();
    $accentBorder = $theme['document']['border'];
    $accentText = $theme['document']['accent'];
    $accentOnDark = $theme['document']['on_dark'];
    $taxRate = (float) ($document->vat_rate ?? 0);
    $taxRateLabel = rtrim(rtrim(number_format($taxRate, 2, '.', ''), '0'), '.');
    $isReceipt = $document->isReceipt();
    $isCredit = $document->isCreditNote();
    $isConfirmation = $document->type === \App\Models\Document::TYPE_SALE_CONFIRMATION;
    $isCancelled = $document->isCancelled();
    $isBusiness = ($customer['entity_type'] ?? 'private') === 'business';
    $businessTypeLabel = match ($seller['business_type'] ?? 'licensed') {
        'company' => 'חברה בע״מ',
        'exempt' => 'עוסק פטור',
        default => 'עוסק מורשה',
    };
    $businessNumberLabel = ($seller['business_type'] ?? 'licensed') === 'company' ? 'ח.פ' : 'ע.מ';
    $carTitle = $car['title'] ?? $sale?->car?->title ?? '-';
    $docNumber = $document->number_display;
    $docDate = $document->issued_at?->format('d/m/Y') ?? '-';
    $saleDate = $document->sale_date?->format('d/m/Y') ?? $docDate;
    $rowPayments = $isReceipt
        ? collect([$document->payment])->filter()
        : collect($payments);
    $remaining = max(0, (float) $document->gross_total - (float) $paid);
    $customerName = $isBusiness
        ? (($customer['business_name'] ?? '') ?: ($customer['full_name'] ?? '-'))
        : ($customer['full_name'] ?? '-');
    $customerIdLabel = $isBusiness ? 'ע.מ / ח.פ' : 'תעודת זהות';
    $customerIdValue = $isBusiness
        ? (($customer['business_number'] ?? '') ?: '—')
        : (($customer['national_id'] ?? '') ?: '—');
    $paymentMethods = [
        'cash' => 'מזומן',
        'bank_transfer' => 'העברה בנקאית',
        'check' => 'צ׳ק',
        'card' => 'כרטיס אשראי',
        'installment' => 'תשלומים',
        'financing' => 'מימון',
        'mixed' => 'תשלום משולב',
    ];
    $conditionLabel = ($car['condition'] ?? '') === 'new' ? 'חדש' : 'משומש';
    $brandLogo = brand_asset_data_uri('dark', true);
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="he">
<head>
    <meta charset="utf-8">
    <title>{{ $document->label() }} {{ $docNumber }} — {{ $brandName }}</title>
    <style>
        body {
            font-family: selawik, sans-serif;
            color: #1e242e;
            font-size: 9.6pt;
            line-height: 1.55;
        }

        .frame { border: 2px solid #0e1a2b; padding: 3px; }
        .frame-inner { border: 1px solid {{ $accentBorder }}; padding: 14px 16px 12px; }
        table { border-collapse: collapse; }
        .head td { vertical-align: middle; }

        .company { text-align: right; font-size: 7.8pt; color: #4c5563; line-height: 1.65; }
        .company b { color: #0e1a2b; font-size: 9pt; }
        .company .biz-type { color: {{ $accentText }}; font-weight: bold; }

        .docbox { text-align: left; }
        .doc-type {
            border: 2px solid #0e1a2b;
            padding: 5px 12px;
            font-size: 14pt;
            font-weight: bold;
            color: #0e1a2b;
            text-align: center;
            letter-spacing: 0.3px;
        }
        .doc-type.exempt { border-color: #4c5563; color: #1e242e; }
        .doc-type.credit { border-color: #9b1c1c; color: #9b1c1c; }
        .doc-meta { font-size: 8.4pt; color: #4c5563; padding-top: 5px; line-height: 1.7; text-align: center; }
        .doc-meta b { color: #0e1a2b; }

        .badge {
            display: inline-block;
            padding: 1px 8px;
            font-size: 7.2pt;
            font-weight: bold;
            border-radius: 3px;
            letter-spacing: 0.5px;
        }
        .badge-origin { border: 1px solid #0e1a2b; color: #0e1a2b; background: #f3f5f9; }
        .badge-copy { border: 1px solid {{ $accentText }}; color: {{ $accentText }}; background: #fbf7ea; }
        .badge-cancel { background: #fde8e8; color: #9b1c1c; border: 1px solid #e0a3a3; }
        .badge-warn { background: #fff4df; color: #8a5300; border: 1px solid #e6c07c; }
        .badge-ok { background: #e8f5ec; color: #1c6b3a; border: 1px solid #9ccfae; }

        .top-rule { border-top: 2px solid #0e1a2b; margin-top: 8px; }

        .section-title {
            margin: 11px 0 4px;
            font-size: 8.8pt;
            font-weight: bold;
            color: {{ $accentText }};
            letter-spacing: 0.7px;
        }

        table.grid { width: 100%; }
        table.grid th,
        table.grid td {
            border: 1px solid #c9cfd9;
            padding: 4px 7px;
            font-size: 8.5pt;
            vertical-align: top;
        }
        table.grid th {
            background: #eef1f6;
            color: #3c4552;
            text-align: right;
            font-weight: bold;
            width: 18%;
        }
        table.grid td { width: 32%; }

        .notice {
            border: 1px solid #e6c07c;
            background: #fff8ea;
            color: #6b4300;
            padding: 6px 9px;
            margin-top: 9px;
            font-size: 8.4pt;
        }
        .notice.ok { border-color: #9ccfae; background: #eef8f1; color: #1c6b3a; }
        .notice.danger { border-color: #e0a3a3; background: #fdeeee; color: #8a1c1c; }
        .notice b { color: inherit; }

        .allocation {
            border: 1px solid {{ $accentBorder }};
            background: #fafbfd;
            padding: 6px 9px;
            margin-top: 9px;
            font-size: 8.6pt;
        }
        .allocation b { color: #0e1a2b; }

        table.items { width: 100%; margin-top: 2px; }
        table.items th {
            background: #0e1a2b;
            color: #ffffff;
            font-size: 8.5pt;
            padding: 6px 7px;
            text-align: right;
            border: 1px solid #0e1a2b;
        }
        table.items td {
            border: 1px solid #c9cfd9;
            padding: 6px 7px;
            font-size: 9pt;
            vertical-align: top;
        }
        table.items td.amount { font-weight: bold; }
        table.items .line-desc { font-weight: bold; color: #0e1a2b; }
        table.items .line-sub { font-size: 7.8pt; color: #5d6470; }

        .bottom { width: 100%; margin-top: 11px; }
        .bottom .side { width: 56%; vertical-align: top; padding-left: 10px; }
        .bottom .money { width: 44%; vertical-align: top; }

        .note-box {
            border: 1px solid #c9cfd9;
            padding: 7px 9px;
            font-size: 8.4pt;
            color: #4c5563;
            line-height: 1.8;
        }
        .note-box b { color: #0e1a2b; }

        table.totals { width: 100%; }
        table.totals td {
            border: 1px solid #c9cfd9;
            padding: 4px 8px;
            font-size: 8.8pt;
        }
        table.totals .lbl { background: #f5f6f8; color: #3c4552; width: 62%; }
        table.totals .val { text-align: left; font-weight: bold; }
        table.totals tr.sub td { font-size: 8.2pt; color: #3c4552; }
        table.totals tr.grand td {
            background: #0e1a2b;
            color: {{ $accentOnDark }};
            font-weight: bold;
            font-size: 9.6pt;
        }
        table.totals tr.due td { background: #fff4df; color: #6b4300; font-weight: bold; }
        table.totals tr.paid td.val { color: #1c6b3a; }

        .stamp { margin-top: 8px; text-align: left; }
        .stamp img { width: 22mm; height: 22mm; }
        .stamp-caption { font-size: 7.4pt; color: #5d6470; margin-top: 1px; text-align: left; }

        table.sign { width: 100%; margin-top: 18px; }
        table.sign td.line-cell { width: 46%; border-bottom: 1px solid #7b8494; height: 9mm; }
        table.sign td.spacer { width: 8%; }
        table.sign td.cap-cell { width: 46%; font-size: 7.5pt; color: #5d6470; padding-top: 3px; text-align: center; }

        .thanks { margin-top: 14px; text-align: center; font-size: 9pt; color: #3c4552; }
        .thanks b { color: {{ $accentText }}; }

        .foot {
            margin-top: 10px;
            border-top: 1px solid #c9cfd9;
            padding-top: 5px;
            text-align: center;
            font-size: 7.2pt;
            color: #7b8494;
            line-height: 1.8;
        }
    </style>
</head>
<body>
    <div class="frame">
        <div class="frame-inner">
            <table class="head" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="29%">
                        @if ($brandLogo !== '')
                            <img src="{{ $brandLogo }}" alt="{{ $brandName }}" style="height: 15mm;">
                        @else
                            <div style="font-size: 13pt; font-weight: bold; color: #0e1a2b;">{{ $brandName }}</div>
                        @endif
                    </td>
                    <td class="company" width="38%">
                        <b>{{ $brandName }}</b>
                        <span class="biz-type"> · {{ $businessTypeLabel }}</span><br>
                        {{ $businessNumberLabel }}: <b>{{ ($seller['business_number'] ?? '') !== '' ? $seller['business_number'] : '—' }}</b><br>
                        {{ $seller['address'] ?? '' }}@if (! empty($seller['city'])), {{ $seller['city'] }}@endif<br>
                        {{ $seller['phone'] ?? '' }} | {{ $seller['email'] ?? '' }}
                    </td>
                    <td class="docbox" width="33%">
                        <table cellpadding="0" cellspacing="0" style="margin: 0 0 0 auto;">
                            <tr>
                                <td class="doc-type {{ $isCredit ? 'credit' : ($isConfirmation ? 'exempt' : '') }}">
                                    {{ $document->label() }}
                                </td>
                            </tr>
                            <tr>
                                <td class="doc-meta">
                                    מספר: <b>{{ $docNumber }}</b><br>
                                    תאריך הפקה: <b>{{ $docDate }}</b>@if ($saleDate !== $docDate) · תאריך עסקה: <b>{{ $saleDate }}</b>@endif
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: center; padding-top: 4px;">
                                    <span class="badge {{ $copy ? 'badge-copy' : 'badge-origin' }}">{{ $copy ? 'העתק' : 'מקור' }}</span>
                                    @if ($isCancelled)
                                        <span class="badge badge-cancel">מבוטל</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <div class="top-rule"></div>

            @if ($isCredit)
                <div class="notice danger">
                    <b>תעודת זיכוי</b> — מסמך זה מבטל את המסמך
                    <b>{{ $document->parent?->number_display ?? '—' }}</b>
                    @if ($document->parent?->issued_at)
                        מתאריך {{ $document->parent->issued_at->format('d/m/Y') }}
                    @endif
                    . סכום הזיכוי: <b>{{ money($document->gross_total) }}</b>.
                </div>
            @elseif ($isConfirmation)
                <div class="notice">
                    <b>אישור מכירה</b> — זהו מסמך פנימי ואינו חשבונית מס. יש להשלים את פרטי המיסוי של האולם בהגדרות כדי להפיק חשבונית מס תקינה.
                </div>
            @elseif ($document->isCancelled())
                <div class="notice danger">
                    <b>מסמך מבוטל</b> — הוצאה תעודת זיכוי בגין מסמך זה{{ $document->cancel_reason ? ': '.$document->cancel_reason : '' }}.
                </div>
            @endif

            <div class="section-title">פרטי המוכר</div>
            <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <th>שם העסק</th>
                    <td>{{ $brandName }}</td>
                    <th>סוג עוסק</th>
                    <td>{{ $businessTypeLabel }} ({{ $businessNumberLabel }} {{ ($seller['business_number'] ?? '') ?: '—' }})</td>
                </tr>
                <tr>
                    <th>כתובת</th>
                    <td>{{ trim(($seller['address'] ?? '').', '.($seller['city'] ?? ''), ', ') ?: '—' }}</td>
                    <th>טלפון / דוא״ל</th>
                    <td>{{ $seller['phone'] ?? '—' }} | {{ $seller['email'] ?? '—' }}</td>
                </tr>
            </table>

            <div class="section-title">פרטי הלקוח</div>
            <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <th>{{ $isBusiness ? 'שם העסק' : 'שם' }}</th>
                    <td>{{ $customerName }}</td>
                    <th>{{ $customerIdLabel }}</th>
                    <td>{{ $customerIdValue }}</td>
                </tr>
                <tr>
                    <th>{{ $isBusiness ? 'איש קשר' : 'טלפון' }}</th>
                    <td>{{ $isBusiness ? (($customer['full_name'] ?? '') ?: '—') : (($customer['phone'] ?? '') ?: '—') }}</td>
                    <th>טלפון / דוא״ל</th>
                    <td>{{ ($customer['phone'] ?? '') ?: '—' }} | {{ ($customer['email'] ?? '') ?: '—' }}</td>
                </tr>
                <tr>
                    <th>עיר</th>
                    <td>{{ ($customer['city'] ?? '') ?: '—' }}</td>
                    <th>כתובת</th>
                    <td>{{ ($customer['address'] ?? '') ?: '—' }}</td>
                </tr>
            </table>

            <div class="section-title">פרטי הרכב</div>
            <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <th>דגם</th>
                    <td>{{ $carTitle }}</td>
                    <th>מותג</th>
                    <td>{{ ($car['brand'] ?? '') ?: '—' }}</td>
                </tr>
                <tr>
                    <th>מספר מלאי</th>
                    <td>{{ ($car['stock_no'] ?? '') ?: '—' }}</td>
                    <th>מספר רישוי</th>
                    <td>{{ ($car['license_plate'] ?? '') ?: '—' }}</td>
                </tr>
                <tr>
                    <th>שנה</th>
                    <td>{{ ($car['year'] ?? '') ?: '—' }}</td>
                    <th>קילומטראז׳</th>
                    <td>{{ isset($car['mileage']) && $car['mileage'] !== null ? number_format((int) $car['mileage']).' ק״מ' : '—' }}</td>
                </tr>
                <tr>
                    <th>צבע</th>
                    <td>{{ ($car['color'] ?? '') ?: '—' }}</td>
                    <th>מצב</th>
                    <td>{{ $conditionLabel }}</td>
                </tr>
            </table>

            @if (($document->allocation_status ?? 'not_required') === 'provided')
                <div class="allocation">
                    <b>מספר הקצאה (רשות המסים):</b> {{ $document->allocation_number }}
                </div>
            @elseif (($document->allocation_status ?? 'not_required') === 'missing')
                <div class="notice danger">
                    <b>נדרש מספר הקצאה — טרם הוזן.</b>
                    הסכום החייב במע״מ עולה על התקרה הקבועה בחוק, ויש להשלים מספר הקצאה מרשות המסים לפני מסירת החשבונית.
                </div>
            @endif

            <div class="section-title">
                @if ($isCredit)
                    פירוט הזיכוי
                @elseif ($isReceipt)
                    פירוט התשלום
                @else
                    פירוט הפריטים
                @endif
            </div>
            <table class="items" width="100%" cellpadding="0" cellspacing="0">
                <thead>
                    <tr>
                        <th width="54%">תיאור</th>
                        <th width="10%">כמות</th>
                        <th width="18%">מחיר יחידה</th>
                        <th width="18%">סכום</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($isReceipt)
                        @php
                            $receiptPayment = $document->payment;
                            $receiptMethod = $paymentMethods[$receiptPayment->method ?? 'cash'] ?? ($receiptPayment->method ?? 'מזומן');
                        @endphp
                        <tr>
                            <td>
                                <div class="line-desc">קבלה בגין תשלום — {{ $receiptMethod }}</div>
                                <div class="line-sub">
                                    חשבונית פנימית: {{ $sale?->invoice_no ?? '—' }}
                                    @if ($document->parent?->number_display)
                                        · חשבונית: {{ $document->parent->number_display }}
                                    @endif
                                    @if ($receiptPayment?->reference)
                                        · אסמכתא: {{ $receiptPayment->reference }}
                                    @endif
                                </div>
                            </td>
                            <td>1</td>
                            <td>{{ money($document->gross_total) }}</td>
                            <td class="amount">{{ money($document->gross_total) }}</td>
                        </tr>
                    @elseif ($isCredit)
                        <tr>
                            <td>
                                <div class="line-desc">ביטול עסקת מכירה — {{ $carTitle }}</div>
                                <div class="line-sub">
                                    בגין {{ $document->parent?->label() ?? 'מסמך' }} {{ $document->parent?->number_display ?? '' }}
                                    @if ($sale?->invoice_no) · חשבונית פנימית: {{ $sale->invoice_no }}@endif
                                </div>
                            </td>
                            <td>1</td>
                            <td>{{ money($document->gross_total) }}</td>
                            <td class="amount">{{ money($document->gross_total) }}</td>
                        </tr>
                    @else
                        <tr>
                            <td>
                                <div class="line-desc">{{ $carTitle }}</div>
                                <div class="line-sub">
                                    {{ ($car['brand'] ?? '') ?: '' }}
                                    @if (! empty($car['stock_no'])) · מלאי {{ $car['stock_no'] }}@endif
                                    @if (! empty($car['year'])) · {{ $car['year'] }}@endif
                                </div>
                            </td>
                            <td>1</td>
                            <td>{{ money($document->gross_total + (float) ($sale?->discount ?? 0)) }}</td>
                            <td class="amount">{{ money($document->gross_total + (float) ($sale?->discount ?? 0)) }}</td>
                        </tr>
                        @if ((float) ($sale?->discount ?? 0) > 0)
                            <tr>
                                <td>
                                    <div class="line-desc">הנחה</div>
                                    <div class="line-sub">הנחה שניתנה במסגרת העסקה</div>
                                </td>
                                <td>—</td>
                                <td>—</td>
                                <td class="amount">-{{ money($sale->discount) }}</td>
                            </tr>
                        @endif
                    @endif
                </tbody>
            </table>

            <table class="bottom" cellpadding="0" cellspacing="0">
                <tr>
                    <td class="side">
                        <div class="note-box">
                            @if ($isReceipt)
                                <div><b>אמצעי תשלום:</b> {{ $paymentMethods[$document->payment->method ?? 'cash'] ?? ($document->payment->method ?? '—') }}</div>
                                <div><b>אסמכתא:</b> {{ $document->payment?->reference ?: '—' }}</div>
                                <div><b>תאריך תשלום:</b> {{ $document->payment?->paid_at?->format('d/m/Y') ?? $docDate }}</div>
                            @else
                                <div><b>נמכר על ידי:</b> {{ $sale?->user?->name ?: '—' }}</div>
                                <div><b>אמצעי תשלום:</b> {{ $paymentMethods[$sale?->payment_method ?? 'cash'] ?? ($sale?->payment_method ?? '—') }}</div>
                                <div><b>סטטוס עסקה:</b> {{ $sale?->payment_status === 'paid' ? 'שולמה במלואה' : ($sale?->payment_status === 'partial' ? 'שולמה חלקית' : 'ממתינה לתשלום') }}</div>
                                <div><b>הערות:</b> {{ $document->notes ?: ($sale?->notes ?: '—') }}</div>
                            @endif
                        </div>

                        @if ($stamp)
                            <div class="stamp">
                                <img src="{{ $stamp }}" alt="שולם" style="width: 22mm; height: 22mm;">
                                <div class="stamp-caption">שולם במלואו</div>
                            </div>
                        @endif
                    </td>
                    <td class="money">
                        <table class="totals" width="100%" cellpadding="0" cellspacing="0">
                            @if ($isReceipt)
                                <tr>
                                    <td class="lbl">אמצעי תשלום</td>
                                    <td class="val">{{ $paymentMethods[$document->payment->method ?? 'cash'] ?? ($document->payment->method ?? '—') }}</td>
                                </tr>
                                <tr class="grand">
                                    <td>סכום שהתקבל</td>
                                    <td class="val">{{ money($document->gross_total) }}</td>
                                </tr>
                            @elseif ($document->vat_track === 'margin' && ! $isConfirmation)
                                <tr class="sub">
                                    <td class="lbl">סה״כ מכירה (כולל מע״מ)</td>
                                    <td class="val">{{ money($document->gross_total) }}</td>
                                </tr>
                                <tr class="sub">
                                    <td class="lbl">עלות רכישה לקיזוז</td>
                                    <td class="val">{{ money($document->margin_purchase ?? 0) }}</td>
                                </tr>
                                <tr class="sub">
                                    <td class="lbl">פער חייב במע״מ</td>
                                    <td class="val">{{ money($document->margin_gross ?? 0) }}</td>
                                </tr>
                                <tr class="sub">
                                    <td class="lbl">מע״מ על הפער ({{ $taxRateLabel }}%)</td>
                                    <td class="val">{{ money($document->margin_vat ?? 0) }}</td>
                                </tr>
                                <tr class="grand">
                                    <td>{{ $isCredit ? 'סכום הזיכוי' : 'סה״כ לתשלום' }}</td>
                                    <td class="val">{{ money($document->gross_total) }}</td>
                                </tr>
                            @elseif ($document->vat_track === 'exempt')
                                <tr class="sub">
                                    <td class="lbl">פטור ממס ערך מוסף</td>
                                    <td class="val">עוסק פטור</td>
                                </tr>
                                <tr class="grand">
                                    <td>{{ $isCredit ? 'סכום הזיכוי' : 'סה״כ לתשלום' }}</td>
                                    <td class="val">{{ money($document->gross_total) }}</td>
                                </tr>
                            @elseif ($isConfirmation || $isCredit)
                                <tr class="sub">
                                    <td class="lbl">סה״כ לפני מע״מ</td>
                                    <td class="val">{{ money($document->net_total) }}</td>
                                </tr>
                                <tr class="sub">
                                    <td class="lbl">מע״מ {{ $taxRateLabel }}%</td>
                                    <td class="val">{{ money($document->vat_amount) }}</td>
                                </tr>
                                <tr class="grand">
                                    <td>{{ $isCredit ? 'סכום הזיכוי' : 'סה״כ לתשלום' }}</td>
                                    <td class="val">{{ money($document->gross_total) }}</td>
                                </tr>
                            @else
                                <tr class="sub">
                                    <td class="lbl">סה״כ לפני מע״מ</td>
                                    <td class="val">{{ money($document->net_total) }}</td>
                                </tr>
                                <tr class="sub">
                                    <td class="lbl">מע״מ {{ $taxRateLabel }}%</td>
                                    <td class="val">{{ money($document->vat_amount) }}</td>
                                </tr>
                                <tr class="grand">
                                    <td>סה״כ לתשלום</td>
                                    <td class="val">{{ money($document->gross_total) }}</td>
                                </tr>
                            @endif

                            @if (! $isReceipt && ! $isCredit)
                                <tr class="paid">
                                    <td class="lbl">שולם</td>
                                    <td class="val">{{ money($paid) }}</td>
                                </tr>
                                <tr class="{{ $remaining > 0.009 ? 'due' : 'paid' }}">
                                    <td class="lbl">יתרה לתשלום</td>
                                    <td class="val">{{ money($remaining) }}</td>
                                </tr>
                            @endif
                        </table>
                    </td>
                </tr>
            </table>

            @if ($rowPayments->isNotEmpty())
                <div class="section-title">פירוט התשלומים</div>
                <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <th style="width: 20%;">אמצעי תשלום</th>
                        <th style="width: 18%;">סכום</th>
                        <th style="width: 20%;">אסמכתא</th>
                        <th style="width: 18%;">תאריך</th>
                        <th style="width: 24%;">מספר קבלה</th>
                    </tr>
                    @foreach ($rowPayments as $payment)
                        <tr>
                            <td>{{ $paymentMethods[$payment->method] ?? $payment->method }}</td>
                            <td>{{ money($payment->amount) }}</td>
                            <td>{{ $payment->reference ?: '—' }}</td>
                            <td>{{ ($payment->paid_at ?? $document->issued_at)?->format('d/m/Y') }}</td>
                            <td>{{ $payment->receipt?->number_display ?? ($isReceipt ? $docNumber : '—') }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <table class="sign" cellpadding="0" cellspacing="0">
                <tr>
                    <td class="line-cell"></td>
                    <td class="spacer"></td>
                    <td class="line-cell"></td>
                </tr>
                <tr>
                    <td class="cap-cell">חתימת המוכר</td>
                    <td class="spacer"></td>
                    <td class="cap-cell">חתימת הלקוח</td>
                </tr>
            </table>

            @if (! $isCredit)
                <div class="thanks">
                    תודה שרכשתם אצל <b>{{ $brandName }}</b>. אנו מודים לכם על האמון בנו.
                </div>
            @endif

            <div class="foot">
                {{ $document->label() }} {{ $docNumber }} · הופק על ידי {{ $brandName }} · נכון לתאריך {{ $docDate }}
                <br>
                מסמך זה הופק אוטומטית ממערכת ניהול האולם. יש לשמור את המסמך בהתאם לדרישות פקודת מס הכנסה וחוק מע״מ.
            </div>
        </div>
    </div>
</body>
</html>
