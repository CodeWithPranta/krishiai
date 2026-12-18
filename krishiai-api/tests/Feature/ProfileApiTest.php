<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['otp.expose_in_debug' => true]);
        Cache::flush();
    }

    public function test_user_can_update_profile_details_and_location(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'phone' => '01712345678',
            'phone_verified_at' => now(),
        ]);

        $location = $this->location();
        Sanctum::actingAs($user);

        $this->patchJson('/api/user', [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'preferred_language' => 'en',
            ...$location,
            'village' => 'Sreerampur',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.preferred_language', 'en')
            ->assertJsonPath('data.village', 'Sreerampur')
            ->assertJsonPath('data.location.division.id', $location['division_id'])
            ->assertJsonPath('data.location.union.id', $location['union_id']);

        $user->refresh();

        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame($location['union_id'], $user->union_id);

        $this->patchJson('/api/user', [
            'name' => 'New Name',
            'email' => '',
            'division_id' => null,
            'district_id' => null,
            'upazila_id' => null,
            'union_id' => null,
            'village' => '',
        ])->assertOk();

        $user->refresh();
        $this->assertNull($user->email);
        $this->assertNull($user->division_id);
        $this->assertNull($user->union_id);
        $this->assertNull($user->village);
    }

    public function test_profile_update_validates_email_location_and_required_fields(): void
    {
        $location = $this->location();
        $other = $this->location();

        $user = User::factory()->create(['email' => 'taken@example.com']);
        User::factory()->create(['email' => 'existing@example.com']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/user', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->patchJson('/api/user', [
            'name' => 'Rahim',
            'email' => 'existing@example.com',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->patchJson('/api/user', [
            'name' => 'Rahim',
            ...$location,
            'village' => 'Sreerampur',
            'district_id' => $other['district_id'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('district_id');

        $this->patchJson('/api/user', [
            'name' => 'Rahim',
            'division_id' => $location['division_id'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['district_id', 'upazila_id', 'union_id', 'village']);

        $this->patchJson('/api/user', [
            'name' => 'Rahim',
            'preferred_language' => 'fr',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('preferred_language');
    }

    public function test_user_can_upload_and_remove_avatar(): void
    {
        Storage::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $upload = $this->patch('/api/user', [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ], ['Accept' => 'application/json']);

        $upload->assertOk();
        $user->refresh();

        $this->assertNotNull($user->avatar);
        $firstAvatar = $user->avatar;
        Storage::disk(config('filesystems.default'))->assertExists($user->avatar);
        $this->assertNotNull($upload->json('data.avatar'));

        // Uploading a new avatar deletes the previous file from storage.
        $this->patch('/api/user', [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('avatar-2.jpg', 200, 200),
        ], ['Accept' => 'application/json'])->assertOk();

        $user->refresh();
        $secondAvatar = $user->avatar;

        $this->assertNotSame($firstAvatar, $secondAvatar);
        Storage::disk(config('filesystems.default'))->assertMissing($firstAvatar);
        Storage::disk(config('filesystems.default'))->assertExists($secondAvatar);

        $this->patchJson('/api/user', [
            'name' => $user->name,
            'remove_avatar' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.avatar', null);

        $this->assertNull($user->refresh()->avatar);
        Storage::disk(config('filesystems.default'))->assertMissing($secondAvatar);
    }

    public function test_social_user_can_add_and_verify_a_phone_number(): void
    {
        $user = User::factory()->create([
            'phone' => null,
            'phone_verified_at' => null,
            'provider' => 'google',
            'provider_id' => 'google-123',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.phone_verified', false);

        $sent = $this->postJson('/api/user/phone', ['phone' => '+880 1712-345678'])
            ->assertOk()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.sent', true);

        $code = (string) $sent->json('data.debug_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertSame('01712345678', $user->refresh()->pending_phone);
        $this->assertNull($user->phone);

        $wrong = $code === '000000' ? '111111' : '000000';

        $this->postJson('/api/user/phone/verify', ['otp' => $wrong])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');
        $this->assertNull($user->refresh()->phone_verified_at);

        $this->postJson('/api/user/phone/verify', ['otp' => $code])
            ->assertOk()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.phone_verified', true)
            ->assertJsonPath('data.pending_phone', null);

        $user->refresh();
        $this->assertSame('01712345678', $user->phone);
        $this->assertNull($user->pending_phone);
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_phone_change_rejects_a_number_belonging_to_another_account(): void
    {
        User::factory()->create(['phone' => '+8801812345678']);

        $user = User::factory()->create(['phone' => null, 'provider' => 'facebook']);
        Sanctum::actingAs($user);

        $this->postJson('/api/user/phone', ['phone' => '01812345678'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertNull($user->refresh()->pending_phone);
    }

    public function test_phone_change_rejects_already_verified_own_number(): void
    {
        $user = User::factory()->create([
            'phone' => '01712345678',
            'phone_verified_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/user/phone', ['phone' => '+8801712345678'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_phone_verification_requires_a_pending_number_and_can_be_cancelled(): void
    {
        $user = User::factory()->create(['phone' => null, 'provider' => 'google']);
        Sanctum::actingAs($user);

        $this->postJson('/api/user/phone/verify', ['otp' => '123456'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');

        $this->postJson('/api/user/phone', ['phone' => '01712345678'])->assertOk();
        $this->assertSame('01712345678', $user->refresh()->pending_phone);

        $this->deleteJson('/api/user/phone')->assertNoContent();
        $this->assertNull($user->refresh()->pending_phone);
    }

    public function test_profile_and_phone_endpoints_require_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->patchJson('/api/user', ['name' => 'Guest'])->assertUnauthorized();
        $this->postJson('/api/user/phone', ['phone' => '01712345678'])->assertUnauthorized();
        $this->postJson('/api/user/phone/verify', ['otp' => '123456'])->assertUnauthorized();
        $this->deleteJson('/api/user/phone')->assertUnauthorized();
    }

    public function test_password_reset_flow_can_be_completed_with_phone_otp(): void
    {
        $user = User::factory()->create([
            'phone' => '01712345678',
            'password' => 'oldpass123',
            'phone_verified_at' => null,
        ]);
        $user->createToken('existing');

        $sent = $this->postJson('/api/auth/password/forgot', ['phone' => '+880 1712-345678'])
            ->assertOk()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.sent', true);

        $code = (string) $sent->json('data.debug_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->postJson('/api/auth/password/reset', [
            'phone' => '01712345678',
            'otp' => $code === '000000' ? '111111' : '000000',
            'password' => 'newpass456',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');

        $this->assertTrue(Hash::check('oldpass123', $user->refresh()->password));

        $this->postJson('/api/auth/password/reset', [
            'phone' => '01712345678',
            'otp' => $code,
            'password' => 'newpass456',
        ])
            ->assertOk()
            ->assertJsonPath('data.reset', true);

        $user->refresh();
        $this->assertTrue(Hash::check('newpass456', $user->password));
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_password_reset_rejects_unknown_phone_weak_password_and_expired_code(): void
    {
        User::factory()->create([
            'phone' => '01712345678',
            'password' => 'oldpass123',
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/password/forgot', ['phone' => '01700000000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->postJson('/api/auth/password/forgot', ['phone' => '12345'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $sent = $this->postJson('/api/auth/password/forgot', ['phone' => '01712345678'])
            ->assertOk();

        $this->postJson('/api/auth/password/reset', [
            'phone' => '01712345678',
            'otp' => $sent->json('data.debug_code'),
            'password' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->travel(11)->minutes();

        $this->postJson('/api/auth/password/reset', [
            'phone' => '01712345678',
            'otp' => $sent->json('data.debug_code'),
            'password' => 'newpass456',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');
    }

    public function test_password_reset_codes_are_separate_from_registration_otps(): void
    {
        $registered = $this->postJson('/api/auth/register', [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'password' => 'season2026',
        ])->assertCreated();

        // A registration code cannot reset the password.
        $this->postJson('/api/auth/password/reset', [
            'phone' => '01712345678',
            'otp' => $registered->json('data.debug_code'),
            'password' => 'newpass456',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');

        $reset = $this->postJson('/api/auth/password/forgot', ['phone' => '01712345678'])
            ->assertOk();

        // A password reset code cannot verify the account either.
        $this->postJson('/api/auth/otp/verify', [
            'phone' => '01712345678',
            'otp' => $reset->json('data.debug_code'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');
    }

    /**
     * @return array{division_id: int, district_id: int, upazila_id: int, union_id: int}
     */
    private function location(): array
    {
        $division = Division::factory()->create();
        $district = District::factory()->create(['division_id' => $division->id]);
        $upazila = Upazila::factory()->create(['district_id' => $district->id]);
        $union = Union::factory()->create(['upazila_id' => $upazila->id]);

        return [
            'division_id' => $division->id,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'union_id' => $union->id,
        ];
    }
}
