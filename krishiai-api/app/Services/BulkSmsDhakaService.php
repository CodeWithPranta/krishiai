<?php

namespace App\Services;

use App\OtpPurpose;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class BulkSmsDhakaService
{
    /**
     * Determine whether a BulkSMSDhaka API key is configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.bulksmsdhaka.api_key'));
    }

    /**
     * Send a one-time verification code to a Bangladeshi mobile number.
     */
    public function sendOtp(string $phone, string $code, OtpPurpose $purpose): bool
    {
        $apiKey = (string) config('services.bulksmsdhaka.api_key');

        if ($apiKey === '') {
            return false;
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout((int) config('services.bulksmsdhaka.timeout', 15))
                ->post((string) config('services.bulksmsdhaka.endpoint'), [
                    'apikey' => $apiKey,
                    'callerID' => (string) config('services.bulksmsdhaka.sender_id', '1234'),
                    'number' => PhoneNumber::normalize($phone),
                    'message' => $this->message($purpose, $code),
                ]);
        } catch (Throwable $exception) {
            Log::error('BulkSMSDhaka request failed.', [
                'phone' => $phone,
                'purpose' => $purpose->value,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        $payload = $response->json();
        $accepted = $response->successful()
            && is_array($payload)
            && filter_var($payload['Success'] ?? $payload['success'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $accepted) {
            Log::warning('BulkSMSDhaka rejected the OTP message.', [
                'phone' => $phone,
                'purpose' => $purpose->value,
                'status' => $response->status(),
                'response' => is_array($payload) ? $payload : $response->body(),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Build the SMS copy for the given OTP purpose.
     */
    private function message(OtpPurpose $purpose, string $code): string
    {
        $lead = match ($purpose) {
            OtpPurpose::PhoneVerification => 'Your KrishiAI verification code is',
            OtpPurpose::PasswordReset => 'Your KrishiAI password reset code is',
            OtpPurpose::PhoneChange => 'Your KrishiAI phone verification code is',
        };

        return sprintf(
            '%s %s. It expires in %d minutes. Do not share it.',
            $lead,
            $code,
            (int) config('otp.ttl_minutes'),
        );
    }
}
