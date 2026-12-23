<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rina Akter',
            'email' => 'rina@example.com',
            'role' => 'staff',
            'password' => 'Secret-pass-123',
            'password_confirmation' => 'Secret-pass-123',
        ], $overrides);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/staff')->assertRedirect('/admin');
        $this->post('/staff', $this->payload())->assertRedirect('/admin');
    }

    public function test_staff_cannot_manage_accounts_or_settings(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->get('/staff')->assertRedirect('/dashboard');
        $this->post('/staff', $this->payload())->assertRedirect('/dashboard');
        $this->get('/settings/general')->assertRedirect('/dashboard');
        $this->post('/settings/general', ['site_name' => 'Hacked', 'currency' => 'USD', 'theme' => 'dark'])->assertRedirect('/dashboard');

        $this->assertDatabaseMissing('users', ['email' => 'rina@example.com']);
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('auth.user.is_admin', false));
    }

    public function test_admin_sees_the_list(): void
    {
        User::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())->get('/staff')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Staff/Index')->has('users', 3)->where('counts.admin', 1)->where('counts.staff', 2));
    }

    public function test_admin_can_create_staff_and_admin_who_can_log_in(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/staff', $this->payload())->assertSessionHasNoErrors();
        $this->post('/staff', $this->payload(['name' => 'Boss', 'email' => 'boss@example.com', 'role' => 'admin']))->assertSessionHasNoErrors();

        $staff = User::where('email', 'rina@example.com')->first();
        $this->assertSame('staff', $staff->role);
        $this->assertTrue(Hash::check('Secret-pass-123', $staff->password));
        $this->assertTrue(User::where('email', 'boss@example.com')->first()->isAdmin());

        // The new staff member can sign in and reach the dashboard, but not the staff page.
        auth()->logout();
        $this->post('/login', ['email' => 'rina@example.com', 'password' => 'Secret-pass-123'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
        $this->get('/staff')->assertRedirect('/dashboard');
    }

    public function test_validation(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/staff', $this->payload(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
        $this->post('/staff', $this->payload(['role' => 'owner']))->assertSessionHasErrors('role');
        $this->post('/staff', $this->payload(['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/staff', $this->payload(['name' => '']))->assertSessionHasErrors('name');
    }

    public function test_update_keeps_password_when_blank_and_can_promote(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'old-password-1']);

        $this->put("/staff/{$staff->id}", ['name' => 'New Name', 'email' => $staff->email, 'role' => 'admin', 'password' => '', 'password_confirmation' => ''])
            ->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('New Name', $staff->name);
        $this->assertTrue($staff->isAdmin());
        $this->assertTrue(Hash::check('old-password-1', $staff->password));

        $this->put("/staff/{$staff->id}", ['name' => 'New Name', 'email' => $staff->email, 'role' => 'admin', 'password' => 'Another-pass-99', 'password_confirmation' => 'Another-pass-99']);
        $this->assertTrue(Hash::check('Another-pass-99', $staff->fresh()->password));
    }

    public function test_cannot_lock_yourself_out(): void
    {
        $me = User::factory()->admin()->create();
        $this->actingAs($me);

        // Cannot demote or delete yourself, even when other admins exist.
        $other = User::factory()->admin()->create();
        $this->put("/staff/{$me->id}", ['name' => $me->name, 'email' => $me->email, 'role' => 'staff'])->assertSessionHasErrors('role');
        $this->delete("/staff/{$me->id}")->assertSessionHas('error');
        $this->assertTrue($me->fresh()->isAdmin());

        // Can demote/delete another admin while one remains.
        $this->put("/staff/{$other->id}", ['name' => $other->name, 'email' => $other->email, 'role' => 'staff'])->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->isAdmin());
    }

    public function test_admin_can_delete_staff(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $staff = User::factory()->create();

        $this->delete("/staff/{$staff->id}")->assertSessionHas('success');
        $this->assertModelMissing($staff);
    }
}
