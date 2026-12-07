<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\CarModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Yad2CatalogImporter
{
    /**
     * Import the Yad2 Israel brand and model catalogue snapshot.
     *
     * The raw snapshot lives in database/data/yad2 and was captured from
     * Yad2's public vehicles catalogue. Brand names are published in English
     * and Hebrew, model names in English (translated once, stored in the
     * snapshot) and Hebrew (the original Yad2 title).
     *
     * Existing cars and their brand/model links are never modified.
     *
     * @return array{brands: int, models: int}
     */
    public function import(?string $basePath = null): array
    {
        $basePath ??= database_path('data/yad2');
        $manufacturersPath = $basePath.'/manufacturers.json';

        if (! is_file($manufacturersPath)) {
            throw new \RuntimeException('Yad2 catalogue snapshot not found at '.$manufacturersPath);
        }

        $manufacturers = json_decode(file_get_contents($manufacturersPath), true, 512, JSON_THROW_ON_ERROR);
        $translations = $this->translations($basePath);
        $countries = $this->countries();
        $overrides = $this->modelOverrides();

        $brandCount = 0;
        $modelCount = 0;

        DB::transaction(function () use ($basePath, $manufacturers, $translations, $countries, $overrides, &$brandCount, &$modelCount) {
            foreach ($manufacturers['data']['manufacturer'] as $manufacturer) {
                $name = $this->clean((string) ($manufacturer['engTitle'] ?? ''));
                $nameHe = $this->clean((string) ($manufacturer['title'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $brand = Brand::query()->where('name', $name)->first()
                    ?? Brand::query()->where('name_he', $nameHe)->first();

                if (! $brand) {
                    $brand = new Brand([
                        'name' => $name,
                        'slug' => $this->uniqueSlug($name),
                        'country' => $countries[$name] ?? null,
                    ]);
                }

                if ($nameHe !== '') {
                    $brand->name_he = $nameHe;
                }

                if (blank($brand->country)) {
                    $brand->country = $countries[$name] ?? $brand->country;
                }

                $brand->save();
                $brandCount++;

                $modelsPath = $basePath.'/models/'.(int) $manufacturer['id'].'.json';

                if (! is_file($modelsPath)) {
                    continue;
                }

                $models = json_decode(file_get_contents($modelsPath), true, 512, JSON_THROW_ON_ERROR);

                foreach ($models['data']['model'] ?? [] as $model) {
                    $modelHe = $this->clean((string) ($model['title'] ?? ''));

                    if ($modelHe === '') {
                        continue;
                    }

                    $modelEn = $overrides[$modelHe]
                        ?? $translations[$modelHe]
                        ?? $modelHe;

                    // Numeric and Latin model names must never be translated.
                    if (! preg_match('/[\x{0590}-\x{05FF}]/u', $modelHe)) {
                        $modelEn = $modelHe;
                    }

                    $modelEn = $this->stripBrandPrefix($this->clean($modelEn), $name);

                    if ($modelEn === '') {
                        $modelEn = $modelHe;
                    }

                    $modelEn = mb_substr($modelEn, 0, 100);
                    $modelHe = mb_substr($modelHe, 0, 100);

                    $record = CarModel::query()
                        ->where('brand_id', $brand->id)
                        ->where('name_he', $modelHe)
                        ->first();

                    if (! $record) {
                        $record = CarModel::query()
                            ->where('brand_id', $brand->id)
                            ->where('name', $modelEn)
                            ->first();
                    }

                    if (! $record) {
                        $record = new CarModel([
                            'brand_id' => $brand->id,
                            'name' => $modelEn,
                        ]);
                    } else {
                        $conflict = CarModel::query()
                            ->where('brand_id', $brand->id)
                            ->where('name', $modelEn)
                            ->where('id', '!=', $record->id)
                            ->exists();

                        if (! $conflict) {
                            $record->name = $modelEn;
                        }
                    }

                    $record->name_he = $modelHe;
                    $record->save();
                    $modelCount++;
                }
            }
        });

        return ['brands' => $brandCount, 'models' => $modelCount];
    }

    /**
     * @return array<string, string>
     */
    private function translations(string $basePath): array
    {
        $path = $basePath.'/model_names_en.json';

        if (! is_file($path)) {
            return [];
        }

        $data = json_decode(file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    /**
     * Some translators prepend the manufacturer to the model name.
     */
    private function stripBrandPrefix(string $model, string $brand): string
    {
        $brand = trim($brand);

        if ($brand === '') {
            return $model;
        }

        $lowerModel = mb_strtolower($model);
        $lowerBrand = mb_strtolower($brand);

        if (str_starts_with($lowerModel, $lowerBrand.' ')) {
            $model = trim(mb_substr($model, mb_strlen($brand)));
        }

        return $model;
    }

    private function clean(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value, " \t\n\r\0\x0B-");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $suffix = 2;

        while (Brand::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Country of origin for the brands present in the Yad2 catalogue.
     * Yad2 does not expose this field, so brands without a known origin stay null.
     */
    private function countries(): array
    {
        return [
            'Abarth' => 'Italy', 'Acura' => 'Japan', 'Aion' => 'China',
            'Aiways' => 'China', 'Alfa Romeo' => 'Italy', 'Alpine' => 'France',
            'Arcfox' => 'China', 'Aston Martin' => 'United Kingdom', 'Audi' => 'Germany',
            'Autobianchi' => 'Italy', 'Avatr' => 'China', 'BAIC Motor' => 'China',
            'BAW' => 'China', 'Bentley' => 'United Kingdom', 'BMW' => 'Germany',
            'Bugatti' => 'France', 'Buick' => 'United States', 'BYD' => 'China',
            'Cadillac' => 'United States', 'Cenntro' => 'United States', 'Chery' => 'China',
            'Chevrolet' => 'United States', 'Chrysler' => 'United States', 'Citroen' => 'France',
            'Cupra' => 'Spain', 'Dacia' => 'Romania', 'Daewoo' => 'South Korea',
            'Daihatsu' => 'Japan', 'Dayun' => 'China', 'Deepal' => 'China',
            'Dodge' => 'United States', 'DongFeng' => 'China', 'DS' => 'France',
            'EVeasy' => 'China', 'Exeed' => 'China', 'Farizon' => 'China',
            'Ferrari' => 'Italy', 'Fiat' => 'Italy', 'Ford' => 'United States',
            'Forthing' => 'China', 'Foton' => 'China', 'GAC' => 'China',
            'Geely' => 'China', 'Genesis' => 'South Korea', 'GMC' => 'United States',
            'Goupil' => 'France', 'Great Wall' => 'China', 'Honda' => 'Japan',
            'HONGQI' => 'China', 'Hummer' => 'United States', 'Hyundai' => 'South Korea',
            'IM' => 'China', 'INEOS' => 'United Kingdom', 'Infiniti' => 'Japan',
            'Isuzu' => 'Japan', 'Iveco' => 'Italy', 'JAC' => 'China',
            'Jaecoo' => 'China', 'Jaguar' => 'United Kingdom', 'Jeep' => 'United States',
            'Jiayuan' => 'China', 'Karma' => 'United States', 'KGM' => 'South Korea',
            'Kia' => 'South Korea', 'Lada' => 'Russia', 'Lamborghini' => 'Italy',
            'Lancia' => 'Italy', 'Land Rover' => 'United Kingdom', 'Leapmotor' => 'China',
            'LEVC' => 'United Kingdom', 'Lexus' => 'Japan', 'Lincoln' => 'United States',
            'Linxys' => 'China', 'Lotus' => 'United Kingdom', 'LTI' => 'United Kingdom',
            'Lynk & Co' => 'China', 'MAN' => 'Germany', 'Maserati' => 'Italy',
            'Maxus' => 'China', 'Mazda' => 'Japan', 'McLaren' => 'United Kingdom',
            'Mercedes-Benz' => 'Germany', 'MG' => 'United Kingdom', 'Mini' => 'United Kingdom',
            'Mitsubishi' => 'Japan', 'Morgan' => 'United Kingdom', 'Nanjing' => 'China',
            'Neta' => 'China', 'NIO' => 'China', 'Nissan' => 'Japan',
            'Omoda' => 'China', 'Opel' => 'Germany', 'ORA' => 'China',
            'Peugeot' => 'France', 'Piaggio' => 'Italy', 'Polestar' => 'Sweden',
            'Pontiac' => 'United States', 'Porsche' => 'Germany', 'RAM' => 'United States',
            'ReHigh' => 'China', 'Renault' => 'France', 'Rolls-Royce' => 'United Kingdom',
            'Rover' => 'United Kingdom', 'Rox' => 'China', 'Saab' => 'Sweden',
            'Seat' => 'Spain', 'Seres' => 'China', 'Skoda' => 'Czech Republic',
            'Skywell' => 'China', 'Smart' => 'Germany', 'SsangYong' => 'South Korea',
            'Subaru' => 'Japan', 'Suzuki' => 'Japan', 'SWM' => 'China',
            'Tata' => 'India', 'Tesla' => 'United States', 'Today Sunshine' => 'China',
            'Toyota' => 'Japan', 'Volkswagen' => 'Germany', 'Volvo' => 'Sweden',
            'Voyah' => 'China', 'WEY' => 'China', 'WM Motors' => 'China',
            'XEV' => 'China', 'XPENG' => 'China', 'Yudo' => 'China',
            'Zeekr' => 'China',
        ];
    }

    /**
     * Official English names for the models where a literal translation is
     * misleading. Everything else comes from model_names_en.json.
     */
    private function modelOverrides(): array
    {
        return [
            // BMW / Tesla
            'סדרה 1' => '1 Series', 'סדרה 2' => '2 Series', 'סדרה 3' => '3 Series',
            'סדרה 4' => '4 Series', 'סדרה 5' => '5 Series', 'סדרה 6' => '6 Series',
            'סדרה 7' => '7 Series', 'סדרה 8' => '8 Series',
            'מודל 3' => 'Model 3', 'מודל S' => 'Model S', 'מודל X' => 'Model X',
            'מודל Y' => 'Model Y', 'סייברטראק' => 'Cybertruck',

            // Land Rover
            'ריינג\' רובר' => 'Range Rover',
            'ריינג\' רובר ספורט' => 'Range Rover Sport',
            'ריינג\' רובר איווק' => 'Range Rover Evoque',
            'ריינג\' רובר ולאר' => 'Range Rover Velar',
            'דיסקברי' => 'Discovery', 'דיסקברי ספורט' => 'Discovery Sport',
            'דיפנדר' => 'Defender', 'פרילנדר' => 'Freelander',

            // Mercedes-Benz
            'AMG GT 4 דל\' קופה' => 'AMG GT 4-Door Coupe', 'GLC קופה' => 'GLC Coupe',

            // Ferrari / Lamborghini / Rolls-Royce / Bentley
            'רומא' => 'Roma', 'פורטופינו' => 'Portofino', 'קליפורניה' => 'California',
            'פורוסאנגווה' => 'Purosangue', '575M מרנלו' => '575M Maranello',
            '812 סופרפאסט' => '812 Superfast', 'F8 טריבוטו' => 'F8 Tributo',
            'F8 ספיידר' => 'F8 Spider', 'GTS 296' => '296 GTS',
            'אורוס' => 'Urus', 'הורקאן' => 'Huracan', 'רוולטו' => 'Revuelto',
            'גאיארדו' => 'Gallardo', 'אוונטאדור' => 'Aventador',
            'קאלינן' => 'Cullinan', 'פנטום' => 'Phantom', 'ריית\'' => 'Wraith',
            'דון' => 'Dawn', 'גוסט' => 'Ghost', 'ספקטר' => 'Spectre',
            'בנטאיגה' => 'Bentayga', 'מולסאן' => 'Mulsanne',
            'פליינג ספור' => 'Flying Spur',
            'קונטיננטל' => 'Continental', 'קונטיננטל GT' => 'Continental GT',

            // Toyota
            'קורולה' => 'Corolla', 'קורולה קרוס' => 'Corolla Cross',
            'קורולה ורסו' => 'Corolla Verso', 'קאמרי' => 'Camry',
            'יאריס' => 'Yaris', 'יאריס קרוס' => 'Yaris Cross',
            'פריוס' => 'Prius', 'פריוס פלוס' => 'Prius Plus',
            'היילנדר' => 'Highlander', 'גראנד היילנדר' => 'Grand Highlander',
            'לנד קרוזר' => 'Land Cruiser', 'היילקס' => 'Hilux',
            'היילקס ויגו' => 'Hilux Vigo', 'פור-ראנר' => '4Runner',
            'סופרה' => 'Supra', 'סליקה' => 'Celica', 'סקויה' => 'Sequoia',
            'אוולון' => 'Avalon', 'אוונסיס' => 'Avensis', 'אוריס' => 'Auris',
            'אייגו' => 'Aygo', 'אייגו X' => 'Aygo X', 'ונזה' => 'Venza',
            'ורסו' => 'Verso', 'ורסו-S' => 'Verso-S', 'פריוויה' => 'Previa',
            'קראון' => 'Crown', 'קראון סיגנה' => 'Crown Signia',
            'טונדרה' => 'Tundra', 'טאקומה' => 'Tacoma', 'סיינה' => 'Sienna',
            'פרואייס' => 'Proace', 'פרואייס סיטי' => 'Proace City',
            'פרואייס מקס' => 'Proace Max', 'הייאס' => 'HiAce',
            'FJ קרוזר' => 'FJ Cruiser',

            // Hyundai
            'טוסון' => 'Tucson', 'סנטה פה' => 'Santa Fe', 'אלנטרה' => 'Elantra',
            'אלנטרה N' => 'Elantra N', 'סונטה' => 'Sonata', 'קונה' => 'Kona',
            'איוניק' => 'Ioniq', 'איוניק 5' => 'Ioniq 5', 'איוניק 5 N' => 'Ioniq 5 N',
            'איוניק 6' => 'Ioniq 6', 'איוניק 9' => 'Ioniq 9',
            'פליסייד' => 'Palisade', 'גרנדיור' => 'Grandeur', 'ולוסטר' => 'Veloster',
            'אקסנט' => 'Accent', 'אקסנט i25' => 'Accent i25', 'באיון' => 'Bayon',
            'סטאריה' => 'Staria', 'גאלופר' => 'Galloper', 'גטס' => 'Getz',
            'מטריקס' => 'Matrix', 'קופה' => 'Coupe', 'אטוס' => 'Atos',
            'וניו' => 'Venue', 'לנטרה' => 'Lantra', 'טרג\'ט' => 'Trajet',
            'טאראקן' => 'Trajet', 'ג\'נסיס' => 'Genesis',

            // Kia
            'ספורטז\'' => 'Sportage', 'סורנטו' => 'Sorento', 'סלטוס' => 'Seltos',
            'סיד' => 'Ceed', 'פיקנטו' => 'Picanto', 'ריו' => 'Rio',
            'קרניבל' => 'Carnival', 'סטינגר' => 'Stinger', 'נירו' => 'Niro',
            'נירו פלוס' => 'Niro Plus', 'סול' => 'Soul', 'טלורייד' => 'Telluride',
            'קדנזה' => 'Cadenza', 'אופטימה' => 'Optima', 'סראטו' => 'Cerato',
            'פורטה' => 'Forte', 'קיוב' => 'Koup',

            // Volkswagen / Skoda / Porsche
            'גולף' => 'Golf', 'פולו' => 'Polo', 'פאסאט' => 'Passat',
            'טיגואן' => 'Tiguan', 'טיגואן אולספייס' => 'Tiguan Allspace',
            'טוארג' => 'Touareg', 'ארטאן' => 'Arteon', 'אטלס' => 'Atlas',
            'אמארוק' => 'Amarok', 'שירוקו' => 'Scirocco', 'חיפושית' => 'Beetle',
            'קאדי' => 'Caddy', 'קראוול' => 'Caravelle',
            'אוקטביה' => 'Octavia', 'סופרב' => 'Superb', 'קודיאק' => 'Kodiaq',
            'קארוק' => 'Karoq', 'קמיק' => 'Kamiq', 'סקאלה' => 'Scala',
            'פאביה' => 'Fabia', 'סיטיגו' => 'Citigo', 'ראפיד' => 'Rapid',
            'יטי' => 'Yeti', 'אניאק iV' => 'Enyaq iV', 'פלישיה' => 'Felicia',
            'בוקסטר' => 'Boxster', 'קאיימן' => 'Cayman', 'קאיין' => 'Cayenne',
            'מאקאן' => 'Macan', 'פנאמרה' => 'Panamera', 'טייקאן' => 'Taycan',
            '911 קאררה' => '911 Carrera',

            // Honda
            'אקורד' => 'Accord', 'ג\'אז' => 'Jazz', 'פיילוט' => 'Pilot',
            'סטרים' => 'Stream',

            // Opel
            'ויוארו' => 'Vivaro', 'וקטרה' => 'Vectra', 'מובאנו' => 'Movano',
            'מוקה' => 'Mokka', 'מריבה' => 'Meriva', 'קורסה' => 'Corsa',
            'אדם' => 'Adam', 'אינסיגניה' => 'Insignia', 'אסטרה' => 'Astra',
            'קורסה OPC' => 'Corsa OPC',

            // Isuzu / Iveco / Alfa Romeo
            'איפון' => 'Ippon', 'מאסיף' => 'Massif',
            'מיטו' => 'MiTo', 'ג\'ולייטה' => 'Giulietta', 'ג\'וליה' => 'Giulia',
            'סטלביו' => 'Stelvio',

            // Aston Martin / Bentley / Jaguar
            'ואנטאג\'' => 'Vantage', 'ואנטאג' => 'Vantage',

            // Buick
            'רנדוו' => 'Rendezvous', 'אניקור' => 'Encore', 'אנוויז\'ן' => 'Envision',

            // Jeep
            'וגוניר' => 'Wagoneer', 'גרנד צ\'ירוקי' => 'Grand Cherokee',
            'צ\'ירוקי' => 'Cherokee', 'רנגלר' => 'Wrangler', 'קומפאס' => 'Compass',
            'קומנדר' => 'Commander', 'רנגייד' => 'Renegade', 'גלדיאטור' => 'Gladiator',
            'פטריוט' => 'Patriot',

            // Chinese brands
            'קומי' => 'Komi', 'פרי' => 'Free', 'דריםר' => 'Dreamer',
            'אטו 2' => 'Atto 2', 'אטו 3' => 'Atto 3', 'בוקס' => 'Box',
            'הוסדו' => 'H5', 'קאמיק' => 'Kamiq',

            // Dacia / Renault
            'דוקר' => 'Dokker', 'סנדרו' => 'Sandero', 'דאסטר' => 'Duster',
            'לודג\'י' => 'Lodgy', 'לוגאן' => 'Logan', 'ספרינג' => 'Spring',
            'ג\'וגר' => 'Jogger', 'ארקנה' => 'Arkana', 'לגונה' => 'Laguna',
            'לטיטוד' => 'Latitude', 'פלואנס' => 'Fluence', 'קליאו' => 'Clio',
            'מגאן' => 'Megane', 'קפטור' => 'Captur', 'קדג\'אר' => 'Kadjar',
            'קוליאוס' => 'Koleos', 'טווינגו' => 'Twingo', 'זואי' => 'Zoe',
            'אספאס' => 'Espace', 'סיניק' => 'Scenic', 'קנגו' => 'Kangoo',
            'טראפיק' => 'Trafic', 'מאסטר' => 'Master',

            // Dodge / Chrysler
            'צ\'ארג\'ר' => 'Charger', 'צ\'לנג\'ר' => 'Challenger',
            'דוראנגו' => 'Durango', 'ניטרו' => 'Nitro', 'קליבר' => 'Caliber',
            'אוונג\'ר' => 'Avenger', 'ג\'ורני' => 'Journey', 'נאון' => 'Neon',
            'וויאג\'ר' => 'Voyager', 'קרוספייר' => 'Crossfire',

            // Daewoo
            'אספרו' => 'Espero', 'לאנוס' => 'Lanos', 'לגנזה' => 'Leganza',
            'מאטיז' => 'Matiz', 'נובירה' => 'Nubira', 'לאסטי' => 'Lacetti',
            'אוואו' => 'Aveo',

            // Daihatsu
            'פרוזה' => 'Feroza', 'קורה' => 'Cuore', 'סיריון' => 'Sirion',
            'טריוס' => 'Terios', 'מטרי' => 'Materia', 'שריד' => 'Charade',
            'גראנד מוב' => 'Gran Move',

            // Lotus / Lincoln
            'אמירה' => 'Emira', 'אבורה' => 'Evora', 'אליז' => 'Elise',
            'אקסיג\'ה' => 'Exige', 'אלטרה' => 'Eletre',
            'אביאטור' => 'Aviator', 'נאוטילוס' => 'Nautilus',
            'קורסייר' => 'Corsair', 'נאביגטור' => 'Navigator',

            // Mazda / Mitsubishi / Subaru / Suzuki
            'דמיו' => 'Demio', 'לנסר' => 'Lancer', 'קולט' => 'Colt',
            'אקליפס' => 'Eclipse', 'פאג\'רו' => 'Pajero', 'אאוטלנדר' => 'Outlander',
            'אימפרזה' => 'Impreza', 'לבורג' => 'Levorg', 'אאוטבק' => 'Outback',
            'פורסטר' => 'Forester', 'בלנו' => 'Baleno', 'סוויפט' => 'Swift',
            'ויטרה' => 'Vitara', 'ג\'ימני' => 'Jimny', 'ספלאש' => 'Splash',
            'אלטו' => 'Alto', 'איגניס' => 'Ignis', 'אטראז\'' => 'Attrage',

            // Mercedes-Benz commercial
            'ואריו' => 'Vario', 'מטריס' => 'Metris', 'ספרינטר' => 'Sprinter',
            'ויטו' => 'Vito', 'אקטרוס' => 'Actros', 'אטגו' => 'Atego',
            'ארקוס' => 'Arocs',

            // Nissan
            'אריה' => 'Ariya', 'ג\'וק' => 'Juke', 'מיקרה' => 'Micra',
            'מקסימה' => 'Maxima', 'פולסר' => 'Pulsar', 'אלטימה' => 'Altima',
            'קשקאי' => 'Qashqai', 'נבארה' => 'Navara', 'טראנו' => 'Terrano',
            'פאתפיינדר' => 'Pathfinder', 'סילביה' => 'Silvia', 'סקייליין' => 'Skyline',

            // Smart / Seat
            'פורטו' => 'Fortwo', 'פורפור' => 'Forfour', 'רודסטר' => 'Roadster',
            'איביזה' => 'Ibiza', 'אלהמברה' => 'Alhambra', 'אטקה' => 'Ateca',
            'אינקה' => 'Inca', 'אלטאה' => 'Altea', 'לאון' => 'Leon',

            // Volkswagen
            'ונטו' => 'Vento', 'טרנספורטר' => 'Transporter', 'ג\'טה' => 'Jetta',

            // Ford
            'אדג\'' => 'Edge', 'מאבריק' => 'Maverick', 'פומה' => 'Puma',
            'פוקוס' => 'Focus', 'פיאסטה' => 'Fiesta', 'מונדאו' => 'Mondeo',
            'קוגה' => 'Kuga', 'אקספלורר' => 'Explorer', 'אסקורט' => 'Escort',
            'טרנזיט' => 'Transit', 'ריינג\'ר' => 'Ranger', 'גלקסי' => 'Galaxy',
            'קונקט' => 'Connect', 'קורטינה' => 'Cortina', 'סיירה' => 'Sierra',

            // Porsche / Fiat / Peugeot / Chevrolet
            'טייקן' => 'Taycan', 'קאררה' => 'Carrera',
            'אונו' => 'Uno', 'בראבו' => 'Bravo', 'טיפו' => 'Tipo',
            'כרומה' => 'Croma', 'לידו' => 'Lido', 'מולטיפלה' => 'Multipla',
            'מריאה' => 'Marea', 'פליו' => 'Palio', 'פנדה' => 'Panda',
            'פונטו' => 'Punto', 'אלבאה' => 'Albea',
            'ריפטר' => 'Rifter', 'פרטנר' => 'Partner', 'ביופר' => 'Bipper',
            'בוקסר' => 'Boxer', 'אקספרט' => 'Expert', 'טרבלר' => 'Traveller',
            'לנדטרק' => 'Landtrek',
            'טאהו' => 'Tahoe', 'סוברבן' => 'Suburban', 'מאליבו' => 'Malibu',
            'קרוז' => 'Cruze', 'ספארק' => 'Spark', 'סוניק' => 'Sonic',
            'קאמרו' => 'Camaro', 'קורבט' => 'Corvette', 'אימפלה' => 'Impala',
            'טרקס' => 'Trax', 'טרייברס' => 'Traverse', 'אקווינוקס' => 'Equinox',
            'סילבראדו' => 'Silverado', 'בלייזר' => 'Blazer', 'קפטיבה' => 'Captiva',
            'אורלנדו' => 'Orlando', 'אבאו' => 'Aveo', 'אופטרה' => 'Optra',
            'אפיקה' => 'Epica', 'אכאדיה' => 'Acadia',

            // Kia extras
            'פרייד' => 'Pride', 'שומה' => 'Shuma', 'קלארוס' => 'Clarus',
            'פרג\'יו' => 'Fregio',

            // Israeli Automotive Industries
            'סופה' => 'Sufa',

            // Tesla spelling used by the catalogue
            'סייבטראק' => 'Cybertruck',
        ];
    }
}
