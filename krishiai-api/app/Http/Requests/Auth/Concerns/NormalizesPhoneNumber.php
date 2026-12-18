<?php

namespace App\Http\Requests\Auth\Concerns;

use App\Support\PhoneNumber;

trait NormalizesPhoneNumber
{
    /**
     * Normalize the submitted phone number before validating it.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
    }

    /**
     * Shared validation messages for normalized phone numbers.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number (for example 01712345678).',
        ];
    }
}
