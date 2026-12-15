{{ $brandName ?? showroom_name() }}
{{ $brandTagline ?? showroom_tagline('he') }}

שלום {{ $customerName }},

תודה שנתת בנו אמון.
אנו שמחים שבחרת לרכוש את הרכב שלך אצלנו, ומודים לך על האמון שנתת בנו.
זה כבוד גדול ללוות אותך ברגע המיוחד הזה.

מאחלים לך נסיעות בטוחות, רגעים של גאווה בכל פעם שאתה מניע את הרכב,
והנאה מכל קילומטר. אנחנו כאן בשבילך גם אחרי המסירה.

פרטי הרכישה
מספר חשבונית: {{ $sale->invoice_no }}
הרכב: {{ $sale->car?->title }}
סה״כ לתשלום: {{ money($sale->total_amount) }}
תאריך הרכישה: {{ $sale->sale_date?->format('d/m/Y') }}

החשבונית הרשמית מצורפת להודעה זו כקובץ PDF, לתיעוד ולשמירה.

צוות הסוכנות עומד לרשותך בכל עת לשאלות על הרכב, לאחריות ולטיפולים לאחר הרכישה.

בכבוד רב ובהערכה,
צוות {{ $brandName ?? showroom_name() }}

{{ showroom_contact('phone') }} | {{ showroom_contact('email') }}
{{ showroom_city_name('he') }}@if (trim(showroom_contact('address')) !== ''), {{ trim(showroom_contact('address')) }}@endif

הודעה זו נשלחה אוטומטית לאחר השלמת עסקת מכירה.
