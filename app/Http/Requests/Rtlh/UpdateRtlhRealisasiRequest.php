<?php

namespace App\Http\Requests\Rtlh;

use App\Models\Rtlh;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRtlhRealisasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rtlh = $this->route('rtlh');

        return $rtlh instanceof Rtlh && ($this->user()?->can('realize', $rtlh) ?? false);
    }

    public function rules(): array
    {
        return [
            'stts_realisasi' => ['nullable', 'integer', Rule::exists('stts_realisasi', 'id')],
        ];
    }
}
