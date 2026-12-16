<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSessionExpiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_login_form_redirects_back_with_a_localized_message(): void
    {
        $this->app['env'] = 'production';
        Setting::put('setup.completed_at', now()->toDateTimeString());

        $this->withSession(['_token' => 'expected-token'])
            ->post('/login', [
                '_token' => 'expired-token',
                'email' => 'admin@example.com',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('ui.flash.session_expired', [], 'he'));
    }
}
