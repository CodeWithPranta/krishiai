<?php

namespace App\Http\Requests;

use App\Models\ListingCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateListingCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize the stable category slug before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => strtolower(trim($this->input('slug')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('listingCategory');
        $categoryId = $category instanceof ListingCategory ? $category->id : $category;

        return [
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9]+(?:[_-][a-z0-9]+)*$/',
                Rule::unique('listing_categories', 'slug')->ignore($categoryId),
            ],
            'name_en' => ['sometimes', 'required', 'string', 'max:100'],
            'name_bn' => ['sometimes', 'required', 'string', 'max:100'],
            'emoji' => ['sometimes', 'nullable', 'string', 'max:16'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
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
                $category = $this->route('listingCategory');

                if (! $category instanceof ListingCategory || ! $this->filled('slug')) {
                    return;
                }

                if ($this->input('slug') !== $category->slug && $category->listings()->exists()) {
                    $validator->errors()->add(
                        'slug',
                        'The slug cannot be changed while listings use this category.',
                    );
                }
            },
        ];
    }
}
