<?php

namespace App\Services;

use App\Exceptions\VehicleLookupException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class VehicleLookupService
{
    /**
     * Look up and normalize an Israeli vehicle by license plate.
     *
     * @return array<string, mixed>|null
     */
    public function lookup(string $plate): ?array
    {
        $plate = normalize_license_plate($plate);

        if ($plate === null) {
            return null;
        }

        $cacheKey = 'vehicle_lookup:v2:'.$plate;

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) && ($cached['found'] ?? false)
                ? ($cached['data'] ?? null)
                : null;
        }

        $data = $this->fetch($plate);

        if ($data === null) {
            Cache::put($cacheKey, ['found' => false], min(300, $this->cacheTtl()));

            return null;
        }

        Cache::put($cacheKey, ['found' => true, 'data' => $data], $this->cacheTtl());

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetch(string $plate): ?array
    {
        $record = $this->search($this->resource('vehicles'), $plate, 1)[0] ?? null;

        if ($record === null) {
            return null;
        }

        $history = $this->searchQuietly($this->resource('history'), $plate, 1)[0] ?? null;
        $ownership = $this->searchQuietly($this->resource('ownership'), $plate, 100);
        $specs = $this->findSpecsQuietly($record);

        return $this->normalizeRecord($plate, $record, $history, $ownership, $specs);
    }

    /**
     * Fetch the technical specification sheet (engine size, horsepower, etc.)
     * for the exact model code and production year of the vehicle.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>|null
     */
    private function findSpecsQuietly(array $record): ?array
    {
        $resourceId = $this->resource('specs');

        if ($resourceId === null) {
            return null;
        }

        $filters = [];

        foreach (['tozeret_cd', 'degem_cd', 'shnat_yitzur'] as $field) {
            $value = $record[$field] ?? null;

            if ($value === null || $value === '') {
                return null;
            }

            $filters[$field] = is_numeric($value) ? (int) $value : $value;
        }

        try {
            $rows = $this->searchByFilters($resourceId, $filters, 50);
        } catch (Throwable) {
            return null;
        }

        if ($rows === []) {
            return null;
        }

        return $this->pickSpecs($rows, $record);
    }

    /**
     * Choose the specification row that best matches the licensed trim.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function pickSpecs(array $rows, array $record): array
    {
        $targetName = $this->normalizeSpecText($record['kinuy_mishari'] ?? '');
        $targetTrim = $this->normalizeSpecText($record['ramat_gimur'] ?? '');
        $targetFuel = $this->normalizeSpecText($record['sug_delek_nm'] ?? '');

        $best = $rows[0];
        $bestScore = -1;
        $bestHasData = false;

        foreach ($rows as $row) {
            $score = 0;

            $name = $this->normalizeSpecText($row['kinuy_mishari'] ?? '');

            if ($targetName !== '' && $name !== '') {
                if ($name === $targetName) {
                    $score += 6;
                } elseif (str_contains($name, $targetName) || str_contains($targetName, $name)) {
                    $score += 3;
                }
            }

            $trim = $this->normalizeSpecText($row['ramat_gimur'] ?? '');

            if ($targetTrim !== '' && $trim !== '') {
                if ($trim === $targetTrim) {
                    $score += 4;
                } elseif (str_contains($trim, $targetTrim) || str_contains($targetTrim, $trim)) {
                    $score += 2;
                }
            }

            $fuel = $this->normalizeSpecText($row['delek_nm'] ?? '');

            if ($targetFuel !== '' && $fuel !== '' && $fuel === $targetFuel) {
                $score += 1;
            }

            $hasDisplacement = is_numeric($row['nefah_manoa'] ?? null) && (int) $row['nefah_manoa'] > 0;
            $hasPower = is_numeric($row['koah_sus'] ?? null) && (int) $row['koah_sus'] > 0;

            if ($hasDisplacement) {
                $score += 1;
            }

            if ($hasPower) {
                $score += 1;
            }

            $hasData = $hasDisplacement || $hasPower;

            if ($score > $bestScore || ($score === $bestScore && $hasData && ! $bestHasData)) {
                $best = $row;
                $bestScore = $score;
                $bestHasData = $hasData;
            }
        }

        return $best;
    }

    private function normalizeSpecText(mixed $value): string
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');

        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', $value);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchQuietly(?string $resourceId, string $plate, int $limit): array
    {
        if ($resourceId === null || $resourceId === '') {
            return [];
        }

        try {
            return $this->search($resourceId, $plate, $limit);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function search(string $resourceId, string $plate, int $limit): array
    {
        return $this->searchByFilters($resourceId, ['mispar_rechev' => $plate], $limit);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function searchByFilters(string $resourceId, array $filters, int $limit): array
    {
        $url = rtrim((string) config('services.vehicle_lookup.base_url'), '/').'/datastore_search';

        try {
            $response = Http::acceptJson()
                ->timeout(max(1, (int) config('services.vehicle_lookup.timeout', 15)))
                ->get($url, [
                    'resource_id' => $resourceId,
                    'filters' => json_encode($filters, JSON_UNESCAPED_UNICODE),
                    'limit' => $limit,
                ]);
        } catch (Throwable $exception) {
            throw new VehicleLookupException('Vehicle lookup request failed: '.$exception->getMessage(), 0, $exception);
        }

        if (! $response->successful()) {
            throw new VehicleLookupException('Vehicle lookup request failed with status '.$response->status());
        }

        $payload = $response->json();

        if (! is_array($payload) || ($payload['success'] ?? false) !== true) {
            throw new VehicleLookupException('Vehicle lookup returned an invalid response.');
        }

        $records = data_get($payload, 'result.records', []);

        return is_array($records)
            ? array_values(array_filter($records, 'is_array'))
            : [];
    }

    private function resource(string $name): ?string
    {
        $value = config("services.vehicle_lookup.resources.{$name}");

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function cacheTtl(): int
    {
        return max(60, (int) config('services.vehicle_lookup.cache_ttl', 21600));
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<string, mixed>|null  $history
     * @param  array<int, array<string, mixed>>  $ownership
     * @param  array<string, mixed>|null  $specs
     * @return array<string, mixed>
     */
    private function normalizeRecord(string $plate, array $record, ?array $history, array $ownership, ?array $specs): array
    {
        $manufacturer = trim((string) ($record['tozeret_nm'] ?? ''));
        $commercial = trim((string) ($record['kinuy_mishari'] ?? ''));
        $modelCode = trim((string) ($record['degem_nm'] ?? ''));
        $trim = trim((string) ($record['ramat_gimur'] ?? ''));
        $color = trim((string) ($record['tzeva_rechev'] ?? ''));
        $fuelLabel = trim((string) ($record['sug_delek_nm'] ?? ''));
        $engineCode = trim((string) ($record['degem_manoah'] ?? $record['degem_manoa'] ?? ''));

        $year = $record['shnat_yitzur'] ?? null;
        $year = is_numeric($year) && (int) $year > 0 ? (int) $year : null;

        $mileage = $history['kilometer_test_aharon'] ?? null;
        $mileage = is_numeric($mileage) && (int) $mileage > 0 ? (int) $mileage : null;

        $displacement = $specs['nefah_manoa'] ?? null;
        $displacement = is_numeric($displacement) && (int) $displacement > 0 ? (int) $displacement : null;

        $horsepower = $specs['koah_sus'] ?? null;
        $horsepower = is_numeric($horsepower) && (int) $horsepower > 0 ? (int) $horsepower : null;

        return [
            'plate' => $plate,
            'manufacturer' => $manufacturer,
            'commercial_name' => $commercial,
            'model_code' => $modelCode,
            'trim' => $trim,
            'year' => $year,
            'color' => $color,
            'color_en' => $this->translateColor($color),
            'fuel_type' => $this->mapFuel($fuelLabel),
            'fuel_label' => $fuelLabel,
            'engine' => $this->formatEngine($displacement, $engineCode),
            'engine_code' => $engineCode,
            'displacement_cc' => $displacement,
            'horsepower' => $horsepower,
            'mileage' => $mileage,
            'previous_owners' => $this->previousOwners($ownership),
            'vin' => trim((string) ($record['misgeret'] ?? '')),
            'ownership' => trim((string) ($record['baalut'] ?? '')),
            'original_ownership' => trim((string) ($history['mkoriut_nm'] ?? '')),
            'first_registration' => trim((string) ($history['rishum_rishon_dt'] ?? '')),
            'last_test' => trim((string) ($record['mivchan_acharon_dt'] ?? '')),
            'license_valid_until' => trim((string) ($record['tokef_dt'] ?? '')),
            'source' => 'data.gov.il',
        ];
    }

    private function formatEngine(?int $displacement, string $engineCode): ?string
    {
        if ($displacement !== null) {
            return number_format($displacement / 1000, 1, '.', '').'L';
        }

        return $engineCode !== '' ? $engineCode : null;
    }

    private function mapFuel(string $label): ?string
    {
        $label = trim($label);

        if ($label === '') {
            return null;
        }

        if (str_contains($label, 'היבריד')
            || str_contains($label, 'הייבריד')
            || (str_contains($label, 'חשמל') && str_contains($label, 'בנזין'))) {
            return 'hybrid';
        }

        if (str_contains($label, 'חשמל')) {
            return 'electric';
        }

        if (str_contains($label, 'דיזל')) {
            return 'diesel';
        }

        if (str_contains($label, 'בנזין')) {
            return 'petrol';
        }

        return null;
    }

    private function translateColor(string $color): string
    {
        $color = trim($color);

        if ($color === '') {
            return '';
        }

        $replacements = [
            'שנהב לבן' => 'Ivory White',
            'לבן פנינה' => 'Pearl White',
            'אפור כהה' => 'Dark Gray',
            'אפור בהיר' => 'Light Gray',
            'שחור מטאלי' => 'Metallic Black',
            'כסף מטאלי' => 'Metallic Silver',
            'לבן' => 'White',
            'שחור' => 'Black',
            'כסף' => 'Silver',
            'כסוף' => 'Silver',
            'אפור' => 'Gray',
            'כחול' => 'Blue',
            'אדום' => 'Red',
            'ירוק' => 'Green',
            'צהוב' => 'Yellow',
            'כתום' => 'Orange',
            'חום' => 'Brown',
            'בז׳' => 'Beige',
            "בז'" => 'Beige',
            'בז' => 'Beige',
            'ורוד' => 'Pink',
            'סגול' => 'Purple',
            'זהב' => 'Gold',
            'ברונזה' => 'Bronze',
            'מטאלי' => 'Metallic',
            'פרל' => 'Pearl',
            'כהה' => 'Dark',
            'בהיר' => 'Light',
        ];

        $translated = str_replace(array_keys($replacements), array_values($replacements), $color);

        if (preg_match('/\p{Hebrew}/u', $translated)) {
            return $color;
        }

        return trim((string) preg_replace('/\s+/', ' ', $translated));
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     */
    private function previousOwners(array $records): ?int
    {
        $records = array_values(array_filter($records, fn ($record) => is_array($record) && filled($record['baalut'] ?? null)));

        if ($records === []) {
            return null;
        }

        $unique = [];

        foreach ($records as $record) {
            $key = ((string) ($record['baalut_dt'] ?? '')).'|'.((string) ($record['baalut'] ?? ''));
            $unique[$key] = $record;
        }

        $records = array_values($unique);

        usort($records, fn ($a, $b) => ((int) ($a['baalut_dt'] ?? 0)) <=> ((int) ($b['baalut_dt'] ?? 0)));

        $nonDealer = array_values(array_filter(
            $records,
            fn ($record) => ! str_contains((string) ($record['baalut'] ?? ''), 'סוחר')
        ));

        if ($nonDealer === []) {
            return 0;
        }

        $last = end($records);
        $lastIsDealer = str_contains((string) ($last['baalut'] ?? ''), 'סוחר');

        return max(0, count($nonDealer) - ($lastIsDealer ? 0 : 1));
    }
}
