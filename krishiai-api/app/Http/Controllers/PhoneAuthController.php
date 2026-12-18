<?php

namespace App\Http\Controllers;

use App\Exceptions\SmsDeliveryException;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\PreferredLanguage;
use App\Services\PhoneOtpService;
use App\Support\PhoneNumber;
use App\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PhoneAuthController extends Controller
{
    public function __construct(private readonly PhoneOtpService $phoneOtp) {}

    /**
     * Register a phone-first account and send its verification code.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => UserRole::User,
            'preferred_language' => PreferredLanguage::Bn,
        ]);

        try {
            $otp = $this->phoneOtp->send($user);
        } catch (SmsDeliveryException $exception) {
            $user->delete();

            throw $exception;
        }

        return response()->json([
            'data' => [
                'phone' => $user->phone,
                'requires_verification' => true,
                ...$otp,
            ],
        ], 201);
    }

    /**
     * Sign in with phone number and password, or request OTP verification
     * when the phone number has not been verified yet.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $this->findByPhone($validated['phone']);

        if ($user === null || blank($user->password) || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'phone' => 'The phone number or password is incorrect.',
            ]);
        }

        if ($user->phone_verified_at === null) {
            return response()->json([
                'data' => [
                    'phone' => $user->phone,
                    'requires_verification' => true,
                    ...$this->phoneOtp->send($user),
                ],
            ]);
        }

        return $this->tokenResponse($user, 'phone-login');
    }

    /**
     * Send or resend a verification code for an unverified account.
     */
    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        $user = $this->findByPhone($request->validated('phone'));

        if ($user === null) {
            throw ValidationException::withMessages([
                'phone' => 'No account was found for this phone number.',
            ]);
        }

        if ($user->phone_verified_at !== null) {
            return response()->json([
                'data' => [
                    'phone' => $user->phone,
                    'already_verified' => true,
                ],
            ]);
        }

        return response()->json([
            'data' => [
                'phone' => $user->phone,
                ...$this->phoneOtp->send($user),
            ],
        ]);
    }

    /**
     * Verify the phone number with its OTP and issue a Sanctum token.
     */
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $this->findByPhone($validated['phone']);

        if ($user === null) {
            throw ValidationException::withMessages([
                'phone' => 'No account was found for this phone number.',
            ]);
        }

        if ($user->phone_verified_at !== null) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number is already verified. Please sign in with your password.',
            ]);
        }

        $this->phoneOtp->verify($user->phone, $validated['otp']);

        $user->forceFill(['phone_verified_at' => now()])->save();

        return $this->tokenResponse($user, 'phone-login');
    }

    private function findByPhone(string $phone): ?User
    {
        return User::query()->whereIn('phone', PhoneNumber::variants($phone))->first();
    }

    private function tokenResponse(User $user, string $tokenName): JsonResponse
    {
        return response()->json([
            'data' => [
                'token' => $user->createToken($tokenName)->plainTextToken,
                'token_type' => 'Bearer',
                'user' => new UserResource($user->loadLocation()),
            ],
        ]);
    }
}
