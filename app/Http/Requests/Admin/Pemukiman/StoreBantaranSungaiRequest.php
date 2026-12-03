<?php

namespace App\Http\Requests\Admin\Pemukiman;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBantaranSungaiRequest extends FormRequest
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
            'jenis' => ['required', 'string', 'max:255'],
            'jenis_penanganan' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kecamatan.required' => 'Kecamatan wajib dipilih.',
            'id_kelurahan.required' => 'Kelurahan wajib dipilih.',
            'jenis.required' => 'Jenis / nama bantaran sungai wajib diisi.',
            'jenis_penanganan.required' => 'Jenis penanganan wajib diisi.',
        ];
    }
}
