<?php

namespace App\Http\Controllers;

use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class AdvisorController extends Controller
{
    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $message = trim($validated['message']);
        $locale = app()->getLocale();
        $reply = null;

        if (filled(config('services.advisor.api_key'))) {
            try {
                $reply = $this->askProvider($message, $locale);
            } catch (Throwable $e) {
                report($e);
            }
        }

        if (! is_string($reply) || trim($reply) === '') {
            $reply = $this->localReply($message, $locale);
        }

        return response()->json(['reply' => $reply]);
    }

    private function askProvider(string $message, string $locale): ?string
    {
        $cars = $this->availableCars();

        $inventory = $cars->map(function (Car $car) {
            return implode(' | ', [
                $car->title,
                'year: '.$car->year,
                'price: '.money($car->price),
                'mileage: '.number_format((int) $car->mileage).' km',
                'fuel: '.$car->fuel_type,
                'transmission: '.$car->transmission,
                'body: '.$car->body_type,
                'url: '.route('cars.show', $car),
            ]);
        })->implode("\n");

        $language = str_starts_with($locale, 'ar') ? 'Arabic' : 'Hebrew';

        $system = implode("\n", [
            'You are the virtual automotive advisor for '.showroom_name().', a luxury car showroom in '.showroom_city_name().'.',
            'Always answer in '.$language.', briefly and helpfully (max 120 words).',
            'Use only the showroom details and inventory below. Never invent cars, prices, or promises.',
            'If no suitable car exists, suggest contacting the showroom by phone or WhatsApp.',
            'Showroom phone: '.showroom_contact('phone').' | WhatsApp: '.whatsapp_url().' | Email: '.showroom_contact('email').'.',
            'Address: '.showroom_full_address().'.',
            'Finance calculator: '.route('finance').'.',
            'Available inventory:',
            $inventory !== '' ? $inventory : '(no cars currently available)',
        ]);

        $response = Http::withToken((string) config('services.advisor.api_key'))
            ->acceptJson()
            ->timeout(25)
            ->post(rtrim((string) config('services.advisor.base_url'), '/').'/chat/completions', [
                'model' => config('services.advisor.model'),
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $message],
                ],
                'temperature' => 0.4,
                'max_tokens' => 450,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        return is_string($content) ? trim($content) : null;
    }

    private function localReply(string $message, string $locale): string
    {
        $ar = str_starts_with($locale, 'ar');
        $lower = mb_strtolower($message);
        $cars = $this->availableCars();

        $greetingWords = $ar
            ? ['مرحبا', 'مرحباً', 'اهلا', 'أهلا', 'السلام', 'hello', 'hi']
            : ['שלום', 'היי', 'אהלן', 'hello', 'hi'];

        foreach ($greetingWords as $word) {
            if (str_contains($lower, $word)) {
                return $ar
                    ? 'مرحباً! أنا المستشار الذكي لـ '.showroom_name().'. كيف يمكنني مساعدتك؟ يمكنك سؤالي عن الميزانية، نوع السيارة، التمويل أو مواعيد العمل.'
                    : 'שלום! אני היועץ החכם של '.showroom_name().'. איך אפשר לעזור? אפשר לשאול על תקציב, סוג רכב, מימון או שעות פעילות.';
            }
        }

        if ($this->containsAny($lower, $ar
            ? ['تمويل', 'قسط', 'أقساط', 'فائدة', 'دفعة']
            : ['מימון', 'תשלום', 'תשלומים', 'החזר', 'ריבית', 'הלוואה'])) {
            return ($ar
                ? 'لدينا حاسبة تمويل تفاعلية تحسب القسط الشهري حسب سعر السيارة والدفعة الأولى ومدة التمويل: '
                : 'יש לנו מחשבון מימון אינטראקטיבי שמחשב החזר חודשי לפי מחיר הרכב, תשלום ראשון ותקופת המימון: ')
                .route('finance')
                .($ar ? "\nيمكنك أيضاً التواصل معنا هاتفياً: " : "\nאפשר גם לדבר איתנו בטלפון: ")
                .showroom_contact('phone');
        }

        if ($this->containsAny($lower, $ar
            ? ['ساعات', 'مواعيد', 'مفتوح', 'دوام']
            : ['שעות', 'פתוח', 'מתי', 'זמנים'])) {
            $lines = collect(working_schedule_lines())
                ->map(fn ($line) => $line['days'].': '.$line['hours'])
                ->implode("\n");

            return ($ar ? "ساعات العمل:\n" : "שעות הפעילות:\n").$lines;
        }

        if ($this->containsAny($lower, $ar
            ? ['عنوان', 'موقع', 'أين', 'مكان']
            : ['כתובת', 'איפה', 'מיקום', 'מגיעים'])) {
            return ($ar ? 'عنوان المعرض: ' : 'הכתובת שלנו: ')
                .showroom_full_address()
                ."\n".google_maps_url();
        }

        if ($this->containsAny($lower, $ar
            ? ['هاتف', 'اتصال', 'اتصل', 'واتساب', 'تواصل', 'ايميل', 'بريد']
            : ['טלפון', 'התקשר', 'התקשרו', 'וואטסאפ', 'ווטסאפ', 'צור קשר', 'מייל', 'אימייל'])) {
            return ($ar ? 'يمكنك التواصل معنا:' : 'אפשר ליצור איתנו קשר:')
                ."\n".($ar ? 'هاتف: ' : 'טלפון: ').showroom_contact('phone')
                ."\nWhatsApp: ".whatsapp_url()
                ."\nEmail: ".showroom_contact('email');
        }

        if ($this->containsAny($lower, $ar
            ? ['تبديل', 'استبدال', 'سعر سيارتي']
            : ['טרייד', 'טרייד אין', 'החלפה', 'מחירון'])) {
            return ($ar
                ? 'يمكن استبدال سيارتك الحالية كجزء من الصفقة. أرسل لنا تفاصيل السيارة عبر واتساب أو اتصل بنا: '
                : 'אפשר לשקול טרייד-אין על הרכב הנוכחי כחלק מהעסקה. שלחו לנו פרטים בוואטסאפ או התקשרו: ')
                .showroom_contact('phone')
                ."\n".whatsapp_url();
        }

        $filtered = $cars;

        foreach ($cars->pluck('brand.name')->filter()->unique() as $brandName) {
            if (str_contains($lower, mb_strtolower($brandName))) {
                $filtered = $filtered->filter(fn (Car $car) => $car->brand && $car->brand->name === $brandName);
                break;
            }
        }

        $bodyKeywords = [
            'suv' => ['suv', 'ג׳יפ', 'גיפ', 'جيب', 'دفع رباعي'],
            'sedan' => ['sedan', 'סדאן', 'משפחתי', 'سيدان', 'عائلية'],
            'coupe' => ['coupe', 'קופה', 'كوبيه'],
            'convertible' => ['convertible', 'קבריולה', 'كابريوليه', 'مكشوفة'],
            'hatchback' => ['hatchback', 'הצ׳בק', 'هاتشباك'],
            'pickup' => ['pickup', 'טנדר', 'بيكاب'],
        ];

        foreach ($bodyKeywords as $body => $words) {
            if ($this->containsAny($lower, $words)) {
                $filtered = $filtered->where('body_type', $body);
                break;
            }
        }

        $fuelKeywords = [
            'electric' => ['electric', 'חשמלי', 'חשמלית', 'كهرباء', 'كهربائية'],
            'hybrid' => ['hybrid', 'היברידי', 'היברידית', 'هايبرد', 'هجينة'],
            'diesel' => ['diesel', 'דיזל', 'ديزل'],
            'petrol' => ['petrol', 'בנזין', 'בנזיני', 'بنزين'],
        ];

        foreach ($fuelKeywords as $fuel => $words) {
            if ($this->containsAny($lower, $words)) {
                $filtered = $filtered->where('fuel_type', $fuel);
                break;
            }
        }

        if (preg_match('/\b(20[0-2]\d)\b/', $message, $yearMatch)) {
            $minYear = (int) $yearMatch[1];
            $filtered = $filtered->filter(fn (Car $car) => (int) $car->year >= $minYear);
        }

        $budget = $this->extractBudget($message, $lower);

        if ($budget !== null) {
            $filtered = $filtered->filter(fn (Car $car) => (float) $car->price <= $budget);
        }

        $filterApplied = $filtered->count() !== $cars->count() || $budget !== null;

        if ($filtered->isNotEmpty()) {
            $list = $filtered->take(5)->map(function (Car $car) {
                return '• '.$car->title.' ('.$car->year.') — '.money($car->price)
                    .' — '.number_format((int) $car->mileage).' '.__('ui.common.km')
                    ."\n  ".route('cars.show', $car);
            })->implode("\n");

            $intro = $ar
                ? ($filterApplied ? 'هذه السيارات المتوفرة التي تناسب طلبك:' : 'السيارات المتوفرة حالياً في المعرض:')
                : ($filterApplied ? 'אלה הרכבים הזמינים שמתאימים לבקשה שלך:' : 'אלה הרכבים הזמינים כרגע באולם:');

            return $intro."\n".$list
                ."\n".($ar
                    ? 'لمزيد من التفاصيل أو تحديد موعد: '.showroom_contact('phone')
                    : 'לפרטים נוספים או לקביעת ביקור: '.showroom_contact('phone'));
        }

        if ($filterApplied) {
            return ($ar
                ? 'لم أجد حالياً سيارة مطابقة تماماً لطلبك. يمكنك الاطلاع على كل المعروضات: '
                : 'לא מצאתי כרגע רכב שמתאים בדיוק לבקשה. אפשר לעיין בכל המלאי: ')
                .route('home').'#cars'
                ."\n".($ar ? 'أو تواصل معنا: ' : 'או ליצור קשר: ').showroom_contact('phone');
        }

        return ($ar
            ? 'يمكنني مساعدتك في إيجاد سيارة حسب الميزانية أو نوع الهيكل أو الوقود أو السنة. حالياً لدينا '.$cars->count().' سيارة متوفرة. أخبرني ما هي ميزانيتك أو ما نوع السيارة التي تهمك.'
            : 'אשמח לעזור למצוא רכב לפי תקציב, סוג מרכב, סוג דלק או שנה. כרגע יש '.$cars->count().' רכבים זמינים באולם. ספרו לי מה התקציב או איזה רכב מעניין אתכם.')
            ."\n".($ar ? 'לצפייה בכל המלאי: ' : 'לצפייה במלאי המלא: ').route('home').'#cars';
    }

    /**
     * @return Collection<int, Car>
     */
    private function availableCars(): Collection
    {
        return Car::with(['brand', 'carModel'])
            ->where('status', 'available')
            ->orderByDesc('is_featured')
            ->latest('id')
            ->take(40)
            ->get();
    }

    /**
     * @param  array<int, string>  $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, mb_strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    private function extractBudget(string $message, string $lower): ?float
    {
        if (! preg_match_all('/\d[\d,\.]*/', $message, $matches)) {
            return null;
        }

        $hasThousands = $this->containsAny($lower, ['אלף', 'אלפים', 'ألف', 'آلاف', 'الف']);

        foreach ($matches[0] as $rawNumber) {
            $value = (int) round((float) str_replace(',', '', $rawNumber));

            if ($value >= 1990 && $value <= 2035) {
                continue;
            }

            if ($value >= 10000) {
                return (float) $value;
            }

            if ($hasThousands && $value >= 50) {
                return (float) ($value * 1000);
            }
        }

        return null;
    }
}
