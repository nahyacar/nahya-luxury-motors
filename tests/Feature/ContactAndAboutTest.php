<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactAndAboutTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_links_open_whatsapp_with_the_showroom_number(): void
    {
        Setting::put('showroom.phone', '050-916-7477');

        $response = $this->get('/?locale=ar');

        $response->assertOk();

        $html = $response->getContent();

        // Header navigation and footer quick links both point to WhatsApp.
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'https://wa.me/972509167477'));
    }

    public function test_home_page_shows_the_about_text_in_a_modal(): void
    {
        Setting::put('showroom.city', 'herzliya');

        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('id="about-modal"', false)
            ->assertSee('data-about-open', false)
            ->assertDontSee('id="about"', false)
            ->assertSee('معرض بوتيك للسيارات الفاخرة والرياضية في هرتسليا')
            ->assertSee('فريق يتحدث العربية والعبرية والإنجليزية');
    }

    public function test_about_section_is_translated_for_every_language(): void
    {
        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('על האולם')
            ->assertSee('אולם בוטיק לרכבי יוקרה');

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('About the showroom')
            ->assertSee('boutique showroom for luxury and sports cars');
    }
}
