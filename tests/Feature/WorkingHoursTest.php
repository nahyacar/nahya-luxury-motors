<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Car;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkingHoursTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Hours Admin',
            'email' => 'hours@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    /**
     * Build a full week payload, optionally overriding specific days.
     */
    private function payload(array $overrides = []): array
    {
        $days = [];

        for ($day = 0; $day <= 6; $day++) {
            $days[$day] = ['open' => '09:00', 'close' => '19:00'];
        }

        return [
            'showroom' => [
                'phone' => '+972 3 555 0180',
                'city' => 'tel_aviv',
                'address' => '1 Herzl Street',
                'email' => 'sales@example.com',
            ],
            'working_hours' => array_replace($days, $overrides),
        ];
    }

    public function test_guests_cannot_open_the_working_hours_page(): void
    {
        $this->get(route('admin.settings.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_open_the_working_hours_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.settings.contact_heading'))
            ->assertSee(__('ui.admin.settings.working_hours_heading'))
            ->assertSee(__('ui.days.0'))
            ->assertSee(__('ui.days.6'));
    }

    public function test_admin_can_update_the_showroom_contact_details(): void
    {
        $data = $this->payload();
        $data['showroom'] = [
            'phone' => '+972 9 123 4567',
            'city' => 'herzliya',
            'address' => 'Hamenofim St. 15',
            'email' => 'hello@example.com',
        ];

        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $data)
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame('091234567', Setting::get('showroom.phone'));
        $this->assertSame('herzliya', Setting::get('showroom.city'));
        $this->assertSame('Hamenofim St. 15', Setting::get('showroom.address'));
        $this->assertSame('hello@example.com', Setting::get('showroom.email'));

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('09-123-4567', false)
            ->assertSee('Hamenofim St. 15, '.showroom_city_name('he'), false)
            ->assertSee(__('ui.home.meta', ['name' => showroom_name(), 'city' => showroom_city_name('he')], 'he'), false)
            ->assertSee('hello@example.com', false)
            ->assertSee('href="tel:091234567"', false)
            ->assertSee('mail.google.com/mail/', false)
            ->assertSee('to=hello%40example.com', false);
    }

    public function test_home_car_cards_show_the_saved_city(): void
    {
        Setting::put('showroom.city', 'herzliya');

        $brand = Brand::create([
            'name' => 'Mercedes-Benz',
            'slug' => 'mercedes-benz',
            'country' => 'Germany',
        ]);

        Car::create([
            'brand_id' => $brand->id,
            'stock_no' => 'NLM-9001',
            'title' => 'Mercedes-Benz S 580',
            'year' => 2024,
            'price' => 950000,
            'condition' => 'used',
            'status' => 'available',
        ]);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee(__('ui.common.showroom_line', ['name' => showroom_name(), 'city' => showroom_city_name('he')], 'he'), false)
            ->assertDontSee(__('ui.common.showroom_line', ['name' => showroom_name(), 'city' => showroom_city_name('ar')], 'ar'), false);
    }

    public function test_showroom_city_must_be_one_of_the_supported_cities(): void
    {
        $data = $this->payload();
        $data['showroom']['city'] = 'atlantis';

        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.update'), $data)
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('showroom.city');

        $this->assertDatabaseMissing('settings', ['key' => 'showroom.city']);
    }

    public function test_settings_page_lists_the_supported_cities(): void
    {
        $this->withSession(['locale' => 'he'])
            ->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('name="showroom[city]"', false)
            ->assertSee(config('showroom.cities.herzliya.he'))
            ->assertSee(config('showroom.cities.tel_aviv.he'))
            ->assertSee(config('showroom.cities.jerusalem.he'));
    }

    public function test_showroom_contact_email_must_be_valid(): void
    {
        $data = $this->payload();
        $data['showroom']['email'] = 'not-an-email';

        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.update'), $data)
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('showroom.email');

        $this->assertDatabaseMissing('settings', ['key' => 'showroom.email']);
    }

    public function test_admin_can_update_the_working_hours(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->payload([
                0 => ['open' => '08:30', 'close' => '20:00'],
                5 => ['closed' => '1'],
                6 => ['closed' => '1'],
            ]))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame(
            ['open' => '08:30', 'close' => '20:00'],
            json_decode(Setting::get('working_hours.0'), true)
        );
        $this->assertNull(json_decode(Setting::get('working_hours.5'), true));
        $this->assertNull(json_decode(Setting::get('working_hours.6'), true));
    }

    public function test_public_footer_shows_the_saved_hours(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->payload([
                0 => ['open' => '08:30', 'close' => '20:00'],
                5 => ['closed' => '1'],
                6 => ['closed' => '1'],
            ]));

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('08:30', false)
            ->assertSee('20:00', false)
            ->assertSee(__('ui.working_hours.closed', [], 'he'), false);
    }

    public function test_closing_time_must_be_after_the_opening_time(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.update'), $this->payload([
                0 => ['open' => '18:00', 'close' => '09:00'],
            ]))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('working_hours.0.close');

        $this->assertDatabaseMissing('settings', ['key' => 'working_hours.0']);
    }

    public function test_at_least_one_day_must_remain_open(): void
    {
        $closed = [];

        for ($day = 0; $day <= 6; $day++) {
            $closed[$day] = ['closed' => '1'];
        }

        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.update'), $this->payload($closed))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('working_hours');
    }
}
