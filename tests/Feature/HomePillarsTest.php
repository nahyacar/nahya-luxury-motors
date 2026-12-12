<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePillarsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_lists_three_pillars_in_arabic(): void
    {
        $response = $this->get('/?locale=ar');

        $response->assertOk()
            ->assertSee('شفافية كاملة')
            ->assertSee('ضمان موثوق')
            ->assertSee('تسليم بخدمة شخصية')
            ->assertDontSee('150 نقطة')
            ->assertDontSee('سنتين');
    }

    public function test_the_home_page_lists_three_pillars_in_hebrew(): void
    {
        $response = $this->get('/?locale=he');

        $response->assertOk()
            ->assertSee('שקיפות מלאה')
            ->assertSee('אחריות אמינה')
            ->assertSee('מסירה אישית')
            ->assertDontSee('150 נקודות')
            ->assertDontSee('שנתיים');
    }

    public function test_the_home_page_lists_three_pillars_in_english(): void
    {
        $response = $this->get('/?locale=en');

        $response->assertOk()
            ->assertSee('Full transparency')
            ->assertSee('Trusted warranty')
            ->assertSee('Personal handover')
            ->assertDontSee('150-point')
            ->assertDontSee('two years');
    }
}
