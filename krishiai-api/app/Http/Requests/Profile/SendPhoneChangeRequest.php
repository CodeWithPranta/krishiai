<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Auth\Concerns\NormalizesPhoneNumber;
use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendPhoneChangeRequest extends FormRequest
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
            'phone' => [
                'required',
                'string',
                'regex:'.PhoneNumber::VALIDATION_REGEX,
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = $this->user();

                    $taken = User::query()
                        ->whereIn('phone', PhoneNumber::variants((string) $value))
                        ->when($user, fn ($query) => $query->whereKeyNot($user->id))
                        ->exists();

                    if ($taken) {
                        $fail('This phone number is already linked to another account.');

                        return;
                    }

                    if ($user && in_array($user->phone, PhoneNumber::variants((string) $value), true) && $user->phone_verified_at !== null) {
                        $fail('This is already your verified phone number.');
                    }
                },
            ],
        ];
    }
}
