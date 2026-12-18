<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use App\Rules\VerifiedContactPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMarketplaceListingRequest extends FormRequest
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
            'title_bn' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'category' => [
                'required',
                'string',
                Rule::exists('listing_categories', 'slug')->where('is_active', true),
            ],
            'description_bn' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'expected_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'unit' => ['required', Rule::in(['kg', 'piece', 'pair', 'liter', 'bundle'])],
            'is_negotiable' => ['sometimes', 'boolean'],
            'available_quantity' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'images' => ['sometimes', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'upazila_id' => ['required', 'integer', 'exists:upazilas,id'],
            'union_id' => ['required', 'integer', 'exists:unions,id'],
            'village' => ['required', 'string', 'max:100'],
            'contact_phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9][0-9\-\s]{6,19}$/',
                new VerifiedContactPhone($this->user()),
            ],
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
                $this->validateCompleteLocation($validator, $this->all());
            },
        ];
    }
}
