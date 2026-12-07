<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAdminWeb;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Main Admin',
            'email' => 'main@example.com',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Admin',
            'email' => 'new.admin@example.com',
            'phone' => '+972 50 123 4567',
            'role' => 'admin',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'is_active' => '1',
        ], $overrides);
    }

    private function staff(array $overrides = []): User
    {
        return $this->admin(array_merge([
            'name' => 'Showroom Staff',
            'email' => 'staff@example.com',
            'role' => 'staff',
        ], $overrides));
    }

    public function test_guests_cannot_open_the_admin_users_page(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_see_the_admin_users_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee(__('ui.admin.users.heading'))
            ->assertSee($admin->email);
    }

    public function test_admin_can_create_another_administrator(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload())
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'new.admin@example.com')->firstOrFail();

        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame('new.admin', $user->username);
        $this->assertTrue(Hash::check('Secret@123', $user->password));
    }

    public function test_admin_can_create_a_user_with_an_explicit_username(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload(['username' => 'FrontDesk']))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'new.admin@example.com',
            'username' => 'frontdesk',
        ]);
    }

    public function test_generated_username_avoids_collisions(): void
    {
        $this->admin(['email' => 'new.admin@other.com', 'username' => 'new.admin']);

        $this->actingAs($this->admin(['email' => 'actor@example.com']))
            ->post(route('admin.users.store'), $this->payload())
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'new.admin@example.com',
            'username' => 'new.admin2',
        ]);
    }

    public function test_username_must_be_unique_and_valid(): void
    {
        $this->admin(['username' => 'taken']);

        $this->actingAs($this->admin(['email' => 'actor@example.com']))
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload(['username' => 'taken']))
            ->assertSessionHasErrors('username');

        $this->actingAs($this->admin(['email' => 'actor2@example.com']))
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload([
                'email' => 'other.new@example.com',
                'username' => 'bad name',
            ]))
            ->assertSessionHasErrors('username');
    }

    public function test_email_must_be_unique(): void
    {
        $this->admin(['email' => 'new.admin@example.com']);

        $this->actingAs($this->admin(['email' => 'other@example.com']))
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload())
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('email');
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload([
                'password_confirmation' => 'Different@123',
            ]))
            ->assertSessionHasErrors('password');
    }

    public function test_admin_can_update_another_administrator(): void
    {
        $target = $this->admin(['name' => 'Old Name', 'email' => 'old@example.com']);
        $actor = $this->admin(['email' => 'actor@example.com']);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'phone' => '+972 52 000 0000',
                'role' => 'admin',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $target->refresh();

        $this->assertSame('Updated Name', $target->name);
        $this->assertSame('updated@example.com', $target->email);
        $this->assertTrue(Hash::check('password', $target->password));
    }

    public function test_admin_can_reset_another_administrator_password(): void
    {
        $target = $this->admin(['email' => 'old@example.com']);
        $actor = $this->admin(['email' => 'actor@example.com']);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'phone' => $target->phone,
                'role' => 'admin',
                'password' => 'NewSecret@123',
                'password_confirmation' => 'NewSecret@123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('NewSecret@123', $target->fresh()->password));
    }

    public function test_admin_cannot_suspend_their_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $admin))
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => 'admin',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.users.edit', $admin))
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_suspend_and_delete_another_administrator(): void
    {
        $actor = $this->admin(['email' => 'actor@example.com']);
        $target = $this->admin(['email' => 'target@example.com']);

        $this->actingAs($actor)
            ->patch(route('admin.users.toggle', $target))
            ->assertSessionHas('success');

        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($actor)
            ->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_last_active_administrator_cannot_be_suspended(): void
    {
        $target = $this->admin(['email' => 'target@example.com']);
        $inactiveActor = $this->admin(['email' => 'actor@example.com', 'is_active' => false]);

        $this->withoutMiddleware([EnsureAdminWeb::class, EnsureSuperAdmin::class])
            ->actingAs($inactiveActor)
            ->patch(route('admin.users.toggle', $target))
            ->assertSessionHas('error');

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_suspended_administrator_cannot_sign_in(): void
    {
        $admin = $this->admin(['email' => 'blocked@example.com', 'is_active' => false]);

        $this->from(route('login'))
            ->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_successful_login_records_the_last_login_time(): void
    {
        $admin = $this->admin(['email' => 'login@example.com']);
        $this->assertNull($admin->last_login_at);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_admin_can_sign_in_with_username(): void
    {
        $admin = $this->admin(['username' => 'mainadmin']);

        $this->post('/login', ['email' => 'mainadmin', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_username_sign_in_is_case_insensitive(): void
    {
        $admin = $this->admin(['username' => 'mainadmin']);

        $this->post('/login', ['email' => 'MAINADMIN', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_username_is_rejected(): void
    {
        $this->admin(['username' => 'mainadmin']);

        $this->from(route('login'))
            ->post('/login', ['email' => 'nobody', 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_update_their_own_profile(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.account.update'), [
                'name' => 'Updated Admin',
                'email' => 'updated.main@example.com',
                'phone' => '+972 54 111 2222',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success');

        $admin->refresh();

        $this->assertSame('Updated Admin', $admin->name);
        $this->assertSame('updated.main@example.com', $admin->email);
        $this->assertSame('054-111-2222', $admin->phone);
    }

    public function test_admin_can_change_their_own_username(): void
    {
        $admin = $this->admin(['username' => 'oldname']);

        $this->actingAs($admin)
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'username' => 'NewName',
                'phone' => $admin->phone,
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success');

        $this->assertSame('newname', $admin->fresh()->username);
    }

    public function test_changing_password_requires_the_current_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'current_password' => 'wrong-password',
                'password' => 'NewSecret@123',
                'password_confirmation' => 'NewSecret@123',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_admin_can_change_their_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'current_password' => 'password',
                'password' => 'NewSecret@123',
                'password_confirmation' => 'NewSecret@123',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewSecret@123', $admin->fresh()->password));
    }

    public function test_account_email_must_be_unique(): void
    {
        $this->admin(['email' => 'taken@example.com']);
        $admin = $this->admin(['email' => 'me@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => 'taken@example.com',
                'phone' => $admin->phone,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_create_a_staff_account(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->payload([
                'name' => 'Front Desk',
                'email' => 'front.desk@example.com',
                'role' => 'staff',
            ]))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'front.desk@example.com')->firstOrFail();

        $this->assertSame('staff', $user->role);
        $this->assertTrue($user->isStaff());
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_can_change_an_account_role(): void
    {
        $actor = $this->admin(['email' => 'actor@example.com']);
        $target = $this->staff(['email' => 'target@example.com']);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'phone' => $target->phone,
                'role' => 'admin',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertSame('admin', $target->fresh()->role);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'phone' => $target->phone,
                'role' => 'staff',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('staff', $target->fresh()->role);
    }

    public function test_last_active_administrator_cannot_be_demoted_to_staff(): void
    {
        $admin = $this->admin();
        $inactive = $this->admin(['email' => 'inactive@example.com', 'is_active' => false]);

        $this->withoutMiddleware([EnsureAdminWeb::class, EnsureSuperAdmin::class])
            ->actingAs($inactive)
            ->from(route('admin.users.edit', $admin))
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => 'staff',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_administrator_cannot_change_their_own_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $admin))
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => 'staff',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_can_suspend_a_staff_account_with_a_single_administrator(): void
    {
        $actor = $this->admin();
        $staff = $this->staff(['email' => 'front@example.com']);

        $this->actingAs($actor)
            ->patch(route('admin.users.toggle', $staff))
            ->assertSessionHas('success');

        $this->assertFalse($staff->fresh()->is_active);
        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_staff_can_open_the_operational_sections(): void
    {
        $staff = $this->staff();

        foreach (['admin.dashboard', 'admin.cars.index', 'admin.sales.index', 'admin.customers.index', 'admin.bookings.index', 'admin.reports.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertOk();
        }
    }

    public function test_staff_cannot_open_settings_or_user_management(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.settings.update'), [])->assertForbidden();
        $this->actingAs($staff)->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.users.store'), $this->payload())->assertForbidden();
    }

    public function test_staff_sidebar_hides_restricted_links(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.settings.index'), false)
            ->assertDontSee(route('admin.activity.index'), false)
            ->assertDontSee(route('admin.users.index'), false)
            ->assertSee(route('admin.account.edit'), false);
    }

    public function test_staff_can_sign_in_to_the_admin_panel(): void
    {
        $staff = $this->staff(['email' => 'staff.login@example.com']);

        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($staff);
    }

    public function test_staff_can_use_the_api_but_has_no_role_escalation(): void
    {
        $staff = $this->staff(['email' => 'api.staff@example.com']);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'staff');

        $this->assertTrue($staff->fresh()->isStaff());
        $this->assertSame('staff', $staff->fresh()->role);
    }
}
