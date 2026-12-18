<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendPasswordResetRequest;
use App\Models\User;
use App\OtpPurpose;
use App\Services\PhoneOtpService;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PhoneOtpService $phoneOtp) {}

    /**
     * Send a password reset code to the phone number of an existing account.
     */
    public function send(SendPasswordResetRequest $request): JsonResponse
    {
        $user = $this->findByPhone($request->validated('phone'));

        if ($user === null) {
            throw ValidationException::withMessages([
                'phone' => 'No account was found for this phone number.',
            ]);
        }

        return response()->json([
            'data' => [
                'phone' => $user->phone,
                ...$this->phoneOtp->send($user, OtpPurpose::PasswordReset),
            ],
        ]);
    }

    /**
     * Replace the account password after verifying the OTP sent to its phone.
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $this->findByPhone($validated['phone']);

        if ($user === null) {
            throw ValidationException::withMessages([
                'phone' => 'No account was found for this phone number.',
            ]);
        }

        $this->phoneOtp->verify($user->phone, $validated['otp'], OtpPurpose::PasswordReset);

        $user->forceFill([
            'password' => $validated['password'],
            'phone_verified_at' => $user->phone_verified_at ?? now(),
        ])->save();

        // Reset codes prove ownership of the phone, so old sessions are revoked.
        $user->tokens()->delete();

        return response()->json([
            'data' => [
                'phone' => $user->phone,
                'reset' => true,
            ],
        ]);
    }

    private function findByPhone(string $phone): ?User
    {
        return User::query()->whereIn('phone', PhoneNumber::variants($phone))->first();
    }
}
