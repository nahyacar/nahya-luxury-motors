<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryContactTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_request_an_optional_call_time(): void
    {
        $this->post(route('inquiries.store'), [
            'name' => 'Preferred Time Buyer',
            'phone' => '052-123-4567',
            'preferred_contact_time' => 'tomorrow',
            'message' => 'Please call me tomorrow.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('tomorrow', Inquiry::firstOrFail()->preferred_contact_time);
    }

    public function test_call_time_is_optional(): void
    {
        $this->post(route('inquiries.store'), [
            'name' => 'No Preference Buyer',
            'phone' => '052-123-4567',
            'message' => 'Call me whenever you can.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNull(Inquiry::firstOrFail()->preferred_contact_time);
    }

    public function test_call_time_must_be_a_known_option(): void
    {
        $this->post(route('inquiries.store'), [
            'name' => 'Invalid Time Buyer',
            'phone' => '052-123-4567',
            'preferred_contact_time' => 'midnight',
            'message' => 'Call me at midnight.',
        ])->assertSessionHasErrors('preferred_contact_time');

        $this->assertSame(0, Inquiry::count());
    }

    public function test_bookings_page_shows_the_requested_call_time(): void
    {
        $admin = User::factory()->create([
            'name' => 'Contact Admin',
            'email' => 'contact@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        Inquiry::create([
            'name' => 'Morning Buyer',
            'phone' => '0521234567',
            'preferred_contact_time' => 'morning',
            'message' => 'Please call me in the morning.',
            'status' => 'new',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['locale' => 'en']))
            ->assertOk()
            ->assertSee('Morning');
    }
}
