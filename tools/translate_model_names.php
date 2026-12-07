<?php

/**
 * Build database/data/yad2/model_names_en.json from the cached Yad2 model titles.
 *
 * The Yad2 catalogue exposes model names in Hebrew only. This tool translates
 * them to English through the public Google Translate endpoint, retries failed
 * batches, and stores the result so the catalogue importer can run offline.
 *
 * Usage: php tools/translate_model_names.php
 */
$base = dirname(__DIR__).'/database/data/yad2';
$modelsDir = $base.'/models';
$output = $base.'/model_names_en.json';

$names = [];

foreach (glob($modelsDir.'/*.json') as $file) {
    $data = json_decode(file_get_contents($file), true);

    foreach ($data['data']['model'] ?? [] as $model) {
        $title = trim((string) ($model['title'] ?? ''));

        if ($title !== '') {
            $names[$title] = true;
        }
    }
}

$names = array_keys($names);
sort($names, SORT_NATURAL | SORT_FLAG_CASE);

$existing = is_file($output)
    ? json_decode(file_get_contents($output), true)
    : [];

if (! is_array($existing)) {
    $existing = [];
}

// Official English names for the models where a literal translation is wrong.
$overrides = [
    'סדרה 1' => '1 Series', 'סדרה 2' => '2 Series', 'סדרה 3' => '3 Series',
    'סדרה 4' => '4 Series', 'סדרה 5' => '5 Series', 'סדרה 6' => '6 Series',
    'סדרה 7' => '7 Series', 'סדרה 8' => '8 Series',
    'מודל 3' => 'Model 3', 'מודל S' => 'Model S', 'מודל X' => 'Model X',
    'מודל Y' => 'Model Y', 'סייברטראק' => 'Cybertruck',
    'ריינג\' רובר' => 'Range Rover',
    'ריינג\' רובר ספורט' => 'Range Rover Sport',
    'ריינג\' רובר איווק' => 'Range Rover Evoque',
    'ריינג\' רובר ולאר' => 'Range Rover Velar',
    'AMG GT 4 דל\' קופה' => 'AMG GT 4-Door Coupe',
    'GLC קופה' => 'GLC Coupe',
    'B4/לגאסי' => 'B4 / Legacy',
    'C אליזה' => 'C-Elysee',
    'C קרוסר' => 'C-Crosser',
    'C-זירו' => 'C-Zero',
    'C3 איירקרוס' => 'C3 Aircross',
    'C4 ספייסטורר' => 'C4 SpaceTourer',
    'C4 פיקאסו' => 'C4 Picasso',
    'C5 איירקרוס' => 'C5 Aircross',
    'EQ פורטו' => 'EQ Fortwo',
    'FJ קרוזר' => 'FJ Cruiser',
    'I20 קרוס' => 'i20 Cross',
    'PT קרוזר' => 'PT Cruiser',
    'S-מקס' => 'S-Max',
    'T-קרוס' => 'T-Cross',
    'T-רוק' => 'T-Roc',
];

$pending = array_values(array_filter($names, function (string $name) use ($existing, $overrides) {
    if (isset($overrides[$name])) {
        return false;
    }

    if (! preg_match('/[\x{0590}-\x{05FF}]/u', $name)) {
        return false;
    }

    return ! isset($existing[$name])
        || trim((string) $existing[$name]) === ''
        || preg_match('/[\x{0590}-\x{05FF}]/u', (string) $existing[$name]);
}));

function translate_batch(array $batch): array
{
    $query = implode("\n", $batch);
    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=iw&tl=en&dt=t&q='.rawurlencode($query);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false || $status !== 200) {
        throw new RuntimeException('HTTP '.$status.' '.$error);
    }

    $data = json_decode($body, true);

    if (! isset($data[0]) || ! is_array($data[0])) {
        throw new RuntimeException('Unexpected translation payload');
    }

    $joined = '';

    foreach ($data[0] as $chunk) {
        $joined .= $chunk[0] ?? '';
    }

    $lines = preg_split("/\r\n|\n|\r/", $joined);

    if (count($lines) !== count($batch)) {
        throw new RuntimeException('Line count mismatch: '.count($lines).' / '.count($batch));
    }

    $result = [];

    foreach ($batch as $index => $name) {
        $result[$name] = trim($lines[$index]);
    }

    return $result;
}

$translations = $existing;

foreach ($overrides as $he => $en) {
    $translations[$he] = $en;
}

// Names that are already Latin are kept verbatim and never sent to the translator.
foreach ($names as $name) {
    if (! preg_match('/[\x{0590}-\x{05FF}]/u', $name)) {
        $translations[$name] = $name;
    }
}

$total = count($pending);
$done = 0;

echo 'Unique model names: '.count($names).PHP_EOL;
echo 'Already translated: '.(count($names) - $total).PHP_EOL;
echo "To translate: {$total}".PHP_EOL;

$batchSize = 20;

for ($offset = 0; $offset < $total; $offset += $batchSize) {
    $batch = array_slice($pending, $offset, $batchSize);
    $result = null;

    for ($attempt = 1; $attempt <= 5 && $result === null; $attempt++) {
        try {
            $result = translate_batch($batch);
        } catch (Throwable $e) {
            fwrite(STDERR, "Retry {$attempt} at {$offset}: {$e->getMessage()}".PHP_EOL);
            sleep($attempt * 2);
        }
    }

    if ($result === null) {
        foreach ($batch as $name) {
            try {
                $single = translate_batch([$name]);
                $translations[$name] = $single[$name];
            } catch (Throwable $e) {
                fwrite(STDERR, "Failed: {$name} ({$e->getMessage()})".PHP_EOL);
                $translations[$name] = $name;
            }

            usleep(300000);
        }
    } else {
        $translations = array_merge($translations, $result);
    }

    $done += count($batch);

    file_put_contents(
        $output,
        json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    echo "Progress: {$done} / {$total}".PHP_EOL;
    usleep(250000);
}

ksort($translations, SORT_NATURAL | SORT_FLAG_CASE);

file_put_contents(
    $output,
    json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);

echo 'Saved '.count($translations)." translations to {$output}".PHP_EOL;
