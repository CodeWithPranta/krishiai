<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_returns_a_working_sanctum_token(): void
    {
        $response = $this->postJson('/api/auth/demo-login')
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.role', UserRole::User->value)
            ->assertJsonPath('data.user.phone_verified', true);

        $token = $response->json('data.token');

        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', config('app.demo_login_email'));
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_oauth_redirect_uses_the_socialite_driver(): void
    {
        Socialite::fake('google');

        $this->get('/api/auth/google/redirect')
            ->assertRedirect('https://socialite.fake/google/authorize');
    }

    public function test_oauth_callback_creates_a_user_and_redirects_with_a_token(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
            'avatar' => 'https://example.com/rahim.jpg',
        ]));

        $response = $this->get('/api/auth/google/callback');

        $response->assertRedirect();

        $location = $response->headers->get('Location');
        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

        $this->assertArrayHasKey('token', $query);

        $user = User::query()->where('email', 'rahim@example.com')->firstOrFail();

        $this->assertSame('google', $user->provider);
        $this->assertSame('google-123', $user->provider_id);
        $this->assertSame('Rahim Uddin', $user->name);

        $this->withHeader('Authorization', 'Bearer '.$query['token'])
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', 'rahim@example.com');
    }

    public function test_oauth_callback_links_an_existing_email_account(): void
    {
        $existing = User::factory()->create(['email' => 'existing@example.com']);

        Socialite::fake('facebook', SocialiteUser::fake([
            'id' => 'facebook-999',
            'name' => $existing->name,
            'email' => $existing->email,
        ]));

        $this->get('/api/auth/facebook/callback')->assertRedirect();

        $existing->refresh();

        $this->assertSame('facebook', $existing->provider);
        $this->assertSame('facebook-999', $existing->provider_id);
    }

    public function test_unauthenticated_browser_requests_receive_a_401_instead_of_a_login_redirect(): void
    {
        $this->post('/api/listings', [])->assertStatus(401);
    }

    public function test_unsupported_oauth_providers_are_rejected(): void
    {
        $this->get('/api/auth/twitter/redirect')->assertNotFound();
    }
}
