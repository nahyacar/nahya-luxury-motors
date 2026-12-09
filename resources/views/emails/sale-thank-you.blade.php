<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>תודה על הרכישה — Nahya Luxury Motors</title>
</head>
<body style="margin: 0; padding: 0; background: #0f172a; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: #1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #0f172a; padding: 32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width: 100%; max-width: 600px; background: #ffffff; border-radius: 16px; overflow: hidden;">
                    <tr>
                        <td style="background: #0f172a; padding: 28px 24px; text-align: center;">
                            <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 30px; letter-spacing: 7px; color: #ffffff;">NAHYA</div>
                            <div style="margin-top: 6px; font-size: 11px; letter-spacing: 4px; color: #c9a227; text-transform: uppercase;">Luxury Motors</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 32px 8px;">
                            <p style="margin: 0 0 6px; font-size: 13px; letter-spacing: 2px; color: #a17c1a; text-transform: uppercase;">Nahya Luxury Motors</p>
                            <h1 style="margin: 0 0 18px; font-size: 26px; line-height: 1.35; color: #0f172a;">תודה על הרכישה ועל האמון בנו</h1>
                            <p style="margin: 0 0 14px; font-size: 16px; line-height: 1.8;">שלום {{ $customerName }},</p>
                            <p style="margin: 0 0 22px; font-size: 16px; line-height: 1.8;">
                                תודה שרכשת את <strong>{{ $sale->car?->title }}</strong>
                                אצל <strong>Nahya Luxury Motors</strong>. אנו מודים לך על האמון בנו,
                                ושמחים להיות חלק מהרגע המיוחד הזה.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #f8f5ec; border: 1px solid #e7dfc9; border-radius: 12px; margin: 0 0 22px;">
                                <tr>
                                    <td style="padding: 16px 18px; font-size: 14px; line-height: 2;">
                                        <div><span style="color: #6b7280;">מספר חשבונית:</span> <strong style="color: #0f172a;">{{ $sale->invoice_no }}</strong></div>
                                        <div><span style="color: #6b7280;">הרכב:</span> <strong style="color: #0f172a;">{{ $sale->car?->title }}</strong></div>
                                        <div><span style="color: #6b7280;">סה״כ לתשלום:</span> <strong style="color: #a17c1a;">{{ money($sale->total_amount) }}</strong></div>
                                        <div><span style="color: #6b7280;">תאריך הרכישה:</span> <strong style="color: #0f172a;">{{ $sale->sale_date?->format('d/m/Y') }}</strong></div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 18px; font-size: 15px; line-height: 1.8; color: #374151;">
                                החשבונית שלך מצורפת להודעה זו כקובץ PDF לצורכי תיעוד.
                            </p>

                            <p style="margin: 0 0 22px; font-size: 15px; line-height: 1.8; color: #374151;">
                                צוות הסוכנות עומד לרשותך בכל עת, לשאלות על הרכב או לשירותי אחריות וטיפול לאחר הרכישה.
                            </p>

                            <hr style="border: 0; border-top: 1px solid #e5e7eb; margin: 24px 0;">

                            <p style="margin: 0; font-size: 15px; line-height: 1.8; color: #374151;">
                                נשמח לראותך שוב,
                                <br>
                                <strong>צוות Nahya Luxury Motors</strong>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background: #f4f1e8; padding: 20px 24px; text-align: center; font-size: 13px; line-height: 1.9; color: #475569;">
                            <div dir="ltr">{{ showroom_contact('phone') }} &nbsp;·&nbsp; {{ showroom_contact('email') }}</div>
                            <div>{{ showroom_city_name('he') }}@if (trim(showroom_contact('address')) !== ''), {{ trim(showroom_contact('address')) }}@endif</div>
                        </td>
                    </tr>
                </table>
                <p style="margin: 16px 0 0; font-size: 11px; color: #94a3b8;">הודעה אוטומטית לאחר השלמת עסקת מכירה.</p>
            </td>
        </tr>
    </table>
</body>
</html>
