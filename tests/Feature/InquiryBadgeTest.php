<?php

namespace Tests\Feature;

use App\Models\AuditLog;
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
            ->get(route('admin.dashboard', ['locale' => 'he']));

        $response->assertOk();
        $response->assertSee('class="nav-badge"', false);
        $response->assertSee('aria-label="'.__('ui.admin.bookings.unanswered_badge', ['count' => 2], 'he').'"', false);
    }

    public function test_sidebar_badge_is_hidden_when_every_inquiry_is_answered(): void
    {
        $this->inquiry('replied', 'Answered Lead');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard', ['locale' => 'he']));

        $response->assertOk();
        $response->assertDontSee('nav-badge', false);
    }

    public function test_marking_an_inquiry_as_replied_clears_it_from_the_count(): void
    {
        $inquiry = $this->inquiry('new', 'New Lead');

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.inquiries.update'), [
                'statuses' => [$inquiry->id => 'replied'],
            ])
            ->assertRedirect();

        $this->assertSame(0, Inquiry::unanswered()->count());
    }

    public function test_one_save_updates_every_inquiry_at_once(): void
    {
        $first = $this->inquiry('new', 'First Lead');
        $second = $this->inquiry('read', 'Second Lead');
        $third = $this->inquiry('new', 'Third Lead');

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.inquiries.update'), [
                'statuses' => [
                    $first->id => 'replied',
                    $second->id => 'replied',
                    $third->id => 'read',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('replied', $first->fresh()->status);
        $this->assertSame('replied', $second->fresh()->status);
        $this->assertSame('read', $third->fresh()->status);
        $this->assertSame(1, Inquiry::unanswered()->count());
        $this->assertSame(3, AuditLog::where('table_name', 'inquiries')->where('action', 'UPDATE')->count());
    }

    public function test_statuses_must_be_valid(): void
    {
        $inquiry = $this->inquiry('new', 'New Lead');

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.inquiries.update'), [
                'statuses' => [$inquiry->id => 'archived'],
            ])
            ->assertSessionHasErrors('statuses.'.$inquiry->id);

        $this->assertSame('new', $inquiry->fresh()->status);
    }

    public function test_bookings_page_has_a_single_save_button(): void
    {
        $this->inquiry('new', 'New Lead');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.bookings.index', ['locale' => 'he']));

        $response->assertOk();
        $response->assertSee(__('ui.admin.bookings.save_all', [], 'he'));
        $response->assertSee('statuses[', false);

        $html = $response->getContent();
        $form = substr($html, (int) strpos($html, 'id="inquiries-form"'));
        $form = substr($form, 0, (int) strpos($form, '</form>'));

        $this->assertSame(1, substr_count($form, 'type="submit"'));
    }
}
