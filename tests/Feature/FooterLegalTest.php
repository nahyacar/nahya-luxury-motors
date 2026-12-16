<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterLegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_bottom_contains_legal_links_lock_icon_and_copyright(): void
    {
        $html = $this->get('/?locale=he')
            ->assertOk()
            ->getContent();

        [, $footer] = explode('<footer', $html, 2);

        $this->assertStringContainsString('class="container footer-bottom"', $footer);
        $this->assertStringContainsString('class="footer-legal-links"', $footer);
        $this->assertStringContainsString('class="footer-lock"', $footer);
        $this->assertStringContainsString(route('legal.privacy'), $footer);
        $this->assertStringContainsString(route('legal.terms'), $footer);
        $this->assertStringContainsString(route('accessibility'), $footer);
        $this->assertStringContainsString(__('ui.footer.privacy', [], 'he'), $footer);
        $this->assertStringContainsString(__('ui.footer.terms', [], 'he'), $footer);
        $this->assertStringContainsString('© '.date('Y').' '.showroom_name().'. '.__('ui.footer.rights', [], 'he'), $footer);
    }

    public function test_footer_columns_match_the_new_layout(): void
    {
        $html = $this->get('/?locale=he')
            ->assertOk()
            ->getContent();

        [, $footer] = explode('<footer', $html, 2);

        $this->assertStringContainsString('class="footer-brand"', $footer);
        $this->assertStringContainsString('class="footer-about"', $footer);
        $this->assertStringContainsString('class="footer-col"', $footer);
        $this->assertStringContainsString('class="footer-col footer-categories"', $footer);
        $this->assertStringContainsString('class="footer-col footer-contact"', $footer);
        $this->assertStringContainsString('class="footer-contact-link"', $footer);
        $this->assertStringContainsString('class="footer-hours"', $footer);
        $this->assertStringContainsString(__('ui.footer.links', [], 'he'), $footer);
        $this->assertStringContainsString(__('ui.footer.car_categories', [], 'he'), $footer);
        $this->assertStringContainsString(__('ui.footer.whatsapp', [], 'he'), $footer);
        $this->assertStringContainsString(__('ui.footer.hours', [], 'he'), $footer);
        $this->assertStringContainsString(route('home', ['body_type' => 'sedan']).'#cars', $footer);
        $this->assertStringContainsString(__('ui.enums.body.sedan', [], 'he'), $footer);
    }

    public function test_privacy_and_terms_pages_are_bilingual(): void
    {
        foreach (['he', 'ar'] as $locale) {
            $this->get('/privacy?locale='.$locale)
                ->assertOk()
                ->assertSee(__('ui.legal.privacy.title', [], $locale))
                ->assertSee(__('ui.legal.privacy.s4_body', [
                    'email' => showroom_contact('email'),
                    'phone' => showroom_contact('phone'),
                ], $locale));

            $this->get('/terms?locale='.$locale)
                ->assertOk()
                ->assertSee(__('ui.legal.terms.title', [], $locale))
                ->assertSee(__('ui.footer.terms', [], $locale));
        }
    }

    public function test_footer_links_are_localized_in_arabic(): void
    {
        $this->get('/?locale=ar')
            ->assertOk()
            ->assertSee(__('ui.footer.privacy', [], 'ar'))
            ->assertSee(__('ui.footer.terms', [], 'ar'))
            ->assertSee(__('ui.footer.accessibility', [], 'ar'));
    }
}
