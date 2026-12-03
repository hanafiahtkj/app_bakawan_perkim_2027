<?php

namespace App\Http\Requests\Admin\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSetupVerifFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-setup') ?? false;
    }

    public function rules(): array
    {
        return [
            'id_setup' => ['required', 'integer', Rule::exists('setup_verif', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(['file', 'radio', 'select', 'checkbox', 'text', 'textarea', 'number', 'date'])],
            'value' => ['nullable', 'string'],
            'status' => ['required', 'integer', Rule::in([0, 1])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'options' => [
                'nullable',
                'array',
                Rule::requiredIf(fn () => in_array($this->input('type'), ['radio', 'select', 'checkbox'], true)),
            ],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['required', 'string', 'max:255'],
            'options.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_setup.required' => 'Grup verifikasi wajib dipilih.',
            'id_setup.exists' => 'Grup verifikasi tidak ditemukan.',
            'name.required' => 'Nama field verifikasi wajib diisi.',
            'type.in' => 'Tipe input field tidak didukung.',
            'sort_order.required' => 'Urutan tampil wajib diisi.',
            'options.required' => 'Minimal satu opsi pilihan wajib diisi untuk tipe radio, select, atau checkbox.',
            'options.*.name.required' => 'Nama opsi pilihan wajib diisi.',
        ];
    }
}
