<?php

namespace App\Http\Requests\Admin\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVillageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-setup') ?? false;
    }

    public function rules(): array
    {
        return [
            'district_id' => ['required', 'string', Rule::exists('indonesia_districts', 'id')->where('city_id', '6371')],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.exists' => 'Kecamatan Kota Banjarmasin tidak valid.',
            'name.required' => 'Nama kelurahan wajib diisi.',
        ];
    }
}
