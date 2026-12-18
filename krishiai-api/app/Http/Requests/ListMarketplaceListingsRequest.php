<?php

namespace App\Http\Requests;

use App\ListingStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListMarketplaceListingsRequest extends FormRequest
{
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
            'division_id' => ['sometimes', 'integer', 'exists:divisions,id'],
            'district_id' => ['sometimes', 'integer', 'exists:districts,id'],
            'upazila_id' => ['sometimes', 'integer', 'exists:upazilas,id'],
            'union_id' => ['sometimes', 'integer', 'exists:unions,id'],
            'village' => ['sometimes', 'string', 'max:100'],
            'category' => ['sometimes', 'string', Rule::exists('listing_categories', 'slug')],
            'status' => ['sometimes', Rule::enum(ListingStatus::class)],
            'search' => ['sometimes', 'string', 'max:100'],
            'featured' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
