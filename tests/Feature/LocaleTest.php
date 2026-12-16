<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_hebrew_right_to_left(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="he"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('ui.nav.browse', [], 'he'));
    }

    public function test_arabic_page_is_right_to_left(): void
    {
        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('ui.nav.browse', [], 'ar'));
    }

    public function test_english_is_no_longer_a_supported_locale(): void
    {
        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('lang="he"', false)
            ->assertDontSee('lang="en"', false)
            ->assertDontSee('Browse inventory');

        $this->get('/language/en')->assertNotFound();
    }

    public function test_language_switch_stores_the_locale_in_the_session(): void
    {
        $this->get('/language/ar')
            ->assertRedirect();

        $this->assertSame('ar', session('locale'));

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee(__('ui.nav.browse', [], 'ar'));
    }

    public function test_unknown_locale_is_rejected(): void
    {
        $this->get('/language/fr')->assertNotFound();
    }

    public function test_prices_are_formatted_in_shekels(): void
    {
        $this->assertSame('₪1,250,000', money(1250000));
    }
}
