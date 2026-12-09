Nahya Luxury Motors

שלום {{ $customerName }},
תודה שרכשת את {{ $sale->car?->title }} אצל Nahya Luxury Motors. אנו מודים לך על האמון בנו ושמחים להיות חלק מהרגע הזה.

מספר חשבונית: {{ $sale->invoice_no }}
הרכב: {{ $sale->car?->title }}
סה״כ לתשלום: {{ money($sale->total_amount) }}
תאריך הרכישה: {{ $sale->sale_date?->format('d/m/Y') }}

החשבונית שלך מצורפת להודעה זו כקובץ PDF לצורכי תיעוד.

צוות הסוכנות עומד לרשותך בכל עת, לשאלות על הרכב או לשירותי אחריות וטיפול לאחר הרכישה.

נשמח לראותך שוב,
צוות Nahya Luxury Motors

{{ showroom_contact('phone') }} · {{ showroom_contact('email') }}
{{ showroom_city_name('he') }}@if (trim(showroom_contact('address')) !== ''), {{ trim(showroom_contact('address')) }}@endif

הודעה אוטומטית לאחר השלמת עסקת מכירה.
