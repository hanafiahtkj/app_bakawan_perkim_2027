<?php

namespace App\Http\Requests\Admin\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVillageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-setup') ?? false;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'regex:/^[0-9]{10}$/', Rule::unique('indonesia_villages', 'id')],
            'district_id' => ['required', 'string', Rule::exists('indonesia_districts', 'id')->where('city_id', '6371')],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'Kode wilayah kelurahan wajib diisi.',
            'id.regex' => 'Kode wilayah kelurahan harus terdiri dari tepat 10 digit angka.',
            'id.unique' => 'Kode wilayah kelurahan sudah terdaftar.',
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.exists' => 'Kecamatan Kota Banjarmasin tidak valid.',
            'name.required' => 'Nama kelurahan wajib diisi.',
        ];
    }
}
