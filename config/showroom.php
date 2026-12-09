<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Showroom cities
    |--------------------------------------------------------------------------
    |
    | The city is stored as a stable key in the settings table and rendered in
    | the active language. The street address is stored separately and the two
    | values are combined in the public footer, while the home page shows only
    | the city name.
    |
    */

    'default_city' => 'tel_aviv',

    // Send a thank-you email/SMS automatically after every completed sale.
    'sale_thank_you' => env('SALE_THANK_YOU_ENABLED', true),

    'cities' => [
        'tel_aviv' => ['ar' => 'تل أبيب', 'en' => 'Tel Aviv', 'he' => 'תל אביב'],
        'herzliya' => ['ar' => 'هرتسليا', 'en' => 'Herzliya', 'he' => 'הרצליה'],
        'ramat_gan' => ['ar' => 'رمات غان', 'en' => 'Ramat Gan', 'he' => 'רמת גן'],
        'ramat_hasharon' => ['ar' => 'رمات هشارون', 'en' => 'Ramat HaSharon', 'he' => 'רמת השרון'],
        'haifa' => ['ar' => 'حيفا', 'en' => 'Haifa', 'he' => 'חיפה'],
        'jerusalem' => ['ar' => 'القدس', 'en' => 'Jerusalem', 'he' => 'ירושלים'],
        'netanya' => ['ar' => 'نتانيا', 'en' => 'Netanya', 'he' => 'נתניה'],
        'raanana' => ['ar' => 'رعنانا', 'en' => "Ra'anana", 'he' => 'רעננה'],
        'kfar_saba' => ['ar' => 'كفار سابا', 'en' => 'Kfar Saba', 'he' => 'כפר סבא'],
        'petah_tikva' => ['ar' => 'بيتح تكفا', 'en' => 'Petah Tikva', 'he' => 'פתח תקווה'],
        'rishon_lezion' => ['ar' => 'ريشون لتسيون', 'en' => 'Rishon LeZion', 'he' => 'ראשון לציון'],
        'holon' => ['ar' => 'حولون', 'en' => 'Holon', 'he' => 'חולון'],
        'bat_yam' => ['ar' => 'بات يام', 'en' => 'Bat Yam', 'he' => 'בת ים'],
        'ashdod' => ['ar' => 'أشدود', 'en' => 'Ashdod', 'he' => 'אשדוד'],
        'beer_sheva' => ['ar' => 'بئر السبع', 'en' => 'Beer Sheva', 'he' => 'באר שבע'],
        'eilat' => ['ar' => 'إيلات', 'en' => 'Eilat', 'he' => 'אילת'],
        'modiin' => ['ar' => 'موديعين', 'en' => "Modi'in", 'he' => 'מודיעין'],
        'rehovot' => ['ar' => 'رحوفوت', 'en' => 'Rehovot', 'he' => 'רחובות'],
        'hadera' => ['ar' => 'الخضيرة', 'en' => 'Hadera', 'he' => 'חדרה'],
        'caesarea' => ['ar' => 'قيسارية', 'en' => 'Caesarea', 'he' => 'קיסריה'],
    ],
];
