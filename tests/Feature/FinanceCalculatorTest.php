<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_finance_calculator_page_is_available_in_hebrew(): void
    {
        $this->get('/finance?locale=he')
            ->assertOk()
            ->assertSee(__('ui.nav.finance', [], 'he'))
            ->assertSee(__('ui.finance.hero_title', [], 'he'))
            ->assertSee(__('ui.finance.details_title', [], 'he'))
            ->assertSee(__('ui.finance.result_kicker', [], 'he'))
            ->assertSee('data-finance-price', false)
            ->assertSee('data-finance-down', false)
            ->assertSee('data-finance-term', false)
            ->assertSee('data-finance-rate', false)
            ->assertSee(whatsapp_url(__('ui.finance.offer_message', [], 'he')), false)
            ->assertSee(phone_href(showroom_contact('phone')), false);
    }

    public function test_the_finance_calculator_page_is_available_in_arabic(): void
    {
        $this->get('/finance?locale=ar')
            ->assertOk()
            ->assertSee(__('ui.nav.finance', [], 'ar'))
            ->assertSee(__('ui.finance.hero_title', [], 'ar'))
            ->assertSee(__('ui.finance.details_title', [], 'ar'))
            ->assertSee(__('ui.finance.result_kicker', [], 'ar'))
            ->assertSee(__('ui.finance.disclaimer', [], 'ar'));
    }

    public function test_the_finance_link_appears_in_the_public_navigation(): void
    {
        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee(route('finance'), false)
            ->assertSee(__('ui.nav.finance', [], 'he'));
    }
}
