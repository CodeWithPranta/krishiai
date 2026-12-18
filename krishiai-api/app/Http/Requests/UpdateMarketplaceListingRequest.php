<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesLocationHierarchy;
use App\ListingStatus;
use App\Rules\VerifiedContactPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMarketplaceListingRequest extends FormRequest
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
            'title_bn' => ['sometimes', 'required', 'string', 'max:200'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:200'],
            'category' => ['sometimes', 'required', 'string', Rule::exists('listing_categories', 'slug')],
            'description_bn' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'description_en' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'expected_price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'unit' => ['sometimes', 'required', Rule::in(['kg', 'piece', 'pair', 'liter', 'bundle'])],
            'is_negotiable' => ['sometimes', 'boolean'],
            'available_quantity' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'images' => ['sometimes', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'removed_images' => ['sometimes', 'array', 'max:6'],
            'removed_images.*' => ['string', 'max:255'],
            'division_id' => ['sometimes', 'required', 'integer', 'exists:divisions,id'],
            'district_id' => ['sometimes', 'required', 'integer', 'exists:districts,id'],
            'upazila_id' => ['sometimes', 'required', 'integer', 'exists:upazilas,id'],
            'union_id' => ['sometimes', 'required', 'integer', 'exists:unions,id'],
            'village' => ['sometimes', 'required', 'string', 'max:100'],
            'contact_phone' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9][0-9\-\s]{6,19}$/',
                new VerifiedContactPhone($this->user()),
            ],
            'status' => ['sometimes', 'required', Rule::enum(ListingStatus::class)],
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
