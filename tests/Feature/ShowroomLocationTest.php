<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowroomLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_address_links_to_waze_and_google_maps(): void
    {
        Setting::put('showroom.city', 'herzliya');
        Setting::put('showroom.address', 'Hamenofim 15');

        $query = rawurlencode('Hamenofim 15, Herzliya, Israel');

        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('https://waze.com/ul?q='.$query.'&amp;navigate=yes', false)
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.$query, false)
            ->assertSee('Hamenofim 15, هرتسليا');
    }

    public function test_location_links_use_the_english_city_in_every_language(): void
    {
        Setting::put('showroom.city', 'herzliya');
        Setting::put('showroom.address', 'Hamenofim 15');

        $query = rawurlencode('Hamenofim 15, Herzliya, Israel');

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('https://waze.com/ul?q='.$query.'&amp;navigate=yes', false);

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.$query, false);
    }
}
