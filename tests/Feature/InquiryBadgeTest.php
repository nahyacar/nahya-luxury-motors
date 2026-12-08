<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Badge Admin',
            'email' => 'badge@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function inquiry(string $status, string $name): Inquiry
    {
        return Inquiry::create([
            'name' => $name,
            'phone' => '0501234567',
            'message' => 'Any update?',
            'status' => $status,
        ]);
    }

    public function test_sidebar_badge_counts_only_unanswered_inquiries(): void
    {
        $this->inquiry('new', 'New Lead');
        $this->inquiry('read', 'Read Lead');
        $this->inquiry('replied', 'Answered Lead');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard', ['locale' => 'en']));

        $response->assertOk();
        $response->assertSee('class="nav-badge"', false);
        $response->assertSee('aria-label="2 unanswered inquiries"', false);
    }

    public function test_sidebar_badge_is_hidden_when_every_inquiry_is_answered(): void
    {
        $this->inquiry('replied', 'Answered Lead');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard', ['locale' => 'en']));

        $response->assertOk();
        $response->assertDontSee('nav-badge', false);
    }

    public function test_marking_an_inquiry_as_replied_clears_it_from_the_count(): void
    {
        $inquiry = $this->inquiry('new', 'New Lead');

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.inquiries.update', $inquiry), ['status' => 'replied'])
            ->assertRedirect();

        $this->assertSame(0, Inquiry::unanswered()->count());
    }
}
