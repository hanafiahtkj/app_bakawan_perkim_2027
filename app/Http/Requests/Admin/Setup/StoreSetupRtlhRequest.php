<?php

namespace App\Http\Requests\Admin\Setup;

use App\Models\SetupRtlh;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSetupRtlhRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-setup') ?? false;
    }

    public function rules(): array
    {
        return [
            'parent_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((int) $value !== 0 && ! SetupRtlh::whereKey($value)->exists()) {
                        $fail('Induk setup RTLH tidak ditemukan.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255'],
            'ref' => ['nullable', 'string', 'max:100'],
            'ref2' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'integer', Rule::in([0, 1])],
        ];
    }

    public function messages(): array
    {
        return [
            'parent_id.required' => 'Induk setup RTLH wajib diisi.',
            'name.required' => 'Nama item setup RTLH wajib diisi.',
            'status.in' => 'Status hanya boleh aktif (1) atau nonaktif (0).',
        ];
    }
}
