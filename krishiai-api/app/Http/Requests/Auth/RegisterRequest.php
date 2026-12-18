<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Auth\Concerns\NormalizesPhoneNumber;
use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesPhoneNumber;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:'.PhoneNumber::VALIDATION_REGEX,
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (User::query()->whereIn('phone', PhoneNumber::variants((string) $value))->exists()) {
                        $fail('An account with this phone number already exists. Please sign in instead.');
                    }
                },
            ],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ];
    }
}
