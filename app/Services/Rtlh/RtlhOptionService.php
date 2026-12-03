<?php

namespace App\Services\Rtlh;

use App\Models\SetupRtlh;

class RtlhOptionService
{
    public const CATEGORY_PARENT_IDS = [
        'jenis_kelamin' => 4,
        'jenis_pekerjaan' => 5,
        'jml_penghasilan' => 6,
        'stts_tanah' => 7,
        'stts_rumah' => 8,
        'stts_tanah_lain' => 9,
        'stts_rumah_lain' => 10,
        'bukti_kepemilikan' => 11,
        'pondasi' => 12,
        'kondisi_kolom' => 13,
        'kondisi_konstruksi' => 14,
        'jendela' => 15,
        'ventilasi' => 16,
        'stts_wc' => 17,
        'jarak_air_tpa' => 18,
        'sumber_air_minum' => 19,
        'sumber_listrik' => 20,
        'material_atap' => 21,
        'kondisi_atap' => 22,
        'material_dinding' => 23,
        'kondisi_dinding' => 24,
        'material_lantai' => 25,
        'kondisi_lantai' => 26,
        'pendidikan' => 160,
        'kawasan_rumah' => 161,
        'jenis_kloset' => 2675,
        'jenis_tpa' => 2676,
        'kondisi_plafon' => 2677,
        'kondisi_balok' => 2678,
        'kondisi_sloof' => 2679,
        'fungsi_ruang' => 2752,
    ];

    /**
     * Return active dropdown options grouped by domain key.
     *
     * @return array<string, array<int, array{value: int, label: string}>>
     */
    public function getFormOptions(): array
    {
        $grouped = SetupRtlh::query()
            ->whereIn('parent_id', array_values(self::CATEGORY_PARENT_IDS))
            ->where('status', 1)
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name'])
            ->groupBy('parent_id');

        $options = [];

        foreach (self::CATEGORY_PARENT_IDS as $key => $parentId) {
            $options[$key] = ($grouped->get($parentId) ?? collect())
                ->map(static fn (SetupRtlh $item): array => [
                    'value' => (int) $item->id,
                    'label' => $item->name,
                ])
                ->values()
                ->all();
        }

        return $options;
    }

    /**
     * Return a lookup map of setup_rtlh id => name.
     *
     * @return array<int, string>
     */
    public function getLabelMap(): array
    {
        return SetupRtlh::query()->pluck('name', 'id')->all();
    }
}
