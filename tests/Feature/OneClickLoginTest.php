<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OneClickLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_exposes_one_click_login_flag(): void
    {
        config(['auth.one_click_login' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('oneClickLoginEnabled', true)
            );

        config(['auth.one_click_login' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('oneClickLoginEnabled', false)
            );
    }

    public function test_one_click_user_login_authenticates_regular_user_and_blocks_admin_route(): void
    {
        config(['auth.one_click_login' => true]);

        $this->post('/login/quick', ['role' => 'user'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $this->assertFalse($user->isAdmin());
        $this->assertTrue($user->hasRole('user'));
        $this->assertNotNull($user->email_verified_at);

        $this->get('/admin')->assertForbidden();
    }

    public function test_one_click_admin_login_authenticates_admin_and_allows_admin_route(): void
    {
        config(['auth.one_click_login' => true]);

        $this->post('/login/quick', ['role' => 'admin'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertNotNull($admin->email_verified_at);

        $this->get('/admin')->assertOk();
    }

    public function test_one_click_login_validates_role(): void
    {
        config(['auth.one_click_login' => true]);

        $this->post('/login/quick', ['role' => 'superadmin'])
            ->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_one_click_login_is_forbidden_when_disabled(): void
    {
        config(['auth.one_click_login' => false]);

        $this->post('/login/quick', ['role' => 'admin'])
            ->assertForbidden();

        $this->assertGuest();
    }
}
