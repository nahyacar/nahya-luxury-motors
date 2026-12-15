<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAdminLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_admin_link_is_in_the_footer_and_not_the_header(): void
    {
        $html = $this->get('/?locale=en')
            ->assertOk()
            ->getContent();

        [$header, $rest] = explode('</header>', $html, 2);
        [$beforeFooter, $footer] = explode('<footer', $rest, 2);

        $this->assertStringNotContainsString(route('login'), $header);
        $this->assertStringNotContainsString(__('ui.nav.admin'), $header);
        $this->assertStringContainsString(route('login'), $footer);
        $this->assertStringContainsString(__('ui.nav.admin'), $footer);
        $this->assertStringContainsString('class="footer-admin-link"', $footer);
    }

    public function test_signed_in_admin_sees_the_dashboard_link_in_the_footer_only(): void
    {
        $admin = User::factory()->create([
            'name' => 'Public Admin Link',
            'email' => 'public.admin.link@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $html = $this->actingAs($admin)
            ->get('/?locale=en')
            ->assertOk()
            ->getContent();

        [$header, $rest] = explode('</header>', $html, 2);
        [, $footer] = explode('<footer', $rest, 2);

        $this->assertStringNotContainsString(route('admin.dashboard'), $header);
        $this->assertStringContainsString(route('admin.dashboard'), $footer);
        $this->assertStringContainsString(__('ui.nav.dashboard'), $footer);
    }
}
