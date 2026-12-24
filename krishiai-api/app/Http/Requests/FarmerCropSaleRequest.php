<?php

namespace App\Http\Requests;

use App\CropSaleUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FarmerCropSaleRequest extends FormRequest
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
            'sale_date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'unit' => ['nullable', 'required_with:quantity', Rule::enum(CropSaleUnit::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
