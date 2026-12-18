<?php

namespace App\Http\Requests\Concerns;

use App\Models\District;
use App\Models\Division;
use App\Models\Union;
use App\Models\Upazila;
use Illuminate\Validation\Validator;

trait ValidatesLocationHierarchy
{
    /**
     * The location fields that make up the full cascading hierarchy.
     *
     * @var array<int, string>
     */
    protected array $locationFields = [
        'division_id',
        'district_id',
        'upazila_id',
        'union_id',
        'village',
    ];

    /**
     * Determine whether any location field was submitted.
     *
     * @param  array<string, mixed>  $data
     */
    protected function hasLocationInput(array $data): bool
    {
        foreach ($this->locationFields as $field) {
            if (array_key_exists($field, $data) && filled($data[$field])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Require the complete hierarchy and verify every parent/child relationship.
     *
     * @param  array<string, mixed>  $data
     */
    protected function validateCompleteLocation(Validator $validator, array $data): void
    {
        foreach ($this->locationFields as $field) {
            if (blank($data[$field] ?? null)) {
                $validator->errors()->add($field, 'The full location hierarchy is required.');
            }
        }

        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $divisionId = (int) $data['division_id'];
        $districtId = (int) $data['district_id'];
        $upazilaId = (int) $data['upazila_id'];
        $unionId = (int) $data['union_id'];

        if (! Division::whereKey($divisionId)->exists()) {
            $validator->errors()->add('division_id', 'The selected division is invalid.');

            return;
        }

        if (! District::whereKey($districtId)->where('division_id', $divisionId)->exists()) {
            $validator->errors()->add('district_id', 'The selected district does not belong to the selected division.');

            return;
        }

        if (! Upazila::whereKey($upazilaId)->where('district_id', $districtId)->exists()) {
            $validator->errors()->add('upazila_id', 'The selected upazila does not belong to the selected district.');

            return;
        }

        if (! Union::whereKey($unionId)->where('upazila_id', $upazilaId)->exists()) {
            $validator->errors()->add('union_id', 'The selected union does not belong to the selected upazila.');
        }
    }
}
