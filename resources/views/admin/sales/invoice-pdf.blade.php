<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>חשבונית {{ $sale->invoice_no }} — Nahya Luxury Motors</title>
    <style>
        body {
            font-family: dejavusans, sans-serif;
            color: #1e242e;
            font-size: 10pt;
            line-height: 1.55;
        }

        .frame {
            border: 2px solid #0e1a2b;
            padding: 3px;
        }

        .frame-inner {
            border: 1px solid #c9a227;
            padding: 15px 18px 12px;
        }

        table { border-collapse: collapse; }

        .head td { vertical-align: middle; }

        .company {
            text-align: center;
            font-size: 7.5pt;
            color: #4c5563;
            line-height: 1.7;
        }

        .company b {
            color: #0e1a2b;
            font-size: 8.5pt;
        }

        .docbox { text-align: center; }

        .doc-type {
            border: 2px solid #0e1a2b;
            padding: 5px 12px;
            font-size: 13pt;
            font-weight: bold;
            color: #0e1a2b;
            letter-spacing: 0.4px;
            text-align: center;
        }

        .doc-meta {
            font-size: 8.5pt;
            color: #4c5563;
            padding-top: 5px;
            line-height: 1.7;
            text-align: center;
        }

        .doc-meta b { color: #0e1a2b; }

        .section-title {
            margin: 13px 0 5px;
            font-size: 9pt;
            font-weight: bold;
            color: #a17c1a;
            letter-spacing: 1.2px;
        }

        table.grid { width: 100%; }

        table.grid th,
        table.grid td {
            border: 1px solid #c9cfd9;
            padding: 5px 8px;
            font-size: 9pt;
            vertical-align: top;
        }

        table.grid th {
            background: #eef1f6;
            color: #3c4552;
            text-align: right;
            font-weight: bold;
            width: 22%;
        }

        table.grid td { width: 28%; }

        table.items { width: 100%; margin-top: 2px; }

        table.items th {
            background: #0e1a2b;
            color: #ffffff;
            font-size: 9pt;
            padding: 7px 9px;
            text-align: right;
            border: 1px solid #0e1a2b;
        }

        table.items td {
            border: 1px solid #c9cfd9;
            padding: 8px 9px;
            font-size: 9.5pt;
        }

        table.items td.amount { font-weight: bold; }

        .bottom { width: 100%; margin-top: 12px; }

        .bottom .side { width: 58%; vertical-align: top; padding-left: 10px; }

        .bottom .money { width: 42%; vertical-align: top; }

        .note-box {
            border: 1px solid #c9cfd9;
            padding: 8px 10px;
            font-size: 9pt;
            color: #4c5563;
            line-height: 1.85;
        }

        .note-box b { color: #0e1a2b; }

        table.totals { width: 100%; }

        table.totals td {
            border: 1px solid #c9cfd9;
            padding: 5px 9px;
            font-size: 9pt;
        }

        table.totals .lbl { background: #f5f6f8; color: #3c4552; width: 60%; }

        table.totals .val { text-align: left; font-weight: bold; }

        table.totals tr.grand td {
            background: #0e1a2b;
            color: #e6cd77;
            font-weight: bold;
            font-size: 10pt;
        }

        .stamp {
            margin-top: 12px;
            border: 2px solid #227a42;
            color: #227a42;
            text-align: center;
            font-weight: bold;
            background: #eef8f1;
        }

        .stamp-main {
            font-size: 11pt;
            letter-spacing: 2px;
            padding: 4px 14px 0;
        }

        .stamp-sub {
            font-size: 6.5pt;
            letter-spacing: 1px;
            font-weight: normal;
            padding: 0 14px 4px;
        }

        table.sign { width: 100%; margin-top: 22px; }

        table.sign td.line-cell {
            width: 50%;
            border-bottom: 1px solid #7b8494;
            height: 9mm;
        }

        table.sign td.spacer { width: 4%; }

        table.sign td.cap-cell {
            width: 48%;
            font-size: 7.5pt;
            color: #5d6470;
            padding-top: 3px;
            text-align: center;
        }

        .thanks {
            margin-top: 16px;
            text-align: center;
            font-size: 9.5pt;
            color: #3c4552;
        }

        .thanks b { color: #a17c1a; }

        .foot {
            margin-top: 12px;
            border-top: 1px solid #c9cfd9;
            padding-top: 6px;
            text-align: center;
            font-size: 7.5pt;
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
                    <td width="30%">
                        @php($brandLogo = brand_asset_data_uri('dark', true))
                        @if ($brandLogo !== '')
                            <img src="{{ $brandLogo }}" alt="Nahya Luxury Motors" style="height: 15mm;">
                        @else
                            <div style="font-size: 18pt; font-weight: bold; letter-spacing: 4px; color: #0e1a2b;">NAHYA</div>
                            <div style="font-size: 6pt; letter-spacing: 3px; color: #a17c1a;">LUXURY MOTORS</div>
                        @endif
                    </td>
                    <td class="company" width="38%">
                        <b>Nahya Luxury Motors</b><br>
                        {{ showroom_city_name('he') }}@if (trim(showroom_contact('address')) !== ''), {{ trim(showroom_contact('address')) }}@endif<br>
                        {{ showroom_contact('phone') }} | {{ showroom_contact('email') }}
                    </td>
                    <td class="docbox" width="32%">
                        <table cellpadding="0" cellspacing="0" style="margin: 0 auto;">
                            <tr><td class="doc-type">חשבונית מכירה</td></tr>
                            <tr><td class="doc-meta">
                                מספר: <b>{{ $sale->invoice_no }}</b><br>
                                תאריך: <b>{{ $sale->sale_date?->format('d/m/Y') }}</b>
                            </td></tr>
                        </table>
                    </td>
                </tr>
            </table>

            <div class="section-title">פרטי הלקוח</div>
            <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <th>שם</th>
                    <td>{{ $customer?->full_name ?: '-' }}</td>
                    <th>תעודת זהות</th>
                    <td>{{ $customer?->national_id ?: '-' }}</td>
                </tr>
                <tr>
                    <th>טלפון</th>
                    <td>{{ $customer?->phone ? format_phone($customer->phone) : '-' }}</td>
                    <th>דוא״ל</th>
                    <td>{{ $customer?->email ?: '-' }}</td>
                </tr>
                <tr>
                    <th>עיר</th>
                    <td>{{ $customer?->city ?: '-' }}</td>
                    <th>כתובת</th>
                    <td>{{ $customer?->address ?: '-' }}</td>
                </tr>
            </table>

            <div class="section-title">פרטי הרכב</div>
            <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <th>דגם</th>
                    <td>{{ $car?->title ?: '-' }}</td>
                    <th>מותג</th>
                    <td>{{ $car?->brand?->name ?: '-' }}</td>
                </tr>
                <tr>
                    <th>מספר מלאי</th>
                    <td>{{ $car?->stock_no ?: '-' }}</td>
                    <th>שנה</th>
                    <td>{{ $car?->year ?: '-' }}</td>
                </tr>
                <tr>
                    <th>קילומטראז׳</th>
                    <td>{{ $car?->mileage !== null ? number_format((int) $car->mileage).' ק״מ' : '-' }}</td>
                    <th>צבע</th>
                    <td>{{ $car?->color ?: '-' }}</td>
                </tr>
            </table>

            <div class="section-title">פירוט הפריטים</div>
            <table class="items" width="100%" cellpadding="0" cellspacing="0">
                <thead>
                    <tr>
                        <th width="52%">תיאור</th>
                        <th width="16%">מספר מלאי</th>
                        <th width="12%">שנה</th>
                        <th width="20%">סכום</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $car?->title ?: '-' }}</td>
                        <td>{{ $car?->stock_no ?: '-' }}</td>
                        <td>{{ $car?->year ?: '-' }}</td>
                        <td class="amount">{{ money($sale->sale_price) }}</td>
                    </tr>
                </tbody>
            </table>

            <table class="bottom" cellpadding="0" cellspacing="0">
                <tr>
                    <td class="side">
                        <div class="note-box">
                            <div><b>נמכר על ידי:</b> {{ $sale->user?->name ?: '-' }}</div>
                            <div><b>אמצעי תשלום:</b> {{ match ($sale->payment_method) {
                                'cash' => 'מזומן',
                                'bank_transfer' => 'העברה בנקאית',
                                'check' => 'צ׳ק',
                                'card' => 'כרטיס אשראי',
                                'installment' => 'תשלומים',
                                'financing' => 'מימון',
                                'mixed' => 'תשלום משולב',
                                default => $sale->payment_method ?: '-',
                            } }}</div>
                            <div><b>הערות:</b> {{ $sale->notes ?: '-' }}</div>
                        </div>

                        @if ((float) $paid >= (float) $sale->total_amount && (float) $sale->total_amount > 0)
                            <table class="stamp" cellpadding="0" cellspacing="0">
                                <tr><td class="stamp-main">שולם</td></tr>
                                <tr><td class="stamp-sub">שולם במלואו</td></tr>
                            </table>
                        @endif
                    </td>
                    <td class="money">
                        <table class="totals" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="lbl">סה״כ לפני הנחה</td>
                                <td class="val">{{ money($sale->sale_price) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">הנחה</td>
                                <td class="val">{{ money($sale->discount) }}</td>
                            </tr>
                            <tr class="grand">
                                <td>סה״כ לתשלום</td>
                                <td class="val">{{ money($sale->total_amount) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">שולם</td>
                                <td class="val">{{ money($paid) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">יתרה לתשלום</td>
                                <td class="val">{{ money(max(0, (float) $sale->total_amount - $paid)) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            @if ($payments->isNotEmpty())
                <div class="section-title">פירוט התשלומים</div>
                <table class="grid" width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <th>אמצעי תשלום</th>
                        <th>סכום</th>
                        <th>אסמכתא</th>
                        <th>תאריך</th>
                    </tr>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ match ($payment->method) {
                                'cash' => 'מזומן',
                                'bank_transfer' => 'העברה בנקאית',
                                'check' => 'צ׳ק',
                                'card' => 'כרטיס אשראי',
                                'installment' => 'תשלומים',
                                'financing' => 'מימון',
                                default => $payment->method,
                            } }}</td>
                            <td>{{ money($payment->amount) }}</td>
                            <td>{{ $payment->reference ?: '-' }}</td>
                            <td>{{ ($payment->paid_at ?? $sale->sale_date)?->format('d/m/Y') }}</td>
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

            <div class="thanks">
                תודה שרכשתם אצל <b>Nahya Luxury Motors</b>. אנו מודים לכם על האמון בנו.
            </div>

            <div class="foot">
                מסמך זה הופק ממערכת הניהול של Nahya Luxury Motors | נכון לתאריך {{ $sale->sale_date?->format('d/m/Y') }}
            </div>
        </div>
    </div>
</body>
</html>
