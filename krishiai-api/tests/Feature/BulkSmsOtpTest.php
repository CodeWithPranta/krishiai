<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BulkSmsOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'otp.expose_in_debug' => false,
            'services.bulksmsdhaka.api_key' => 'test-api-key',
            'services.bulksmsdhaka.sender_id' => '1234',
            'services.bulksmsdhaka.endpoint' => 'https://bulksmsdhaka.net/api/otpsend',
        ]);
    }

    public function test_registration_sends_a_bulk_sms_dhaka_otp_that_verifies_the_account(): void
    {
        Http::fake([
            'bulksmsdhaka.net/api/otpsend' => Http::response($this->successfulResponse(), 200),
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => '+880 1712-345678',
            'password' => 'season2026',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.sent', true)
            ->assertJsonPath('data.debug_code', null);

        $code = $this->sentOtpCode('Your KrishiAI verification code is');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://bulksmsdhaka.net/api/otpsend'
                && $request['apikey'] === 'test-api-key'
                && $request['callerID'] === '1234'
                && $request['number'] === '01712345678';
        });

        $cooldown = $this->postJson('/api/auth/otp/send', ['phone' => '01712345678'])
            ->assertOk()
            ->assertJsonPath('data.sent', false);

        $this->assertGreaterThan(0, $cooldown->json('data.retry_after'));
        Http::assertSentCount(1);

        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $code,
        ])
            ->assertOk()
            ->assertJsonPath('data.user.phone_verified', true);
    }

    public function test_phone_change_otp_is_delivered_by_sms_and_verifies_the_new_number(): void
    {
        Http::fake([
            'bulksmsdhaka.net/api/otpsend' => Http::response($this->successfulResponse(), 200),
        ]);

        $user = User::factory()->create([
            'phone' => null,
            'phone_verified_at' => null,
            'provider' => 'google',
            'provider_id' => 'google-123',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/user/phone', ['phone' => '+880 1712-345678'])
            ->assertOk()
            ->assertJsonPath('data.sent', true)
            ->assertJsonPath('data.debug_code', null);

        $code = $this->sentOtpCode('Your KrishiAI phone verification code is');

        $this->postJson('/api/user/phone/verify', ['otp' => $code])
            ->assertOk()
            ->assertJsonPath('data.phone_verified', true);

        $this->assertNotNull($user->refresh()->phone_verified_at);
        Http::assertSentCount(1);
    }

    public function test_phone_change_accepts_bangla_digits_and_sends_english_number(): void
    {
        Http::fake([
            'bulksmsdhaka.net/api/otpsend' => Http::response($this->successfulResponse(), 200),
        ]);

        $user = User::factory()->create([
            'phone' => null,
            'phone_verified_at' => null,
            'provider' => 'google',
            'provider_id' => 'google-bangla-digits',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/user/phone', ['phone' => '০১৭১২৩৪৫৬৭৮'])
            ->assertOk()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.sent', true);

        $this->assertSame('01712345678', $user->refresh()->pending_phone);

        Http::assertSent(fn (ClientRequest $request): bool => $request['number'] === '01712345678');
    }

    public function test_password_reset_otp_is_delivered_by_sms(): void
    {
        Http::fake([
            'bulksmsdhaka.net/api/otpsend' => Http::response($this->successfulResponse(), 200),
        ]);

        $user = User::factory()->create([
            'phone' => '+8801712345678',
            'password' => 'oldpass123',
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/password/forgot', ['phone' => '01712345678'])
            ->assertOk()
            ->assertJsonPath('data.sent', true)
            ->assertJsonPath('data.debug_code', null);

        $code = $this->sentOtpCode('Your KrishiAI password reset code is');

        Http::assertSent(fn (ClientRequest $request): bool => $request['number'] === '01712345678');

        $this->postJson('/api/auth/password/reset', [
            'phone' => '01712345678',
            'otp' => $code,
            'password' => 'newpass456',
        ])
            ->assertOk()
            ->assertJsonPath('data.reset', true);

        Http::assertSentCount(1);
    }

    public function test_failed_sms_delivery_returns_an_error_and_allows_registering_again(): void
    {
        $attempt = 0;
        $successfulResponse = $this->successfulResponse();

        Http::fake(function () use (&$attempt, $successfulResponse) {
            $attempt++;

            if ($attempt === 1) {
                return Http::response([
                    'status' => '2001',
                    'success' => 'false',
                    'message' => 'Balance Insufficient!!',
                ], 200);
            }

            return Http::response($successfulResponse, 200);
        });

        $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'password' => 'season2026',
        ])
            ->assertStatus(503)
            ->assertJsonPath('message', 'We could not send the verification code by SMS. Please try again shortly.');

        $this->assertDatabaseMissing('users', ['phone' => '01712345678']);

        $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'password' => 'season2026',
        ])
            ->assertCreated()
            ->assertJsonPath('data.sent', true);

        Http::assertSentCount(2);
    }

    /**
     * Build a successful BulkSMSDhaka OTP response payload.
     *
     * @return array<string, mixed>
     */
    private function successfulResponse(): array
    {
        return [
            'message_id' => 32720,
            'Status' => '1000',
            'Success' => 'true',
            'Message' => 'Your sms request successful!!',
        ];
    }

    /**
     * Extract the six-digit code from the most recent OTP SMS request.
     */
    private function sentOtpCode(string $expectedPrefix): string
    {
        $code = null;

        Http::assertSent(function (ClientRequest $request) use ($expectedPrefix, &$code): bool {
            if ($request->url() !== 'https://bulksmsdhaka.net/api/otpsend') {
                return false;
            }

            $message = (string) ($request['message'] ?? '');

            if (! str_starts_with($message, $expectedPrefix)) {
                return false;
            }

            if (preg_match('/\b(\d{6})\b/', $message, $matches) !== 1) {
                return false;
            }

            $code = $matches[1];

            return true;
        });

        $this->assertIsString($code);

        return $code;
    }
}
