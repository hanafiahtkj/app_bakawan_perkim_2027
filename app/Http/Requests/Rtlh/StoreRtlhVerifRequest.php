<?php

namespace App\Http\Requests\Rtlh;

use App\Models\Rtlh;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreRtlhVerifRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rtlh = $this->route('rtlh');

        return $rtlh instanceof Rtlh && ($this->user()?->can('verify', $rtlh) ?? false);
    }

    public function rules(): array
    {
        /** @var Rtlh $rtlh */
        $rtlh = $this->route('rtlh');

        return self::stepRules('all', $this, $rtlh);
    }

    public function messages(): array
    {
        return self::validationMessages();
    }

    public static function stepRules(string $step, Request $request, Rtlh $rtlh): array
    {
        $uploads = [
            'uploads' => ['nullable', 'array'],
            'uploads.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ];

        $verifikasi = [
            'stts_verif' => ['required', 'integer', Rule::in([1, 2, 3])],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => in_array((int) $request->input('stts_verif'), [2, 3], true)),
            ],
            'custom_field' => ['nullable', 'array'],
        ];

        return match ($step) {
            'identitas', 'kondisi', 'kelayakan' => StoreRtlhRequest::stepRules($step, $request, $rtlh->id),
            'uploads' => $uploads,
            'verifikasi' => $verifikasi,
            default => array_merge(
                StoreRtlhRequest::stepRules('all', $request, $rtlh->id),
                $uploads,
                $verifikasi,
            ),
        };
    }

    public static function validationMessages(): array
    {
        return array_merge(
            StoreRtlhRequest::validationMessages(true),
            [
                'stts_verif.required' => 'Keputusan verifikasi wajib dipilih.',
                'stts_verif.in' => 'Status verifikasi harus Diterima, Ditolak, atau Perlu perbaikan.',
                'catatan.required' => 'Catatan wajib diisi apabila status Ditolak atau Perlu perbaikan.',
                'catatan.max' => 'Catatan maksimal 1000 karakter.',
                'uploads.*.file' => 'Lampiran verifikasi harus berupa berkas yang valid.',
                'uploads.*.mimes' => 'Lampiran verifikasi harus berupa gambar (JPG/PNG/WEBP) atau PDF.',
                'uploads.*.max' => 'Ukuran setiap lampiran verifikasi maksimal 4 MB.',
            ],
        );
    }
}
