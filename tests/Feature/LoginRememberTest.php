<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginRememberTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Remember Admin',
            'email' => 'remember@example.com',
            'password' => 'Secret12345',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_login_page_has_a_checked_remember_me_option(): void
    {
        Setting::put('setup.completed_at', now()->toDateTimeString());

        $this->get(route('login').'?locale=he')
            ->assertOk()
            ->assertSee('name="remember"', false)
            ->assertSee(__('ui.auth.remember', [], 'he'))
            ->assertSee('checked', false);
    }

    public function test_login_sets_the_remember_cookie_when_checked(): void
    {
        Setting::put('setup.completed_at', now()->toDateTimeString());
        $admin = $this->admin();

        $response = $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'Secret12345',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $response->assertCookie(Auth::guard('web')->getRecallerName());
    }

    public function test_login_without_remember_does_not_set_the_remember_cookie(): void
    {
        Setting::put('setup.completed_at', now()->toDateTimeString());
        $admin = $this->admin();

        $response = $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'Secret12345',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }
}
