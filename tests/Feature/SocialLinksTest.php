<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Social Admin',
            'email' => 'social@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function staff(): User
    {
        return User::factory()->create([
            'name' => 'Social Staff',
            'email' => 'social-staff@example.com',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    public function test_handles_and_links_are_expanded_per_network(): void
    {
        $this->assertSame('https://www.instagram.com/showroom', social_url('instagram', '@showroom'));
        $this->assertSame('https://www.instagram.com/showroom', social_url('instagram', 'showroom'));
        $this->assertSame('https://www.facebook.com/showroom', social_url('facebook', '@showroom'));
        $this->assertSame('https://www.tiktok.com/@showroom', social_url('tiktok', '@showroom'));
        $this->assertSame('https://www.tiktok.com/@showroom', social_url('tiktok', 'https://www.tiktok.com/@showroom'));
        $this->assertSame('https://facebook.com/showroom', social_url('facebook', 'facebook.com/showroom'));

        $this->assertNull(social_url('instagram', 'https://example.com/showroom'));
        $this->assertNull(social_url('instagram', 'javascript:alert(1)'));
        $this->assertNull(social_url('instagram', 'https://www.tiktok.com/@showroom'));
        $this->assertNull(social_url('instagram', '   '));
    }

    public function test_guests_cannot_change_the_social_links(): void
    {
        $this->put(route('admin.settings.social'), [])
            ->assertRedirect(route('login'));
    }

    public function test_staff_cannot_change_the_social_links(): void
    {
        $this->actingAs($this->staff())
            ->put(route('admin.settings.social'), [])
            ->assertForbidden();
    }

    public function test_admin_can_save_social_links(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.social'), [
                'social' => [
                    'instagram' => '@luxury.motors',
                    'facebook' => 'https://www.facebook.com/luxury.motors',
                    'tiktok' => 'luxury.motors',
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertSame('https://www.instagram.com/luxury.motors', Setting::get('social.instagram'));
        $this->assertSame('https://www.facebook.com/luxury.motors', Setting::get('social.facebook'));
        $this->assertSame('https://www.tiktok.com/@luxury.motors', Setting::get('social.tiktok'));

        $log = AuditLog::where('table_name', 'settings')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('Social Admin', $log->user_name);
        $this->assertSame('https://www.instagram.com/luxury.motors', $log->new_values['instagram']);

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('class="social-links', false)
            ->assertSee('href="https://www.instagram.com/luxury.motors"', false)
            ->assertSee('href="https://www.facebook.com/luxury.motors"', false)
            ->assertSee('href="https://www.tiktok.com/@luxury.motors"', false)
            ->assertSee('aria-label="'.__('ui.social.instagram', [], 'he').'"', false)
            ->assertSee('aria-label="'.__('ui.social.tiktok', [], 'he').'"', false);
    }

    public function test_empty_fields_hide_the_icons(): void
    {
        $this->get('/?locale=he')
            ->assertOk()
            ->assertDontSee('social-links', false);

        $this->actingAs($this->admin())
            ->put(route('admin.settings.social'), [
                'social' => ['instagram' => '@showroom'],
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->get('/?locale=he')
            ->assertOk()
            ->assertSee('href="https://www.instagram.com/showroom"', false)
            ->assertDontSee('aria-label="'.__('ui.social.facebook', [], 'he').'"', false);
    }

    public function test_a_saved_link_can_be_removed(): void
    {
        Setting::put('social.instagram', 'https://www.instagram.com/showroom');

        $this->actingAs($this->admin())
            ->put(route('admin.settings.social'), [
                'social' => ['instagram' => ''],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $this->assertNull(Setting::get('social.instagram'));

        $this->get('/?locale=he')
            ->assertOk()
            ->assertDontSee('instagram.com/showroom', false);
    }

    public function test_a_link_must_belong_to_the_selected_network(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.social'), [
                'social' => [
                    'instagram' => 'https://example.com/showroom',
                    'facebook' => 'not a profile!',
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors(['social.instagram', 'social.facebook']);

        $this->assertNull(Setting::get('social.instagram'));
        $this->assertNull(Setting::get('social.facebook'));
    }

    public function test_the_settings_page_lists_the_saved_profiles(): void
    {
        Setting::put('social.instagram', 'https://www.instagram.com/showroom');

        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.settings.social_heading'))
            ->assertSee('name="social[instagram]"', false)
            ->assertSee('value="https://www.instagram.com/showroom"', false)
            ->assertSee(__('ui.admin.settings.social_preview'));
    }
}
