<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class FortifyAndSocialiteAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_fortify_registration_creates_user_with_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->isAdmin());
    }

    public function test_fortify_login_and_forgot_password_views_render_inertia_pages(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));

        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        $user = User::factory()->create([
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_socialite_redirect_returns_to_login_when_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->get('/auth/google/redirect')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Google login is not configured yet.');
    }

    public function test_socialite_callback_creates_user_assigns_role_and_logs_in(): void
    {
        config([
            'services.github.client_id' => 'test-client-id',
            'services.github.client_secret' => 'test-client-secret',
        ]);

        $abstractUser = (new SocialiteUser)->map([
            'id' => 'gh-12345',
            'nickname' => 'octocat',
            'name' => 'Octo Cat',
            'email' => 'octo@example.com',
            'avatar' => 'https://example.com/avatar.png',
        ]);

        Socialite::fake('github', $abstractUser);

        $this->get('/auth/github/callback')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'octo@example.com')->firstOrFail();
        $this->assertSame('github', $user->provider);
        $this->assertSame('gh-12345', $user->provider_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('user'));
    }
}
