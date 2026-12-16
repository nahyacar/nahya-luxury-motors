<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccessibilityAndAdvisorTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_include_accessibility_widget_and_ai_advisor(): void
    {
        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('data-a11y-widget', false)
            ->assertSee('data-a11y-flag="contrast"', false)
            ->assertSee('data-a11y-flag="grayscale"', false)
            ->assertSee('data-a11y-flag="no_motion"', false)
            ->assertSee('data-a11y-flag="big_cursor"', false)
            ->assertSee(route('accessibility'), false)
            ->assertSee('name="csrf-token"', false)
            ->assertSee('data-advisor', false)
            ->assertSee(__('ui.a11y.title', [], 'he'))
            ->assertSee(__('ui.advisor.title', [], 'he'));
    }

    public function test_accessibility_statement_page_is_available_in_both_languages(): void
    {
        $this->get('/accessibility?locale=he')
            ->assertOk()
            ->assertSee(__('ui.a11y.statement_title', [], 'he'))
            ->assertSee(showroom_contact('phone'));

        $this->get('/accessibility?locale=ar')
            ->assertOk()
            ->assertSee(__('ui.a11y.statement_title', [], 'ar'))
            ->assertSee(__('ui.footer.accessibility', [], 'ar'));
    }

    public function test_advisor_answers_from_live_inventory_when_no_provider_key_is_set(): void
    {
        $brand = Brand::create([
            'name' => 'Audi',
            'slug' => 'audi',
            'country' => 'Germany',
        ]);

        Car::create([
            'brand_id' => $brand->id,
            'stock_no' => 'ADV-1',
            'title' => 'Audi RS Q8',
            'year' => 2024,
            'price' => 950000,
            'mileage' => 12000,
            'fuel_type' => 'petrol',
            'transmission' => 'automatic',
            'body_type' => 'suv',
            'condition' => 'used',
            'status' => 'available',
        ]);

        $this->postJson('/advisor?locale=he', ['message' => 'יש לכם SUV עד 1,000,000?'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'Audi RS Q8'));
    }

    public function test_advisor_routes_finance_and_contact_questions(): void
    {
        $this->postJson('/advisor?locale=he', ['message' => 'איך עובד המימון?'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, route('finance')));

        $this->postJson('/advisor?locale=ar', ['message' => 'ما هو رقم الهاتف؟'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, showroom_contact('phone')));
    }

    public function test_advisor_uses_configured_ai_provider_when_available(): void
    {
        config()->set('services.advisor.api_key', 'test-key');
        config()->set('services.advisor.base_url', 'https://api.example.test/v1');
        config()->set('services.advisor.model', 'test-model');

        Http::fake([
            'api.example.test/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'תשובת יועץ חכם']],
                ],
            ], 200),
        ]);

        $this->postJson('/advisor?locale=he', ['message' => 'מה ההמלצה שלכם?'])
            ->assertOk()
            ->assertJson(['reply' => 'תשובת יועץ חכם']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.example.test/v1/chat/completions'
                && $request['model'] === 'test-model'
                && $request->hasHeader('Authorization', 'Bearer test-key');
        });
    }

    public function test_advisor_requires_a_message(): void
    {
        $this->postJson('/advisor?locale=he', ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');
    }
}
