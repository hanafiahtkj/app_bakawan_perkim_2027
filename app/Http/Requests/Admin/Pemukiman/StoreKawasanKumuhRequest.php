<?php

namespace App\Http\Requests\Admin\Pemukiman;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKawasanKumuhRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-pemukiman') ?? false;
    }

    public function rules(): array
    {
        return [
            'id_kecamatan' => ['required', 'string', Rule::exists('indonesia_districts', 'id')->where('city_id', '6371')],
            'id_kelurahan' => ['required', 'string', Rule::exists('indonesia_villages', 'id')->where('district_id', $this->input('id_kecamatan'))],
            'jml_rumah' => ['required', 'integer', 'min:0', 'max:999999'],
            'jml_kk' => ['required', 'integer', 'min:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kecamatan.required' => 'Kecamatan wajib dipilih.',
            'id_kelurahan.required' => 'Kelurahan wajib dipilih.',
            'jml_rumah.required' => 'Jumlah rumah wajib diisi.',
            'jml_kk.required' => 'Jumlah KK wajib diisi.',
        ];
    }
}
