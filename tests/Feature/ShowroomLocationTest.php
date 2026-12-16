<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowroomLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_address_links_to_google_maps(): void
    {
        Setting::put('showroom.city', 'herzliya');
        Setting::put('showroom.address', 'Hamenofim 15');

        $query = rawurlencode('Hamenofim 15, Herzliya, Israel');

        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.$query, false)
            ->assertSee('Hamenofim 15, هرتسليا')
            ->assertDontSee('Waze');
    }

    public function test_location_link_uses_the_english_city_for_maps_in_both_languages(): void
    {
        Setting::put('showroom.city', 'herzliya');
        Setting::put('showroom.address', 'Hamenofim 15');

        $query = rawurlencode('Hamenofim 15, Herzliya, Israel');

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.$query, false);

        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.$query, false);
    }
}
