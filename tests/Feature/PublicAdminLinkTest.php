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
        $html = $this->get('/?locale=he')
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

    public function test_signed_in_users_see_the_dashboard_button_in_the_header_and_footer(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $user = User::factory()->create([
                'name' => 'Public '.ucfirst($role).' Link',
                'email' => 'public.'.$role.'.link@example.com',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
            ]);

            $html = $this->actingAs($user)
                ->get('/?locale=he')
                ->assertOk()
                ->getContent();

            [$header, $rest] = explode('</header>', $html, 2);
            [, $footer] = explode('<footer', $rest, 2);

            $this->assertStringContainsString(route('admin.dashboard'), $header);
            $this->assertStringContainsString(__('ui.nav.dashboard'), $header);
            $this->assertStringContainsString('class="btn btn-outline btn-sm"', $header);
            $this->assertStringNotContainsString(route('login'), $header);
            $this->assertStringContainsString(route('admin.dashboard'), $footer);
            $this->assertStringContainsString(__('ui.nav.dashboard'), $footer);
            $this->assertStringContainsString('class="footer-admin-link"', $footer);
            $this->assertStringNotContainsString(route('login'), $footer);

            auth()->logout();
        }
    }
}
