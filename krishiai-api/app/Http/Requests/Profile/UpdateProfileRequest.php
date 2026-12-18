<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use App\PreferredLanguage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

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
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'preferred_language' => ['sometimes', Rule::enum(PreferredLanguage::class)],
            'avatar' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'division_id' => ['sometimes', 'nullable', 'integer', 'exists:divisions,id'],
            'district_id' => ['sometimes', 'nullable', 'integer', 'exists:districts,id'],
            'upazila_id' => ['sometimes', 'nullable', 'integer', 'exists:upazilas,id'],
            'union_id' => ['sometimes', 'nullable', 'integer', 'exists:unions,id'],
            'village' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Get the "after" validation callbacks.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->hasLocationInput($this->all())) {
                    $this->validateCompleteLocation($validator, $this->all());
                }
            },
        ];
    }
}
