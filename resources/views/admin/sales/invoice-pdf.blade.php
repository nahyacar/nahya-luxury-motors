<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>חשבונית {{ $sale->invoice_no }} — Nahya Luxury Motors</title>
    <style>
        body {
            font-family: dejavusans, sans-serif;
            color: #1f2937;
            font-size: 10.5pt;
            line-height: 1.6;
        }

        .brand {
            font-family: dejavusans, sans-serif;
            font-size: 25pt;
            letter-spacing: 6px;
            color: #0f172a;
            font-weight: bold;
        }

        .brand-sub {
            margin-top: 2px;
            font-size: 8pt;
            letter-spacing: 4px;
            color: #a17c1a;
        }

        .doc-title {
            font-size: 19pt;
            color: #0f172a;
            font-weight: bold;
        }

        .muted {
            color: #6b7280;
        }

        .small {
            font-size: 8.5pt;
        }

        .box {
            background: #f8f5ec;
            border: 1px solid #e7dfc9;
            padding: 9px 11px;
        }

        .box-title {
            color: #a17c1a;
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .row {
            margin-bottom: 3px;
        }

        .label {
            color: #6b7280;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        table.items th {
            background: #0f172a;
            color: #ffffff;
            font-size: 9.5pt;
            padding: 7px 8px;
            text-align: right;
        }

        table.items td {
            border-bottom: 1px solid #e5e7eb;
            padding: 8px;
        }

        table.totals {
            border-collapse: collapse;
        }

        table.totals td {
            padding: 5px 8px;
        }

        table.totals tr.grand td {
            border-top: 2px solid #0f172a;
            color: #0f172a;
            font-weight: bold;
            font-size: 12pt;
        }

        table.payments {
            width: 100%;
            border-collapse: collapse;
        }

        table.payments th {
            background: #f4f1e8;
            color: #475569;
            font-size: 9pt;
            padding: 6px 8px;
            text-align: right;
        }

        table.payments td {
            border-bottom: 1px solid #eef0f3;
            padding: 6px 8px;
        }

        .footer {
            margin-top: 18px;
            border-top: 1px solid #e5e7eb;
            padding-top: 9px;
            color: #6b7280;
            font-size: 8.5pt;
            text-align: center;
        }

        .thanks {
            margin-top: 14px;
            color: #0f172a;
            font-size: 11pt;
            text-align: center;
        }
    </style>
</head>
<body>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 3px solid #c9a227; padding-bottom: 10px;">
        <tr>
            <td width="50%" style="text-align: right; vertical-align: top;">
                @php($brandLogo = brand_asset_data_uri('dark', true))
                @if ($brandLogo !== '')
                    <img src="{{ $brandLogo }}" alt="Nahya Luxury Motors" style="height: 17mm;">
                @else
                    <div class="brand">NAHYA</div>
                    <div class="brand-sub">LUXURY MOTORS</div>
                @endif
            </td>
            <td width="50%" style="text-align: left; vertical-align: top;">
                <div class="doc-title">חשבונית מכירה</div>
                <div class="row small">מספר חשבונית: <strong>{{ $sale->invoice_no }}</strong></div>
                <div class="row small">תאריך: <strong>{{ $sale->sale_date?->format('d/m/Y') }}</strong></div>
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 12px;">
        <tr>
            <td width="48%" valign="top" class="box">
                <div class="box-title">פרטי הלקוח</div>
                <div class="row"><span class="label">שם:</span> <strong>{{ $customer?->full_name ?: '-' }}</strong></div>
                <div class="row"><span class="label">תעודת זהות:</span> {{ $customer?->national_id ?: '-' }}</div>
                <div class="row"><span class="label">טלפון:</span> {{ $customer?->phone ? format_phone($customer->phone) : '—' }}</div>
                <div class="row"><span class="label">דוא״ל:</span> {{ $customer?->email ?: '-' }}</div>
                <div class="row"><span class="label">עיר:</span> {{ $customer?->city ?: '-' }}</div>
                <div class="row"><span class="label">כתובת:</span> {{ $customer?->address ?: '-' }}</div>
            </td>
            <td width="4%"></td>
            <td width="48%" valign="top" class="box">
                <div class="box-title">פרטי הרכב</div>
                <div class="row"><span class="label">דגם:</span> <strong>{{ $car?->title ?: '-' }}</strong></div>
                <div class="row"><span class="label">מותג:</span> {{ $car?->brand?->name ?: '-' }}</div>
                <div class="row"><span class="label">מספר מלאי:</span> {{ $car?->stock_no ?: '-' }}</div>
                <div class="row"><span class="label">שנה:</span> {{ $car?->year ?: '-' }}</div>
                <div class="row"><span class="label">קילומטראז׳:</span> {{ $car?->mileage !== null ? number_format((int) $car->mileage).' ק״מ' : '—' }}</div>
                <div class="row"><span class="label">צבע:</span> {{ $car?->color ?: '-' }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>תיאור</th>
                <th>מספר מלאי</th>
                <th>שנה</th>
                <th>סכום</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $car?->title ?: '-' }}</td>
                <td>{{ $car?->stock_no ?: '-' }}</td>
                <td>{{ $car?->year ?: '-' }}</td>
                <td>{{ money($sale->sale_price) }}</td>
            </tr>
        </tbody>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 10px;">
        <tr>
            <td width="55%" valign="top" style="padding-top: 8px;">
                @if ($sale->notes)
                    <div class="small"><span class="label">הערות:</span> {{ $sale->notes }}</div>
                @endif
                <div class="small" style="margin-top: 6px;">
                    <span class="label">נמכר על ידי:</span> {{ $sale->user?->name ?: '-' }}
                </div>
            </td>
            <td width="45%" valign="top">
                <table class="totals" width="100%">
                    <tr>
                        <td class="label">סה״כ לפני הנחה</td>
                        <td style="text-align: left;">{{ money($sale->sale_price) }}</td>
                    </tr>
                    <tr>
                        <td class="label">הנחה</td>
                        <td style="text-align: left;">{{ money($sale->discount) }}</td>
                    </tr>
                    <tr class="grand">
                        <td>סה״כ לתשלום</td>
                        <td style="text-align: left;">{{ money($sale->total_amount) }}</td>
                    </tr>
                    <tr>
                        <td class="label">שולם</td>
                        <td style="text-align: left;">{{ money($paid) }}</td>
                    </tr>
                    <tr>
                        <td class="label">יתרה לתשלום</td>
                        <td style="text-align: left;"><strong>{{ money(max(0, (float) $sale->total_amount - $paid)) }}</strong></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($payments->isNotEmpty())
        <div style="margin-top: 14px;">
            <div class="box-title" style="margin-bottom: 5px;">פירוט התשלומים</div>
            <table class="payments">
                <thead>
                    <tr>
                        <th>אמצעי תשלום</th>
                        <th>סכום</th>
                        <th>אסמכתא</th>
                        <th>תאריך תשלום</th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        </div>
    @endif

    <div class="thanks">
        תודה שרכשתם אצל Nahya Luxury Motors. אנו מודים לכם על האמון בנו.
    </div>

    <div class="footer">
        <div>{{ showroom_contact('phone') }} &nbsp;|&nbsp; {{ showroom_contact('email') }}</div>
        <div>{{ showroom_city_name('he') }}@if (trim(showroom_contact('address')) !== ''), {{ trim(showroom_contact('address')) }}@endif</div>
        <div style="margin-top: 4px;">מסמך זה הופק ממערכת הניהול של Nahya Luxury Motors.</div>
    </div>
</body>
</html>
