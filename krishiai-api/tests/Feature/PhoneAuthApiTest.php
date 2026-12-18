<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhoneAuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['otp.expose_in_debug' => true]);
        Cache::flush();
    }

    public function test_register_creates_an_unverified_user_and_sends_an_otp(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => '+880 1712-345678',
            'password' => 'season2026',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.requires_verification', true)
            ->assertJsonPath('data.sent', true);

        $this->assertArrayNotHasKey('token', $response->json('data'));
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $response->json('data.debug_code'));

        $user = User::query()->where('phone', '01712345678')->firstOrFail();

        $this->assertSame('Rahim Uddin', $user->name);
        $this->assertSame(UserRole::User, $user->role);
        $this->assertNull($user->phone_verified_at);
        $this->assertTrue(Hash::check('season2026', $user->password));
    }

    public function test_bangla_digits_are_converted_to_english_for_phone_auth(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'রহিম উদ্দিন',
            'phone' => '+৮৮০ ১৭১২-৩৪৫৬৭৮',
            'password' => 'season2026',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.sent', true);

        $this->assertDatabaseHas('users', ['phone' => '01712345678']);

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '০১৭১২৩৪৫৬৭৮',
            'otp' => (string) $response->json('data.debug_code'),
        ])->assertOk()
            ->assertJsonPath('data.user.phone', '01712345678');

        User::factory()->create([
            'phone' => '01812345678',
            'password' => 'season2026',
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/login', [
            'phone' => '০১৮১২৩৪৫৬৭৮',
            'password' => 'season2026',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.phone', '01812345678');

        $this->postJson('/api/auth/register', [
            'name' => 'রহিম উদ্দিন',
            'phone' => '০১২৩৪৫৬৭৮৯',
            'password' => 'season2026',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_verify_otp_marks_phone_verified_and_returns_a_working_token(): void
    {
        $code = $this->registerAndGetCode();

        $response = $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.phone', '01712345678');

        $this->assertNotNull(User::query()->where('phone', '01712345678')->value('phone_verified_at'));

        $this->withHeader('Authorization', 'Bearer '.$response->json('data.token'))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.phone', '01712345678');
    }

    public function test_verify_otp_rejects_an_already_verified_account(): void
    {
        $user = User::factory()->create([
            'phone' => '01712345678',
            'password' => 'season2026',
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => '123456',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_register_validates_phone_password_and_duplicate_numbers(): void
    {
        $payload = [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'password' => 'season2026',
        ];

        $this->postJson('/api/auth/register', [...$payload, 'phone' => '12345'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->postJson('/api/auth/register', [...$payload, 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->postJson('/api/auth/register', [...$payload, 'name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        User::factory()->create(['phone' => '+8801712345678']);

        $this->postJson('/api/auth/register', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_login_with_verified_phone_and_password_returns_a_token(): void
    {
        $user = User::factory()->create([
            'phone' => '01712345678',
            'password' => 'Pranta140248',
            'phone_verified_at' => now(),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'phone' => '+880 1712 345678',
            'password' => 'Pranta140248',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id);

        $this->withHeader('Authorization', 'Bearer '.$response->json('data.token'))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.phone', '01712345678');
    }

    public function test_login_rejects_wrong_or_missing_credentials(): void
    {
        User::factory()->create([
            'phone' => '01712345678',
            'password' => 'Pranta140248',
            'phone_verified_at' => now(),
        ]);
        User::factory()->create([
            'phone' => '01712345679',
            'password' => null,
            'provider' => 'google',
            'provider_id' => 'google-123',
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/login', [
            'phone' => '01712345678',
            'password' => 'wrong-password1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->postJson('/api/auth/login', [
            'phone' => '01700000000',
            'password' => 'Pranta140248',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->postJson('/api/auth/login', [
            'phone' => '01712345679',
            'password' => 'Pranta140248',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_login_with_unverified_phone_requires_otp_verification(): void
    {
        User::factory()->create([
            'phone' => '01712345678',
            'password' => 'Pranta140248',
            'phone_verified_at' => null,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'phone' => '01712345678',
            'password' => 'Pranta140248',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.requires_verification', true)
            ->assertJsonPath('data.sent', true);

        $this->assertArrayNotHasKey('token', $response->json('data'));

        $verified = $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $response->json('data.debug_code'),
        ]);

        $verified->assertOk();
        $this->assertArrayHasKey('token', $verified->json('data'));
    }

    public function test_verify_otp_rejects_a_wrong_code_and_locks_after_the_attempt_limit(): void
    {
        $code = $this->registerAndGetCode();
        $wrongCode = $code === '000000' ? '111111' : '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/otp/verify', [
                'phone' => '01712345678',
                'otp' => $wrongCode,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('otp');
        }

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $code,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('otp');

        $this->assertNull(User::query()->where('phone', '01712345678')->value('phone_verified_at'));
    }

    public function test_verify_otp_rejects_an_expired_code(): void
    {
        $code = $this->registerAndGetCode();

        $this->travel(11)->minutes();

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $code,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('otp');
    }

    public function test_verify_otp_rejects_unknown_phone_and_malformed_code(): void
    {
        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01700000000',
            'otp' => '123456',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->registerAndGetCode();

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => '12ab',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('otp');
    }

    public function test_otp_resend_respects_the_cooldown_and_sends_a_new_code_after_it(): void
    {
        $this->registerAndGetCode();

        $cooldown = $this->postJson('/api/auth/otp/send', ['phone' => '01712345678']);

        $cooldown->assertOk()
            ->assertJsonPath('data.sent', false);

        $this->assertGreaterThan(0, $cooldown->json('data.retry_after'));
        $this->assertNull($cooldown->json('data.debug_code'));

        $this->travel(61)->seconds();

        $resent = $this->postJson('/api/auth/otp/send', ['phone' => '01712345678']);

        $resent->assertOk()
            ->assertJsonPath('data.sent', true);

        $newCode = $resent->json('data.debug_code');

        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $newCode);

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $newCode,
        ])->assertOk();
    }

    public function test_send_otp_handles_unknown_and_already_verified_numbers(): void
    {
        $this->postJson('/api/auth/otp/send', ['phone' => '01700000000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        User::factory()->create([
            'phone' => '01712345678',
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/otp/send', ['phone' => '01712345678'])
            ->assertOk()
            ->assertJsonPath('data.already_verified', true);
    }

    public function test_debug_code_is_hidden_when_debug_exposure_is_disabled(): void
    {
        config(['otp.expose_in_debug' => false]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'password' => 'season2026',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sent', true);

        $this->assertNull($response->json('data.debug_code'));
    }

    private function registerAndGetCode(string $phone = '01712345678'): string
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => $phone,
            'password' => 'season2026',
        ])->assertCreated();

        return (string) $response->json('data.debug_code');
    }
}
