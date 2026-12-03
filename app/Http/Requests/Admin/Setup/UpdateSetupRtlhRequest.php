<?php

namespace App\Http\Requests\Admin\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSetupRtlhRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-setup') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'ref' => ['nullable', 'string', 'max:100'],
            'ref2' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'integer', Rule::in([0, 1])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama item setup RTLH wajib diisi.',
            'status.in' => 'Status hanya boleh aktif (1) atau nonaktif (0).',
        ];
    }
}
