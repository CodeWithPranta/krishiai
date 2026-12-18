<?php

namespace App\Services;

use App\Exceptions\SmsDeliveryException;
use App\Models\User;
use App\OtpPurpose;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PhoneOtpService
{
    public function __construct(private readonly BulkSmsDhakaService $sms) {}

    /**
     * Generate and deliver a fresh one-time code for the user's phone number.
     *
     * @return array{sent: bool, retry_after: int, expires_in: int, debug_code: string|null}
     */
    public function send(User $user, OtpPurpose $purpose = OtpPurpose::PhoneVerification): array
    {
        return $this->sendCode((string) $user->phone, $purpose);
    }

    /**
     * Generate and deliver a fresh one-time code for any phone number.
     *
     * @return array{sent: bool, retry_after: int, expires_in: int, debug_code: string|null}
     */
    public function sendCode(string $phone, OtpPurpose $purpose): array
    {
        $key = $this->cacheKey($phone, $purpose);
        $record = Cache::get($key);

        if (is_array($record)) {
            $remaining = (int) $record['sent_at'] + (int) config('otp.resend_seconds') - now()->timestamp;

            if ($remaining > 0) {
                return [
                    'sent' => false,
                    'retry_after' => $remaining,
                    'expires_in' => max(0, (int) $record['expires_at'] - now()->timestamp),
                    'debug_code' => null,
                ];
            }
        }

        $length = (int) config('otp.length');
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
        $expiresIn = (int) config('otp.ttl_minutes') * 60;
        $exposeDebugCode = ! app()->isProduction() && (bool) config('otp.expose_in_debug');

        Cache::put($key, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'sent_at' => now()->timestamp,
            'expires_at' => now()->timestamp + $expiresIn,
        ], now()->addSeconds($expiresIn + 60));

        $this->deliver($phone, $code, $purpose, $exposeDebugCode);

        return [
            'sent' => true,
            'retry_after' => (int) config('otp.resend_seconds'),
            'expires_in' => $expiresIn,
            'debug_code' => $exposeDebugCode ? $code : null,
        ];
    }

    /**
     * Validate a one-time code for the phone number and consume it on success.
     *
     * @throws ValidationException
     */
    public function verify(
        string $phone,
        string $code,
        OtpPurpose $purpose = OtpPurpose::PhoneVerification,
    ): void {
        $key = $this->cacheKey($phone, $purpose);
        $record = Cache::get($key);

        if (! is_array($record) || (int) $record['expires_at'] < now()->timestamp) {
            Cache::forget($key);

            throw ValidationException::withMessages([
                'otp' => 'The verification code has expired. Please request a new one.',
            ]);
        }

        if ((int) $record['attempts'] >= (int) config('otp.max_attempts')) {
            throw ValidationException::withMessages([
                'otp' => 'Too many incorrect attempts. Please request a new code.',
            ]);
        }

        if (! Hash::check($code, (string) $record['hash'])) {
            $record['attempts'] = (int) $record['attempts'] + 1;

            Cache::put(
                $key,
                $record,
                now()->addSeconds(max(1, (int) $record['expires_at'] - now()->timestamp + 60)),
            );

            throw ValidationException::withMessages([
                'otp' => 'The verification code is incorrect.',
            ]);
        }

        Cache::forget($key);
    }

    /**
     * Deliver the code by SMS, falling back to logs and debug output outside production.
     *
     * @throws SmsDeliveryException
     */
    private function deliver(string $phone, string $code, OtpPurpose $purpose, bool $exposeDebugCode): void
    {
        if (! $this->sms->isConfigured()) {
            if (app()->isProduction()) {
                Log::critical('BulkSMSDhaka is not configured; OTP delivery is unavailable.', [
                    'purpose' => $purpose->value,
                ]);

                throw new SmsDeliveryException('BulkSMSDhaka is not configured.');
            }

            Log::info('Phone verification code generated.', [
                'phone' => $phone,
                'purpose' => $purpose->value,
                'code' => $code,
            ]);

            return;
        }

        if ($this->sms->sendOtp($phone, $code, $purpose)) {
            return;
        }

        Log::error('OTP SMS could not be delivered.', [
            'phone' => $phone,
            'purpose' => $purpose->value,
        ]);

        if ($exposeDebugCode) {
            Log::info('Phone verification code generated (debug fallback).', [
                'phone' => $phone,
                'purpose' => $purpose->value,
                'code' => $code,
            ]);

            return;
        }

        Cache::forget($this->cacheKey($phone, $purpose));

        throw new SmsDeliveryException('BulkSMSDhaka did not accept the OTP message.');
    }

    private function cacheKey(?string $phone, OtpPurpose $purpose): string
    {
        return 'phone-otp:'.$purpose->value.':'.sha1((string) $phone);
    }
}
