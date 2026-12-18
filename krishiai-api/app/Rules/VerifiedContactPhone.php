<?php

namespace App\Rules;

use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class VerifiedContactPhone implements ValidationRule
{
    public function __construct(private readonly ?User $user) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (
            $this->user === null
            || $this->user->phone_verified_at === null
            || blank($this->user->phone)
        ) {
            $fail('Verify your phone number in your profile before publishing a listing.');

            return;
        }

        if (
            ! is_string($value)
            || PhoneNumber::normalize($value) !== PhoneNumber::normalize((string) $this->user->phone)
        ) {
            $fail('Use your verified phone number as the contact number.');
        }
    }
}
