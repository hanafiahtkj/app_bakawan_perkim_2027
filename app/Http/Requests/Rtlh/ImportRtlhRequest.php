<?php

namespace App\Http\Requests\Rtlh;

use App\Models\Rtlh;
use Illuminate\Foundation\Http\FormRequest;

class ImportRtlhRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import', Rtlh::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File Excel (.xlsx) wajib dipilih.',
            'file.mimes' => 'Format file harus .xlsx.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
