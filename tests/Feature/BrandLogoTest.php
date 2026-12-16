<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Logo Admin',
            'email' => 'logos@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function staff(): User
    {
        return User::factory()->create([
            'name' => 'Logo Staff',
            'email' => 'logos-staff@example.com',
            'password' => 'password',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    public function test_guests_cannot_change_the_site_logos(): void
    {
        $this->put(route('admin.settings.logos'), [])
            ->assertRedirect(route('login'));
    }

    public function test_staff_cannot_change_the_site_logos(): void
    {
        $this->actingAs($this->staff())
            ->put(route('admin.settings.logos'), [])
            ->assertForbidden();
    }

    public function test_admin_can_upload_a_new_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->put(route('admin.settings.logos'), [
                'brand' => [
                    'logo_dark' => UploadedFile::fake()->image('logo.png', 600, 200),
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('success');

        $path = Setting::get('brand.dark');

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString($path, brand_asset_url('dark'));

        $log = AuditLog::where('table_name', 'settings')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('UPDATE', $log->action);
        $this->assertSame('Logo Admin', $log->user_name);
        $this->assertSame($path, $log->new_values['logo_dark']);
    }

    public function test_admin_can_restore_the_default_logo(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('brand/custom-logo.png', 'image-bytes');
        Setting::put('brand.dark', 'brand/custom-logo.png');

        $this->actingAs($this->admin())
            ->put(route('admin.settings.logos'), [
                'brand' => [
                    'reset_logo_dark' => '1',
                ],
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertNull(Setting::get('brand.dark'));
        Storage::disk('public')->assertMissing('brand/custom-logo.png');
        $this->assertSame(asset('images/brand/nahya-lockup.png'), brand_asset_url('dark'));
    }

    public function test_uploaded_logos_are_used_across_the_site(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('brand/custom-logo.png', 'image-bytes');
        Setting::put('brand.light', 'brand/custom-logo.png');
        Setting::put('brand.favicon', 'brand/custom-logo.png');

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('brand/custom-logo.png', false);

        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.settings.logos_heading'));
    }

    public function test_logo_upload_must_be_a_supported_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->from(route('admin.settings.index'))
            ->put(route('admin.settings.logos'), [
                'brand' => [
                    'logo_dark' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
                ],
            ])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHasErrors('brand.logo_dark');

        $this->assertNull(Setting::get('brand.dark'));
    }

    public function test_the_bundled_gold_logo_is_the_default_everywhere(): void
    {
        $this->assertSame(asset('images/brand/nahya-lockup.png'), brand_asset_url('dark'));
        $this->assertSame(asset('images/brand/nahya-lockup-light.png'), brand_asset_url('light'));
        $this->assertSame(asset('images/brand/nahya-mark.png'), brand_asset_url('mark'));
        $this->assertSame(asset('favicon.png'), brand_asset_url('favicon'));

        $this->assertFileExists(public_path('images/brand/nahya-lockup.png'));
        $this->assertFileExists(public_path('images/brand/nahya-lockup-light.png'));
        $this->assertFileExists(public_path('images/brand/nahya-mark.png'));
        $this->assertFileExists(public_path('favicon.png'));

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('images/brand/nahya-lockup.png', false)
            ->assertSee('images/brand/nahya-lockup-light.png', false)
            ->assertSee('favicon.png', false);
    }

    public function test_the_login_page_does_not_prefill_a_username(): void
    {
        $this->admin();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('value="admin"', false)
            ->assertDontSee('admin@nahya.com')
            ->assertSee('name="email"', false);
    }
}
