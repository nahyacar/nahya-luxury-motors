<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CarPlateLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Lookup Admin',
            'email' => 'lookup.admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function seedCatalog(): array
    {
        $brand = Brand::create([
            'name' => 'Toyota',
            'name_he' => 'טויוטה',
            'slug' => 'toyota',
            'country' => 'Japan',
        ]);
        $model = CarModel::create([
            'brand_id' => $brand->id,
            'name' => 'Corolla',
            'name_he' => 'קורולה',
        ]);

        return [$brand, $model];
    }

    private function vehicleRecord(array $overrides = []): array
    {
        return array_merge([
            'mispar_rechev' => 12345678,
            'tozeret_cd' => 320,
            'tozeret_nm' => 'טויוטה יפן',
            'degem_cd' => 4455,
            'kinuy_mishari' => 'COROLLA HYBRID',
            'degem_nm' => 'ZRE210',
            'ramat_gimur' => 'STYLE',
            'shnat_yitzur' => 2022,
            'tzeva_rechev' => 'לבן פנינה',
            'sug_delek_nm' => 'חשמל/בנזין',
            'degem_manoa' => '2ZR',
            'misgeret' => 'VIN123456789',
            'baalut' => 'פרטי',
            'mivchan_acharon_dt' => '2026-01-01',
            'tokef_dt' => '2027-01-01',
        ], $overrides);
    }

    private function specsRows(): array
    {
        return [[
            'tozeret_cd' => 320,
            'degem_cd' => 4455,
            'shnat_yitzur' => 2022,
            'kinuy_mishari' => 'COROLLA HYBRID',
            'ramat_gimur' => 'STYLE',
            'delek_nm' => 'חשמל/בנזין',
            'nefah_manoa' => 1798,
            'koah_sus' => 140,
        ]];
    }

    private function fakeGov(array $vehicleOverrides = [], bool $failEnrichment = false, ?array $specRows = null): void
    {
        $resources = config('services.vehicle_lookup.resources');
        $vehicle = $this->vehicleRecord($vehicleOverrides);
        $specs = $specRows ?? $this->specsRows();

        Http::fake(function (ClientRequest $request) use ($resources, $vehicle, $failEnrichment, $specs) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            $resource = $query['resource_id'] ?? null;

            if ($resource === $resources['vehicles']) {
                return Http::response([
                    'success' => true,
                    'result' => ['records' => [$vehicle]],
                ]);
            }

            if ($failEnrichment) {
                return Http::response(['success' => false], 500);
            }

            if ($resource === $resources['history']) {
                return Http::response([
                    'success' => true,
                    'result' => ['records' => [[
                        'mispar_rechev' => 12345678,
                        'kilometer_test_aharon' => 54000,
                        'mkoriut_nm' => 'פרטי',
                        'rishum_rishon_dt' => '2022-03-01',
                    ]]],
                ]);
            }

            if ($resource === $resources['ownership']) {
                return Http::response([
                    'success' => true,
                    'result' => ['records' => [
                        ['baalut_dt' => 202203, 'baalut' => 'החכר'],
                        ['baalut_dt' => 202401, 'baalut' => 'פרטי'],
                        ['baalut_dt' => 202612, 'baalut' => 'סוחר'],
                    ]],
                ]);
            }

            if ($resource === $resources['specs']) {
                return Http::response([
                    'success' => true,
                    'result' => ['records' => $specs],
                ]);
            }

            return Http::response(['success' => true, 'result' => ['records' => []]]);
        });
    }

    public function test_admin_can_look_up_a_plate_and_fill_vehicle_fields(): void
    {
        [$brand, $model] = $this->seedCatalog();
        $this->fakeGov();

        $response = $this->actingAs($this->admin())
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '123-45-678']);

        $response->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('fields.brand_id', $brand->id)
            ->assertJsonPath('fields.car_model_id', $model->id)
            ->assertJsonPath('fields.year', 2022)
            ->assertJsonPath('fields.color', 'Pearl White')
            ->assertJsonPath('fields.fuel_type', 'hybrid')
            ->assertJsonPath('fields.engine', '1.8L')
            ->assertJsonPath('fields.horsepower', 140)
            ->assertJsonPath('fields.mileage', 54000)
            ->assertJsonPath('fields.previous_owners', 2)
            ->assertJsonPath('fields.title', 'טויוטה COROLLA HYBRID 2022')
            ->assertJsonPath('details.vin', 'VIN123456789')
            ->assertJsonPath('details.engine_code', '2ZR')
            ->assertJsonPath('details.displacement_cc', 1798)
            ->assertJsonPath('details.horsepower', 140);

        $resources = config('services.vehicle_lookup.resources');

        Http::assertSent(function (ClientRequest $request) use ($resources) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $filters = json_decode($query['filters'] ?? '{}', true);

            return ($query['resource_id'] ?? null) === $resources['vehicles']
                && ($filters['mispar_rechev'] ?? null) === '12345678';
        });

        Http::assertSent(function (ClientRequest $request) use ($resources) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $filters = json_decode($query['filters'] ?? '{}', true);

            return ($query['resource_id'] ?? null) === $resources['specs']
                && ($filters['tozeret_cd'] ?? null) === 320
                && ($filters['degem_cd'] ?? null) === 4455
                && ($filters['shnat_yitzur'] ?? null) === 2022;
        });
    }

    public function test_specs_picker_prefers_the_matching_trim_for_engine_and_horsepower(): void
    {
        $this->seedCatalog();
        $this->fakeGov([], false, [
            [
                'tozeret_cd' => 320,
                'degem_cd' => 4455,
                'shnat_yitzur' => 2022,
                'kinuy_mishari' => 'COROLLA HYBRID',
                'ramat_gimur' => 'BASE',
                'nefah_manoa' => 1987,
                'koah_sus' => 122,
            ],
            [
                'tozeret_cd' => 320,
                'degem_cd' => 4455,
                'shnat_yitzur' => 2022,
                'kinuy_mishari' => 'COROLLA HYBRID',
                'ramat_gimur' => 'STYLE',
                'nefah_manoa' => 1798,
                'koah_sus' => 140,
            ],
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertOk()
            ->assertJsonPath('fields.engine', '1.8L')
            ->assertJsonPath('fields.horsepower', 140);
    }

    public function test_plate_lookup_results_are_cached(): void
    {
        $this->seedCatalog();
        $this->fakeGov();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertOk();

        Http::assertSentCount(4);
    }

    public function test_lookup_validates_the_plate_and_localizes_errors(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => 'abc'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('ui.admin.car_lookup.invalid_plate', [], 'ar'));

        $this->fakeEmptyLookup();

        $this->actingAs($admin)
            ->withSession(['locale' => 'he'])
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertNotFound()
            ->assertJsonPath('message', __('ui.admin.car_lookup.not_found', [], 'he'));
    }

    public function test_lookup_reports_provider_failure(): void
    {
        Http::fake(['*' => Http::response(['success' => false], 500)]);

        $this->actingAs($this->admin())
            ->withSession(['locale' => 'he'])
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertStatus(503)
            ->assertJsonPath('message', __('ui.admin.car_lookup.unavailable', [], 'he'));
    }

    public function test_lookup_still_returns_main_details_when_history_fails(): void
    {
        $this->seedCatalog();
        $this->fakeGov([], true);

        $response = $this->actingAs($this->admin())
            ->withSession(['locale' => 'he'])
            ->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('fields.engine', '2ZR')
            ->assertJsonPath('fields.horsepower', null)
            ->assertJsonPath('fields.mileage', null)
            ->assertJsonPath('fields.previous_owners', null);

        $warnings = $response->json('warnings');

        $this->assertContains(__('ui.admin.car_lookup.warning_engine', [], 'he'), $warnings);
        $this->assertContains(__('ui.admin.car_lookup.warning_horsepower', [], 'he'), $warnings);
    }

    public function test_guests_cannot_look_up_plates(): void
    {
        $this->postJson(route('admin.cars.lookup-plate'), ['plate' => '12345678'])
            ->assertUnauthorized();
    }

    public function test_admin_saves_plate_but_visitors_and_api_never_see_it(): void
    {
        $admin = $this->admin();
        $brand = Brand::create([
            'name' => 'Lexus',
            'name_he' => 'לקסוס',
            'slug' => 'lexus',
            'country' => 'Japan',
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.cars.create'))
            ->assertOk()
            ->assertSee(__('ui.admin.form.license_plate', [], 'ar'))
            ->assertSee(__('ui.admin.form.lookup_plate', [], 'ar'));

        $this->actingAs($admin)
            ->post(route('admin.cars.store'), [
                'brand_id' => $brand->id,
                'title' => 'Lexus ES 350',
                'year' => 2024,
                'price' => 300000,
                'license_plate' => '123-45-678',
                'mileage' => 1000,
                'transmission' => 'automatic',
                'fuel_type' => 'petrol',
                'body_type' => 'sedan',
                'color' => 'White',
                'condition' => 'used',
                'status' => 'available',
            ])
            ->assertRedirect(route('admin.cars.index'))
            ->assertSessionHasNoErrors();

        $car = Car::where('title', 'Lexus ES 350')->firstOrFail();

        $this->assertSame('12345678', $car->license_plate);
        $this->assertArrayNotHasKey('license_plate', $car->toArray());

        $this->actingAs($admin)
            ->get(route('admin.cars.edit', $car))
            ->assertOk()
            ->assertSee('name="license_plate"', false)
            ->assertSee('value="12345678"', false);

        $this->get('/?locale=he')->assertOk()->assertDontSee('12345678');
        $this->get(route('cars.show', $car).'?locale=he')->assertOk()->assertDontSee('12345678');

        $api = $this->getJson("/api/v1/cars/{$car->id}")->assertOk();
        $this->assertArrayNotHasKey('license_plate', $api->json('data'));
        $this->assertStringNotContainsString('12345678', $api->getContent());
    }

    private function fakeEmptyLookup(): void
    {
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'result' => ['records' => []],
            ]),
        ]);
    }
}
