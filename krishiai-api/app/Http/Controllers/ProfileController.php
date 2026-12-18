<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\SendPhoneChangeRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Requests\Profile\VerifyPhoneChangeRequest;
use App\Http\Resources\UserResource;
use App\Media;
use App\Models\User;
use App\OtpPurpose;
use App\Services\PhoneOtpService;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private readonly PhoneOtpService $phoneOtp) {}

    /**
     * Update the authenticated user's profile details and avatar.
     */
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $validated = $request->validated();

        $attributes = Arr::only($validated, [
            'name',
            'email',
            'preferred_language',
            'division_id',
            'district_id',
            'upazila_id',
            'union_id',
            'village',
        ]);

        foreach (['email', 'division_id', 'district_id', 'upazila_id', 'union_id', 'village'] as $nullable) {
            if (array_key_exists($nullable, $attributes) && blank($attributes[$nullable])) {
                $attributes[$nullable] = null;
            }
        }

        if ($request->hasFile('avatar')) {
            Media::delete($user->avatar);
            $attributes['avatar'] = Media::store($request->file('avatar'), 'avatars/'.$user->id);
        } elseif ($request->boolean('remove_avatar')) {
            Media::delete($user->avatar);
            $attributes['avatar'] = null;
        }

        $user->update($attributes);

        return new UserResource($user->refresh()->loadLocation());
    }

    /**
     * Send a verification code to a phone number the user wants to add.
     */
    public function sendPhoneOtp(SendPhoneChangeRequest $request): JsonResponse
    {
        $user = $request->user();
        $phone = $request->validated('phone');
        $otp = $this->phoneOtp->sendCode($phone, OtpPurpose::PhoneChange);

        $user->forceFill(['pending_phone' => $phone])->save();

        return response()->json([
            'data' => [
                'phone' => $phone,
                ...$otp,
            ],
        ]);
    }

    /**
     * Confirm the pending phone number with its OTP and mark it verified.
     */
    public function verifyPhone(VerifyPhoneChangeRequest $request): UserResource
    {
        $user = $request->user();
        $pending = $user->pending_phone;

        if (blank($pending)) {
            throw ValidationException::withMessages([
                'otp' => 'Request a code for a new phone number first.',
            ]);
        }

        $taken = User::query()
            ->whereIn('phone', PhoneNumber::variants($pending))
            ->whereKeyNot($user->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'phone' => 'This phone number is already linked to another account.',
            ]);
        }

        $this->phoneOtp->verify($pending, $request->validated('otp'), OtpPurpose::PhoneChange);

        $user->forceFill([
            'phone' => $pending,
            'pending_phone' => null,
            'phone_verified_at' => now(),
        ])->save();

        return new UserResource($user->refresh()->loadLocation());
    }

    /**
     * Abandon a pending phone number change.
     */
    public function cancelPendingPhone(Request $request): Response
    {
        $request->user()->forceFill(['pending_phone' => null])->save();

        return response()->noContent();
    }
}
