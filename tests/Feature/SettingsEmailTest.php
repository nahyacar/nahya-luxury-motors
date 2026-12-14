<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SettingsEmailTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Settings Admin',
            'email' => 'settings.admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_settings_page_shows_the_email_test_form(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.settings.index'));

        $response->assertOk();
        $response->assertSee(__('ui.admin.settings.test_email_heading'), false);
        $response->assertSee(route('admin.settings.test-email'), false);
    }

    public function test_test_email_is_blocked_while_mail_is_in_log_mode(): void
    {
        Mail::fake();
        config()->set('mail.default', 'log');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.test-email'), ['email' => 'owner@example.com'])
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.test_email_not_configured'));

        Mail::assertNothingSent();
    }

    public function test_test_email_is_sent_when_a_mailer_is_configured(): void
    {
        config()->set('mail.default', 'array');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.test-email'), ['email' => 'owner@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.test_email_sent', ['email' => 'owner@example.com']));

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();

        $this->assertCount(1, $messages);
        $this->assertSame('owner@example.com', $messages[0]->getOriginalMessage()->getTo()[0]->getAddress());
    }
}
