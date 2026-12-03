<?php

namespace App\Http\Requests\Rtlh;

use App\Models\Rtlh;
use Illuminate\Foundation\Http\FormRequest;

class StoreRtlhCatatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rtlh = $this->route('rtlh');

        return $rtlh instanceof Rtlh && ($this->user()?->can('comment', $rtlh) ?? false);
    }

    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan tidak boleh kosong.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
