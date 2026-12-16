<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VehicleLookupException;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\CarModel;
use App\Services\VehicleLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CarLookupController extends Controller
{
    public function __invoke(Request $request, VehicleLookupService $lookupService): JsonResponse
    {
        $request->validate([
            'plate' => ['required', 'string', 'max:40'],
        ]);

        $plate = normalize_license_plate((string) $request->input('plate'));

        if ($plate === null) {
            return response()->json([
                'found' => false,
                'message' => __('ui.admin.car_lookup.invalid_plate'),
            ], 422);
        }

        try {
            $vehicle = $lookupService->lookup($plate);
        } catch (VehicleLookupException $exception) {
            report($exception);

            return response()->json([
                'found' => false,
                'message' => __('ui.admin.car_lookup.unavailable'),
            ], 503);
        }

        if ($vehicle === null) {
            return response()->json([
                'found' => false,
                'message' => __('ui.admin.car_lookup.not_found'),
            ], 404);
        }

        $resolved = $this->resolveCatalog($vehicle);

        return response()->json([
            'found' => true,
            'plate' => $plate,
            'message' => __('ui.admin.car_lookup.success'),
            'fields' => $resolved['fields'],
            'details' => $resolved['details'],
            'warnings' => $resolved['warnings'],
        ]);
    }

    /**
     * Match the government manufacturer/model names to the showroom catalog.
     *
     * @param  array<string, mixed>  $vehicle
     * @return array<string, mixed>
     */
    private function resolveCatalog(array $vehicle): array
    {
        $brands = Brand::with('carModels')->get();
        $brand = $this->matchBrand($brands, (string) ($vehicle['manufacturer'] ?? ''));
        $model = $brand ? $this->matchModel($brand, (string) ($vehicle['commercial_name'] ?? '')) : null;

        $warnings = [];

        if (! $brand) {
            $warnings[] = __('ui.admin.car_lookup.warning_brand', [
                'name' => $vehicle['manufacturer'] ?: '—',
            ]);
        } elseif (! $model) {
            $warnings[] = __('ui.admin.car_lookup.warning_model', [
                'name' => $vehicle['commercial_name'] ?: ($vehicle['model_code'] ?: '—'),
            ]);
        }

        if (($vehicle['fuel_type'] ?? null) === null) {
            $warnings[] = __('ui.admin.car_lookup.warning_fuel');
        }

        if (($vehicle['displacement_cc'] ?? null) === null) {
            $warnings[] = __('ui.admin.car_lookup.warning_engine');
        }

        if (($vehicle['horsepower'] ?? null) === null) {
            $warnings[] = __('ui.admin.car_lookup.warning_horsepower');
        }

        if (($vehicle['mileage'] ?? null) === null) {
            $warnings[] = __('ui.admin.car_lookup.warning_mileage');
        }

        $warnings[] = __('ui.admin.car_lookup.note_manual');

        $brandName = $brand?->display_name ?? (string) ($vehicle['manufacturer'] ?? '');
        $modelName = (string) ($vehicle['commercial_name'] ?? '');
        $modelName = $modelName !== '' ? $modelName : ($model?->display_name ?? (string) ($vehicle['model_code'] ?? ''));
        $year = $vehicle['year'] ?? null;

        $title = trim(implode(' ', array_filter([$brandName, $modelName, $year], fn ($value) => filled($value))));

        $fields = [
            'brand_id' => $brand?->id,
            'brand_label' => $brand?->display_name,
            'car_model_id' => $model?->id,
            'model_label' => $model?->display_name,
            'title' => $title,
            'year' => $year,
            'color' => $vehicle['color_en'] ?: ($vehicle['color'] ?? null),
            'fuel_type' => $vehicle['fuel_type'] ?? null,
            'engine' => $vehicle['engine'] ?? null,
            'horsepower' => $vehicle['horsepower'] ?? null,
            'mileage' => $vehicle['mileage'] ?? null,
            'previous_owners' => $vehicle['previous_owners'] ?? null,
        ];

        $details = [
            'manufacturer' => $vehicle['manufacturer'] ?? '',
            'commercial_name' => $vehicle['commercial_name'] ?? '',
            'model_code' => $vehicle['model_code'] ?? '',
            'trim' => $vehicle['trim'] ?? '',
            'vin' => $vehicle['vin'] ?? '',
            'ownership' => $vehicle['ownership'] ?? '',
            'original_ownership' => $vehicle['original_ownership'] ?? '',
            'last_test' => $vehicle['last_test'] ?? '',
            'license_valid_until' => $vehicle['license_valid_until'] ?? '',
            'fuel_label' => $vehicle['fuel_label'] ?? '',
            'engine_code' => $vehicle['engine_code'] ?? '',
            'displacement_cc' => $vehicle['displacement_cc'] ?? null,
            'horsepower' => $vehicle['horsepower'] ?? null,
        ];

        return [
            'fields' => $fields,
            'details' => $details,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  Collection<int, Brand>  $brands
     */
    private function matchBrand(Collection $brands, string $manufacturer): ?Brand
    {
        $needle = $this->normalizeMatch($manufacturer);

        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestLength = 0;

        foreach ($brands as $brand) {
            foreach ([$brand->name_he, $brand->name] as $candidate) {
                $key = $this->normalizeMatch((string) $candidate);

                if ($key === '') {
                    continue;
                }

                if ($needle === $key) {
                    return $brand;
                }

                if (mb_strlen($key) >= 2 && str_contains($needle, $key) && mb_strlen($key) > $bestLength) {
                    $best = $brand;
                    $bestLength = mb_strlen($key);
                }
            }
        }

        return $best;
    }

    private function matchModel(Brand $brand, string $commercialName): ?CarModel
    {
        $needle = $this->normalizeMatch($commercialName);

        if ($needle === '') {
            return null;
        }

        foreach ([$brand->name_he, $brand->name] as $brandName) {
            $brandKey = $this->normalizeMatch((string) $brandName);

            if ($brandKey !== '' && str_starts_with($needle, $brandKey) && mb_strlen($needle) > mb_strlen($brandKey)) {
                $needle = mb_substr($needle, mb_strlen($brandKey));
            }
        }

        $best = null;
        $bestLength = 0;
        $numericSuffix = null;
        $numericSuffixLength = 0;

        foreach ($brand->carModels as $model) {
            foreach ([$model->name, $model->name_he] as $candidate) {
                $key = $this->normalizeMatch((string) $candidate);

                if ($key === '') {
                    continue;
                }

                if ($needle === $key) {
                    return $model;
                }

                if (ctype_digit($key)) {
                    if (str_ends_with($needle, $key) && mb_strlen($key) > $numericSuffixLength) {
                        $numericSuffix = $model;
                        $numericSuffixLength = mb_strlen($key);
                    }

                    continue;
                }

                if (mb_strlen($key) >= 2 && str_starts_with($needle, $key) && mb_strlen($key) > $bestLength) {
                    $best = $model;
                    $bestLength = mb_strlen($key);
                }
            }
        }

        return $best ?? $numericSuffix;
    }

    private function normalizeMatch(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = preg_replace('/[\x{0591}-\x{05C7}\s\.\-\'’"׳״,()\/\\\\&]+/u', '', $value);

        return (string) $value;
    }
}
