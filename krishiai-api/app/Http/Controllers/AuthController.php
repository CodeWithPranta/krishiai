<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\PreferredLanguage;
use App\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

class AuthController extends Controller
{
    /**
     * The OAuth providers supported by the application.
     *
     * @var array<int, string>
     */
    private const PROVIDERS = ['google', 'facebook'];

    /**
     * Redirect the user to the OAuth provider's consent screen.
     */
    public function redirect(string $provider): RedirectResponse
    {
        $this->ensureSupportedProvider($provider);

        return Socialite::driver($provider)->stateless()->redirect();
    }

    /**
     * Handle the OAuth provider callback and hand a Sanctum token to the SPA.
     */
    public function callback(string $provider): RedirectResponse
    {
        $this->ensureSupportedProvider($provider);

        /** @var SocialiteUser $socialUser */
        $socialUser = Socialite::driver($provider)->stateless()->user();

        $user = User::query()
            ->where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if ($user === null && filled($socialUser->getEmail())) {
            $user = User::query()->where('email', $socialUser->getEmail())->first();
        }

        $user ??= new User([
            'preferred_language' => PreferredLanguage::Bn,
            'role' => UserRole::User,
        ]);

        $user->forceFill([
            'name' => $socialUser->getName()
                ?: $socialUser->getNickname()
                ?: Str::before((string) $socialUser->getEmail(), '@')
                ?: 'KrishiAI User',
            'email' => $socialUser->getEmail(),
            'avatar' => $socialUser->getAvatar(),
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $token = $user->createToken('social-login')->plainTextToken;

        return redirect()->away(
            rtrim((string) config('app.frontend_url'), '/')
            .'/auth/callback?'.http_build_query(['token' => $token]),
        );
    }

    /**
     * Issue a token for the public demo account so reviewers can explore the app.
     */
    public function demoLogin(): JsonResponse
    {
        $user = User::firstOrCreate(
            ['email' => config('app.demo_login_email')],
            [
                'name' => 'Demo Farmer',
                'phone' => '01712345678',
                'phone_verified_at' => now(),
                'password' => Str::random(40),
                'role' => UserRole::User,
                'preferred_language' => PreferredLanguage::Bn,
                'email_verified_at' => now(),
            ],
        );

        if ($user->phone_verified_at === null) {
            $user->forceFill([
                'phone' => $user->phone ?: '01712345678',
                'phone_verified_at' => now(),
            ])->save();
        }

        abort_if($user->isAdmin(), 403, 'The demo account is not available.');

        $token = $user->createToken('demo-login')->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => new UserResource($user->loadLocation()),
            ],
        ]);
    }

    /**
     * Get the authenticated user.
     */
    public function user(Request $request): UserResource
    {
        return new UserResource($request->user()->loadLocation());
    }

    /**
     * Revoke the token used for the current request.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }

    /**
     * Abort when an unsupported OAuth provider is requested.
     */
    private function ensureSupportedProvider(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404, 'Unsupported authentication provider.');
    }
}
