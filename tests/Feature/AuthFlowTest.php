<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin')->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->get('/login')->assertRedirect('/admin');
        $this->get('/student-login')->assertInertia(fn (Assert $page) => $page->component('Auth/PortalLogin'));
    }

    public function test_guests_are_redirected_from_the_admin_panel(): void
    {
        foreach (['/dashboard', '/analytics', '/entries', '/notifications', '/profile'] as $url) {
            $this->get($url)->assertRedirect('/admin');
        }
    }

    public function test_user_can_log_in_and_see_the_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post('/admin', ['email' => $user->email, 'password' => 'secret-pass', 'remember' => true])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('stats', 8)
            ->has('attendanceChart.labels', 14)
            ->has('feesChart.labels', 6)
            ->where('auth.user.email', $user->email));
    }

    public function test_wrong_password_returns_validation_error(): void
    {
        $user = User::factory()->create();

        $this->from('/admin')->post('/admin', ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect('/admin')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post('/admin', ['email' => $user->email, 'password' => 'nope']);
        }

        $this->post('/admin', ['email' => $user->email, 'password' => 'nope'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', session('errors')->first('email'));
    }

    public function test_reset_link_is_sent_and_unknown_emails_get_the_same_answer(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $knownStatus = session('status');

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'ghost@example.com'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
        $this->assertNotNull($knownStatus);
        $this->assertSame($knownStatus, session('status'));
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'brand-new-pass-123',
                'password_confirmation' => 'brand-new-pass-123',
            ])->assertRedirect('/admin');

            return true;
        });

        $this->post('/admin', ['email' => $user->email, 'password' => 'brand-new-pass-123'])->assertRedirect('/dashboard');
    }

    public function test_staff_cannot_use_the_student_login_page(): void
    {
        $user = User::factory()->admin()->create(['password' => 'secret-pass']);

        $this->from('/student-login')->post('/student-login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect('/student-login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_students_sign_in_on_their_own_page_and_open_the_portal(): void
    {
        $user = User::factory()->student()->create(['password' => 'secret-pass']);

        $this->from('/admin')->post('/admin', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect('/admin')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/student-login', ['email' => $user->email, 'password' => 'secret-pass', 'remember' => true])
            ->assertRedirect('/portal');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/student-login');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_matching_login_page(): void
    {
        $this->get('/portal')->assertRedirect('/student-login');
        $this->get('/dashboard')->assertRedirect('/admin');
    }
}
