@php
    $theme = showroom_color_palette();
    $accent = $theme['light']['brand'];
    $accentText = $theme['document']['accent'];
    $accentOnDark = $theme['document']['on_dark'];
    $accentSoft = $theme['light']['brand_soft'];
    $accentBorder = $theme['light']['card_hover_border'];
    $onAccent = $theme['light']['on_brand'];
@endphp
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <title>תודה על הרכישה - {{ $brandName ?? showroom_name() }}</title>
</head>
<body style="margin: 0; padding: 0; background: #0b1220; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: #1f2937; -webkit-text-size-adjust: 100%;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; color: transparent; mso-hide: all;">
        תודה שנתת בנו אמון. החשבונית שלך מצורפת להודעה, וצוות {{ $brandName ?? showroom_name() }} כאן לכל שאלה.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #0b1220; padding: 36px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 620px; background: #ffffff; border-radius: 18px; overflow: hidden;">

                    <tr>
                        <td height="4" style="height: 4px; background: {{ $accent }}; font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>

                    <tr>
                        <td style="background: #0f172a; padding: 34px 24px 30px; text-align: center;">
                            <a href="{{ url('/') }}" style="text-decoration: none; display: inline-block; color: #e2e8f0;">
                                <img src="{{ brand_asset_url('light') }}"
                                     alt="{{ $brandName ?? showroom_name() }}"
                                     width="160" height="66"
                                     style="display: block; margin: 0 auto; border: 0; outline: none; text-decoration: none; width: 160px; height: auto; max-width: 160px;">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 36px 36px 10px;">
                            <p style="margin: 0 0 10px; font-size: 12px; letter-spacing: 3px; color: {{ $accentText }};">תודה על הרכישה</p>
                            <h1 style="margin: 0 0 22px; font-size: 28px; line-height: 1.35; color: #0f172a; font-weight: 700;">תודה שנתת בנו אמון</h1>

                            <p style="margin: 0 0 16px; font-size: 16px; line-height: 1.9; color: #1f2937;">שלום <bdi>{{ $customerName }}</bdi>,</p>

                            <p style="margin: 0 0 16px; font-size: 16px; line-height: 1.9; color: #334155;">
                                אנו שמחים שבחרת לרכוש את הרכב שלך אצלנו, ומודים לך על האמון שנתת בנו.
                                זה כבוד גדול ללוות אותך ברגע המיוחד הזה.
                            </p>

                            <p style="margin: 0 0 26px; font-size: 16px; line-height: 1.9; color: #334155;">
                                מאחלים לך נסיעות בטוחות, רגעים של גאווה בכל פעם שאתה מניע את הרכב,
                                והנאה מכל קילומטר. אנחנו כאן בשבילך גם אחרי המסירה.
                            </p>

                            <p style="margin: 0 0 12px; font-size: 13px; letter-spacing: 1px; color: #64748b;">פרטי הרכישה</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl" style="background: {{ $accentSoft }}; border: 1px solid {{ $accentBorder }}; border-radius: 14px; margin: 0 0 24px;">
                                <tr>
                                    <td style="padding: 18px 20px; border-right: 3px solid {{ $accent }}; border-radius: 14px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 14px; color: #64748b;">מספר חשבונית</td>
                                                <td style="padding: 6px 0; font-size: 14px; color: #0f172a; font-weight: 700; text-align: left;" dir="ltr">{{ $sale->invoice_no }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 14px; color: #64748b;">הרכב</td>
                                                <td style="padding: 6px 0; font-size: 14px; color: #0f172a; font-weight: 700; text-align: left;">{{ $sale->car?->title }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 14px; color: #64748b;">סה״כ לתשלום</td>
                                                <td style="padding: 6px 0; font-size: 15px; color: {{ $accentText }}; font-weight: 700; text-align: left;">{{ money($sale->total_amount) }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; font-size: 14px; color: #64748b;">תאריך הרכישה</td>
                                                <td style="padding: 6px 0; font-size: 14px; color: #0f172a; font-weight: 700; text-align: left;">{{ $sale->sale_date?->format('d/m/Y') }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 24px; font-size: 15px; line-height: 1.9; color: #334155;">
                                <span style="display: inline-block; background: #0f172a; color: #ffffff; font-size: 10px; letter-spacing: 1px; padding: 2px 7px; border-radius: 4px; vertical-align: middle;">PDF</span>
                                החשבונית הרשמית מצורפת להודעה זו כקובץ PDF, לתיעוד ולשמירה.
                            </p>

                            <p style="margin: 0 0 26px; font-size: 15px; line-height: 1.9; color: #334155;">
                                צוות הסוכנות עומד לרשותך בכל עת לשאלות על הרכב, לאחריות ולטיפולים לאחר הרכישה.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 28px;">
                                <tr>
                                    <td align="center" style="background: {{ $accent }}; border-radius: 8px;">
                                        <a href="{{ url('/') }}" style="display: inline-block; padding: 12px 28px; font-size: 14px; font-weight: 700; color: {{ $onAccent }}; text-decoration: none;">לאתר שלנו</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 4px; font-size: 15px; line-height: 1.9; color: #334155;">בכבוד רב ובהערכה,</p>
                            <p style="margin: 0; font-size: 16px; line-height: 1.9; color: {{ $accentText }}; font-weight: 700;">צוות {{ $brandName ?? showroom_name() }}</p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 0 36px;"><div style="border-top: 1px solid {{ $accentBorder }}; font-size: 0; line-height: 0;">&nbsp;</div></td>
                    </tr>

                    <tr>
                        <td style="background: #0f172a; padding: 28px 28px 24px; text-align: center; font-size: 13px; line-height: 2; color: #cbd5e1;">
                            <div style="font-size: 12px; letter-spacing: 3px; color: {{ $accentOnDark }}; margin-bottom: 4px;">{{ mb_strtoupper($brandName ?? showroom_name()) }}</div>
                            @if (filled($brandTagline ?? showroom_tagline('he')))
                                <div style="font-size: 11px; color: #94a3b8; margin-bottom: 10px;">{{ $brandTagline ?? showroom_tagline('he') }}</div>
                            @else
                                <div style="height: 6px;"></div>
                            @endif
                            <div dir="ltr">
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', showroom_contact('phone')) }}" style="color: #ffffff; text-decoration: none;">{{ showroom_contact('phone') }}</a>
                                <span style="color: #64748b;">&nbsp;|&nbsp;</span>
                                <a href="mailto:{{ showroom_contact('email') }}" style="color: #ffffff; text-decoration: none;">{{ showroom_contact('email') }}</a>
                            </div>
                            <div>{{ showroom_city_name('he') }}@if (trim(showroom_contact('address')) !== ''), {{ trim(showroom_contact('address')) }}@endif</div>
                            <div style="margin-top: 10px;">
                                <a href="{{ url('/') }}" style="color: {{ $accentOnDark }}; text-decoration: none;">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
                            </div>
                        </td>
                    </tr>
                </table>

                <p style="margin: 16px 0 0; font-size: 11px; line-height: 1.8; color: #94a3b8; text-align: center;">
                    הודעה זו נשלחה אוטומטית לאחר השלמת עסקת מכירה.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
