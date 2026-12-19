<?php

namespace App\Http\Requests\Admin;

use App\MedicineCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineRequest extends FormRequest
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
            'brand_name' => ['required', 'string', 'max:255'],
            'generic_name' => ['required', 'string', 'max:255'],
            'variety' => ['nullable', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'origin' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::enum(MedicineCategory::class)],
            'target_crops' => ['required', 'string', 'max:2000'],
            'target_diseases' => ['required', 'string', 'max:2000'],
            'dosage_bn' => ['required', 'string', 'max:2000'],
            'dosage_en' => ['required', 'string', 'max:2000'],
            'application_method_bn' => ['nullable', 'string', 'max:2000'],
            'application_method_en' => ['nullable', 'string', 'max:2000'],
            'features_bn' => ['nullable', 'string', 'max:5000'],
            'features_en' => ['nullable', 'string', 'max:5000'],
            'is_organic' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }
}
