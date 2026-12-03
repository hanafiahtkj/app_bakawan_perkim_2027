<?php

namespace App\Http\Requests\Rtlh;

use App\Models\Rtlh;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRtlhRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Rtlh::class) ?? false;
    }

    public function rules(): array
    {
        return self::stepRules('all', $this);
    }

    public function withValidator(Validator $validator): void
    {
        self::applyGeneralWilayahValidation($validator, $this, false);
    }

    public function messages(): array
    {
        return self::validationMessages(false);
    }

    /**
     * Aturan validasi per tahap formulir RTLH sebagai sumber kebenaran tunggal
     * antara validasi per-step (Lanjut) dan submit akhir.
     */
    public static function stepRules(string $step, Request $request, ?int $ignoreRtlhId = null): array
    {
        $nikUniqueRule = Rule::unique('rtlh', 'nik');
        if ($ignoreRtlhId !== null) {
            $nikUniqueRule = $nikUniqueRule->ignore($ignoreRtlhId);
        }

        $identitas = [
            'nik' => ['required', 'string', 'regex:/^[0-9]{16}$/', $nikUniqueRule],
            'no_kk' => ['nullable', 'string', 'regex:/^[0-9]{16}$/'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'id_kecamatan' => ['required', Rule::exists('indonesia_districts', 'id')->where('city_id', '6371')],
            'id_kelurahan' => ['required', Rule::exists('indonesia_villages', 'id')->where('district_id', $request->input('id_kecamatan'))],
            'alamat_lengkap' => ['required', 'string', 'max:255'],
            'tgl_lahir' => ['required', 'date'],
            'jenis_kelamin' => ['required', 'integer'],
            'jenis_pekerjaan' => ['required', 'integer'],
            'jml_penghasilan' => ['nullable', 'integer'],
            'pernah_dibantu' => ['required', 'integer', Rule::in([0, 1])],
            'bantuan_dari' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn (): bool => (int) $request->input('pernah_dibantu') === 1),
            ],
            'pendidikan' => ['required', 'integer'],
            'kawasan_rumah' => ['nullable', 'integer'],
            'is_old' => ['nullable', 'integer', Rule::in([0, 1])],
        ];

        $kondisi = [
            'jml_kk' => ['required', 'integer', 'min:1', 'max:99'],
            'jml_penghuni' => ['required', 'integer', 'min:1', 'max:99'],
            'panjang1' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'lebar1' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'stts_tanah' => ['nullable', 'integer'],
            'stts_rumah' => ['nullable', 'integer'],
            'stts_tanah_lain' => ['nullable', 'integer'],
            'stts_rumah_lain' => ['nullable', 'integer'],
            'bukti_kepemilikan' => ['nullable', 'array'],
            'bukti_kepemilikan.*' => ['integer'],
            'koordinat_rumah' => ['nullable', 'string', 'max:100', 'regex:/^-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?$/'],
            'foto_bangunan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];

        $kelayakan = [
            'pondasi' => ['nullable', 'integer'],
            'kondisi_kolom' => ['nullable', 'integer'],
            'kondisi_konstruksi' => ['nullable', 'integer'],
            'jendela' => ['nullable', 'integer'],
            'ventilasi' => ['nullable', 'integer'],
            'stts_wc' => ['nullable', 'integer'],
            'jarak_air_tpa' => ['nullable', 'integer'],
            'sumber_air_minum' => ['nullable', 'integer'],
            'sumber_listrik' => ['nullable', 'integer'],
            'panjang2' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'lebar2' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'material_atap' => ['nullable', 'integer'],
            'kondisi_atap' => ['nullable', 'integer'],
            'material_dinding' => ['nullable', 'integer'],
            'kondisi_dinding' => ['nullable', 'integer'],
            'material_lantai' => ['nullable', 'integer'],
            'kondisi_lantai' => ['nullable', 'integer'],
            'jenis_kloset' => ['nullable', 'integer'],
            'jenis_tpa' => ['nullable', 'integer'],
            'kondisi_plafon' => ['nullable', 'integer'],
            'kondisi_balok' => ['nullable', 'integer'],
            'kondisi_sloof' => ['nullable', 'integer'],
            'fungsi_ruang' => ['nullable', 'integer'],
        ];

        return match ($step) {
            'identitas' => $identitas,
            'kondisi' => $kondisi,
            'kelayakan' => $kelayakan,
            default => array_merge($identitas, $kondisi, $kelayakan),
        };
    }

    public static function applyGeneralWilayahValidation(Validator $validator, Request $request, bool $isUpdate = false): void
    {
        $validator->after(function (Validator $validator) use ($request, $isUpdate): void {
            $user = $request->user();
            if (! $user || ! $user->hasRole('General')) {
                return;
            }

            $actionVerb = $isUpdate ? 'mengubah' : 'menginput';

            if ($user->id_kelurahan && (string) $request->input('id_kelurahan') !== (string) $user->id_kelurahan) {
                $validator->errors()->add('id_kelurahan', "Akun operator kelurahan hanya dapat {$actionVerb} data untuk kelurahan wilayahnya sendiri.");
            } elseif (! $user->id_kelurahan && $user->id_kecamatan && (string) $request->input('id_kecamatan') !== (string) $user->id_kecamatan) {
                $validator->errors()->add('id_kecamatan', "Akun operator hanya dapat {$actionVerb} data untuk kecamatan wilayahnya sendiri.");
            }
        });
    }

    public static function validationMessages(bool $isUpdate = false): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => $isUpdate
                ? 'NIK sudah digunakan pada data RTLH lain.'
                : 'NIK sudah terdaftar pada data RTLH.',
            'no_kk.regex' => 'Nomor KK harus terdiri dari tepat 16 digit angka.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 255 karakter.',
            'id_kecamatan.required' => 'Kecamatan wajib dipilih.',
            'id_kecamatan.exists' => 'Kecamatan yang dipilih tidak valid.',
            'id_kelurahan.required' => 'Kelurahan wajib dipilih.',
            'id_kelurahan.exists' => 'Kelurahan tidak sesuai dengan kecamatan yang dipilih.',
            'alamat_lengkap.required' => 'Alamat lengkap wajib diisi.',
            'alamat_lengkap.max' => 'Alamat lengkap maksimal 255 karakter.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.date' => 'Format tanggal lahir tidak valid.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.integer' => 'Pilihan jenis kelamin tidak valid.',
            'jenis_pekerjaan.required' => 'Jenis pekerjaan wajib dipilih.',
            'jenis_pekerjaan.integer' => 'Pilihan jenis pekerjaan tidak valid.',
            'jml_penghasilan.integer' => 'Pilihan jumlah penghasilan tidak valid.',
            'pernah_dibantu.required' => 'Status bantuan sebelumnya wajib dipilih.',
            'pernah_dibantu.in' => 'Pilihan status bantuan sebelumnya tidak valid.',
            'bantuan_dari.required' => 'Sumber bantuan sebelumnya wajib diisi jika pernah dibantu.',
            'bantuan_dari.max' => 'Sumber bantuan sebelumnya maksimal 255 karakter.',
            'pendidikan.required' => 'Pendidikan terakhir wajib dipilih.',
            'pendidikan.integer' => 'Pilihan pendidikan terakhir tidak valid.',
            'kawasan_rumah.integer' => 'Pilihan kawasan rumah tidak valid.',
            'jml_kk.required' => 'Jumlah KK dalam rumah wajib diisi.',
            'jml_kk.integer' => 'Jumlah KK harus berupa angka.',
            'jml_kk.min' => 'Jumlah KK minimal 1.',
            'jml_kk.max' => 'Jumlah KK maksimal 99.',
            'jml_penghuni.required' => 'Jumlah penghuni wajib diisi.',
            'jml_penghuni.integer' => 'Jumlah penghuni harus berupa angka.',
            'jml_penghuni.min' => 'Jumlah penghuni minimal 1.',
            'jml_penghuni.max' => 'Jumlah penghuni maksimal 99.',
            'panjang1.integer' => 'Panjang rumah harus berupa angka.',
            'panjang1.min' => 'Panjang rumah minimal 0.',
            'panjang1.max' => 'Panjang rumah maksimal 9999.',
            'lebar1.integer' => 'Lebar rumah harus berupa angka.',
            'lebar1.min' => 'Lebar rumah minimal 0.',
            'lebar1.max' => 'Lebar rumah maksimal 9999.',
            'koordinat_rumah.regex' => 'Format koordinat harus berupa latitude,longitude (contoh: -3.3186,114.5944).',
            'koordinat_rumah.max' => 'Koordinat rumah maksimal 100 karakter.',
            'foto_bangunan.image' => 'Foto bangunan harus berupa file gambar.',
            'foto_bangunan.mimes' => 'Foto bangunan harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto_bangunan.max' => 'Ukuran foto bangunan maksimal 4 MB.',
            'panjang2.integer' => 'Panjang bangunan kelayakan harus berupa angka.',
            'panjang2.min' => 'Panjang bangunan kelayakan minimal 0.',
            'panjang2.max' => 'Panjang bangunan kelayakan maksimal 9999.',
            'lebar2.integer' => 'Lebar bangunan kelayakan harus berupa angka.',
            'lebar2.min' => 'Lebar bangunan kelayakan minimal 0.',
            'lebar2.max' => 'Lebar bangunan kelayakan maksimal 9999.',
        ];
    }
}
