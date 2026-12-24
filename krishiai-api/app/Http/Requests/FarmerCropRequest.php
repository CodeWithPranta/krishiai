<?php

namespace App\Http\Requests;

use App\CropStatus;
use App\LandAreaUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FarmerCropRequest extends FormRequest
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
            'crop_name' => ['required', 'string', 'max:100'],
            'variety' => ['nullable', 'string', 'max:100'],
            'land_area' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'land_area_unit' => ['nullable', 'required_with:land_area', Rule::enum(LandAreaUnit::class)],
            'planting_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::enum(CropStatus::class)],
        ];
    }
}
