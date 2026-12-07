<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_arabic_right_to_left(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('العربية');
    }

    public function test_english_page_is_left_to_right(): void
    {
        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Browse inventory');
    }

    public function test_hebrew_page_is_right_to_left(): void
    {
        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('lang="he"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('לצפייה במלאי');
    }

    public function test_language_switch_stores_the_locale_in_the_session(): void
    {
        $this->get('/language/en')
            ->assertRedirect();

        $this->assertSame('en', session('locale'));

        $this->get('/')
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Browse inventory');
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
