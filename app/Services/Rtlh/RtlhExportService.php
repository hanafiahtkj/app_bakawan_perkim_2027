<?php

namespace App\Services\Rtlh;

use App\Models\RtlhBukti;
use App\Models\User;
use App\Services\Excel\SimpleXlsxService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RtlhExportService
{
    public function __construct(
        private readonly SimpleXlsxService $xlsxService,
        private readonly RtlhOptionService $optionService,
    ) {}

    public function buildFilteredQuery(User $user, array $filters = []): Builder
    {
        $query = DB::table('rtlh')
            ->leftJoin('rtlh_kondisi_rumah as kondisi', 'kondisi.id_rtlh', '=', 'rtlh.id')
            ->leftJoin('rtlh_kelayakan_rumah as kelayakan', 'kelayakan.id_rtlh', '=', 'rtlh.id')
            ->leftJoin('indonesia_districts as kec', 'kec.id', '=', 'rtlh.id_kecamatan')
            ->leftJoin('indonesia_villages as kel', 'kel.id', '=', 'rtlh.id_kelurahan')
            ->leftJoin('stts_verif', 'stts_verif.id', '=', 'rtlh.stts_verif')
            ->leftJoin('stts_realisasi', 'stts_realisasi.id', '=', 'rtlh.stts_realisasi')
            ->select([
                'rtlh.id',
                'rtlh.nik',
                'rtlh.no_kk',
                'rtlh.nama_lengkap',
                'rtlh.tgl_lahir',
                'rtlh.alamat_lengkap',
                'rtlh.jenis_kelamin',
                'rtlh.jenis_pekerjaan',
                'rtlh.pendidikan',
                'rtlh.jml_penghasilan',
                'rtlh.pernah_dibantu',
                'rtlh.bantuan_dari',
                'rtlh.kawasan_rumah',
                'rtlh.id_kecamatan',
                'rtlh.id_kelurahan',
                'kondisi.jml_kk',
                'kondisi.jml_penghuni',
                'kondisi.panjang as panjang1',
                'kondisi.lebar as lebar1',
                'kondisi.stts_tanah',
                'kondisi.stts_rumah',
                'kondisi.stts_tanah_lain',
                'kondisi.stts_rumah_lain',
                'kondisi.koordinat_rumah',
                'kelayakan.pondasi',
                'kelayakan.kondisi_kolom',
                'kelayakan.kondisi_konstruksi',
                'kelayakan.jendela',
                'kelayakan.ventilasi',
                'kelayakan.stts_wc',
                'kelayakan.jarak_air_tpa',
                'kelayakan.jenis_kloset',
                'kelayakan.jenis_tpa',
                'kelayakan.sumber_air_minum',
                'kelayakan.sumber_listrik',
                'kelayakan.panjang as panjang2',
                'kelayakan.lebar as lebar2',
                'kelayakan.material_atap',
                'kelayakan.kondisi_atap',
                'kelayakan.material_dinding',
                'kelayakan.kondisi_dinding',
                'kelayakan.material_lantai',
                'kelayakan.kondisi_lantai',
                'kelayakan.kondisi_plafon',
                'kelayakan.kondisi_balok',
                'kelayakan.kondisi_sloof',
                'kelayakan.fungsi_ruang',
                'kec.name as kecamatan',
                'kel.name as kelurahan',
                'kel.id as kode_wilayah',
                'stts_verif.name as ket_verif',
                'stts_realisasi.name as ket_realisasi',
            ]);

        if ($user->hasAnyRole(['General', 'Konsultan'])) {
            $query->where('rtlh.id_user', $user->id);
        } elseif (! $user->hasAnyRole(['Admin', 'superuser', 'TFL'])) {
            $query->whereRaw('1 = 0');
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery
                    ->where('rtlh.nik', 'like', "%{$search}%")
                    ->orWhere('rtlh.no_kk', 'like', "%{$search}%")
                    ->orWhere('rtlh.nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('rtlh.alamat_lengkap', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['id_kecamatan']) && is_numeric($filters['id_kecamatan'])) {
            $query->where('rtlh.id_kecamatan', (int) $filters['id_kecamatan']);
        }

        if (! empty($filters['id_kelurahan']) && is_numeric($filters['id_kelurahan'])) {
            $query->where('rtlh.id_kelurahan', (int) $filters['id_kelurahan']);
        }

        $verif = $filters['stts_verif'] ?? null;
        if ($verif === 'menunggu') {
            $query->whereNull('rtlh.stts_verif');
        } elseif ($verif !== null && $verif !== '' && $verif !== 'all' && is_numeric($verif)) {
            $query->where('rtlh.stts_verif', (int) $verif);
        }

        $realisasi = $filters['stts_realisasi'] ?? null;
        if ($realisasi === 'belum') {
            $query->whereNull('rtlh.stts_realisasi');
        } elseif ($realisasi !== null && $realisasi !== '' && $realisasi !== 'all' && is_numeric($realisasi)) {
            $query->where('rtlh.stts_realisasi', (int) $realisasi);
        }

        return $query->orderByDesc('rtlh.id');
    }

    public function exportXlsx(User $user, array $filters = []): BinaryFileResponse
    {
        $rows = $this->getDecodedRows($user, $filters);

        $headers = [
            'NIK / No. KTP',
            'No. KK',
            'Nama Lengkap',
            'Kecamatan',
            'Kelurahan',
            'Kode Wilayah',
            'Alamat Lengkap',
            'Tanggal Lahir',
            'Jenis Kelamin',
            'Jenis Pekerjaan',
            'Pendidikan Terakhir',
            'Jumlah Penghasilan',
            'Pernah Mendapat Bantuan Perumahan',
            'Jika Pernah Dapat Bantuan, Dari',
            'Jumlah KK dalam Rumah',
            'Jumlah Penghuni',
            'Dimensi Rumah (Kondisi)',
            'Luas Rumah Kondisi (m2)',
            'Status Kepemilikan Tanah',
            'Status Kepemilikan Rumah',
            'Aset Tanah di Tempat Lain',
            'Aset Rumah di Tempat Lain',
            'Bukti Kepemilikan',
            'Koordinat Rumah',
            'Pondasi',
            'Kondisi Kolom',
            'Kondisi Konstruksi Atap',
            'Jendela / Lubang Cahaya',
            'Ventilasi',
            'Kepemilikan Kamar Mandi dan WC',
            'Jarak Sumber Air Minum ke TPA Tinja',
            'Jenis Kloset',
            'Jenis TPA',
            'Sumber Air Minum',
            'Sumber Listrik',
            'Dimensi Rumah (Kelayakan)',
            'Luas Rumah Kelayakan (m2)',
            'Material Atap',
            'Kondisi Atap',
            'Material Dinding Terluas',
            'Kondisi Dinding',
            'Material Lantai Terluas',
            'Kondisi Lantai',
            'Kondisi Plafon',
            'Kondisi Balok',
            'Kondisi Sloof',
            'Kawasan Rumah',
            'Fungsi Ruang',
            'Status Verifikasi',
            'Status Realisasi',
        ];

        $excelRows = array_map(static function (array $row): array {
            return [
                (string) $row['nik'],
                (string) ($row['no_kk'] ?? ''),
                $row['nama_lengkap'],
                $row['kecamatan'],
                $row['kelurahan'],
                (string) $row['kode_wilayah'],
                $row['alamat_lengkap'],
                $row['tgl_lahir'],
                $row['jenis_kelamin'],
                $row['jenis_pekerjaan'],
                $row['pendidikan'],
                $row['jml_penghasilan'],
                $row['pernah_dibantu'],
                $row['bantuan_dari'],
                $row['jml_kk'],
                $row['jml_penghuni'],
                $row['dimensi_kondisi'],
                $row['luas1'],
                $row['stts_tanah'],
                $row['stts_rumah'],
                $row['stts_tanah_lain'],
                $row['stts_rumah_lain'],
                $row['bukti_kepemilikan'],
                $row['koordinat_rumah'],
                $row['pondasi'],
                $row['kondisi_kolom'],
                $row['kondisi_konstruksi'],
                $row['jendela'],
                $row['ventilasi'],
                $row['stts_wc'],
                $row['jarak_air_tpa'],
                $row['jenis_kloset'],
                $row['jenis_tpa'],
                $row['sumber_air_minum'],
                $row['sumber_listrik'],
                $row['dimensi_kelayakan'],
                $row['luas2'],
                $row['material_atap'],
                $row['kondisi_atap'],
                $row['material_dinding'],
                $row['kondisi_dinding'],
                $row['material_lantai'],
                $row['kondisi_lantai'],
                $row['kondisi_plafon'],
                $row['kondisi_balok'],
                $row['kondisi_sloof'],
                $row['kawasan_rumah'],
                $row['fungsi_ruang'],
                $row['ket_verif'],
                $row['ket_realisasi'],
            ];
        }, $rows);

        $tmpFile = tempnam(sys_get_temp_dir(), 'rtlh_export_');
        $xlsxPath = $tmpFile.'.xlsx';
        @unlink($tmpFile);

        $this->xlsxService->writeToFile($xlsxPath, $headers, $excelRows, 'Data RTLH');

        return response()
            ->download($xlsxPath, 'data_rtlh_'.now()->format('Ymd_His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function exportJson(User $user, array $filters = []): JsonResponse
    {
        return response()->json([
            'rtlh' => $this->getDecodedRows($user, $filters),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDecodedRows(User $user, array $filters): array
    {
        $records = $this->buildFilteredQuery($user, $filters)->get();
        if ($records->isEmpty()) {
            return [];
        }

        $labelMap = $this->optionService->getLabelMap();
        $rtlhIds = $records->pluck('id')->all();

        $buktiGrouped = RtlhBukti::query()
            ->whereIn('id_rtlh', $rtlhIds)
            ->get(['id_rtlh', 'id_setup_bukti'])
            ->groupBy('id_rtlh');

        $label = static fn (mixed $id): string => $id !== null && isset($labelMap[(int) $id])
            ? $labelMap[(int) $id]
            : '-';

        return $records->map(function (object $record) use ($label, $buktiGrouped): array {
            $panjang1 = (int) ($record->panjang1 ?? 0);
            $lebar1 = (int) ($record->lebar1 ?? 0);
            $panjang2 = (int) ($record->panjang2 ?? 0);
            $lebar2 = (int) ($record->lebar2 ?? 0);

            $buktiNames = ($buktiGrouped->get($record->id) ?? collect())
                ->map(static fn (RtlhBukti $item): string => $label($item->id_setup_bukti))
                ->filter(static fn (string $name): bool => $name !== '-')
                ->implode(', ');

            $tglLahir = $record->tgl_lahir
                ? Carbon::parse($record->tgl_lahir)->format('d-m-Y')
                : '-';

            return [
                'nik' => (string) $record->nik,
                'no_kk' => $record->no_kk ? (string) $record->no_kk : '',
                'nama_lengkap' => (string) $record->nama_lengkap,
                'kecamatan' => (string) ($record->kecamatan ?? '-'),
                'kelurahan' => (string) ($record->kelurahan ?? '-'),
                'kode_wilayah' => (string) ($record->kode_wilayah ?? $record->id_kelurahan ?? ''),
                'alamat_lengkap' => (string) $record->alamat_lengkap,
                'tgl_lahir' => $tglLahir,
                'jenis_kelamin' => $label($record->jenis_kelamin),
                'jenis_pekerjaan' => $label($record->jenis_pekerjaan),
                'pendidikan' => $label($record->pendidikan),
                'jml_penghasilan' => $label($record->jml_penghasilan),
                'pernah_dibantu' => (int) $record->pernah_dibantu === 1 ? 'Ya' : 'Tidak',
                'bantuan_dari' => (string) ($record->bantuan_dari ?: '-'),
                'jml_kk' => (int) ($record->jml_kk ?? 0),
                'jml_penghuni' => (int) ($record->jml_penghuni ?? 0),
                'dimensi_kondisi' => "{$panjang1} m x {$lebar1} m",
                'luas1' => $panjang1 * $lebar1,
                'stts_tanah' => $label($record->stts_tanah),
                'stts_rumah' => $label($record->stts_rumah),
                'stts_tanah_lain' => $label($record->stts_tanah_lain),
                'stts_rumah_lain' => $label($record->stts_rumah_lain),
                'bukti_kepemilikan' => $buktiNames !== '' ? $buktiNames : '-',
                'koordinat_rumah' => (string) ($record->koordinat_rumah ?? ''),
                'pondasi' => $label($record->pondasi),
                'kondisi_kolom' => $label($record->kondisi_kolom),
                'kondisi_konstruksi' => $label($record->kondisi_konstruksi),
                'jendela' => $label($record->jendela),
                'ventilasi' => $label($record->ventilasi),
                'stts_wc' => $label($record->stts_wc),
                'jarak_air_tpa' => $label($record->jarak_air_tpa),
                'jenis_kloset' => $label($record->jenis_kloset),
                'jenis_tpa' => $label($record->jenis_tpa),
                'sumber_air_minum' => $label($record->sumber_air_minum),
                'sumber_listrik' => $label($record->sumber_listrik),
                'dimensi_kelayakan' => "{$panjang2} m x {$lebar2} m",
                'luas2' => $panjang2 * $lebar2,
                'material_atap' => $label($record->material_atap),
                'kondisi_atap' => $label($record->kondisi_atap),
                'material_dinding' => $label($record->material_dinding),
                'kondisi_dinding' => $label($record->kondisi_dinding),
                'material_lantai' => $label($record->material_lantai),
                'kondisi_lantai' => $label($record->kondisi_lantai),
                'kondisi_plafon' => $label($record->kondisi_plafon),
                'kondisi_balok' => $label($record->kondisi_balok),
                'kondisi_sloof' => $label($record->kondisi_sloof),
                'kawasan_rumah' => $label($record->kawasan_rumah),
                'fungsi_ruang' => $label($record->fungsi_ruang),
                'ket_verif' => (string) ($record->ket_verif ?: 'Menunggu'),
                'ket_realisasi' => (string) ($record->ket_realisasi ?: 'Belum Direalisasi'),
            ];
        })->all();
    }
}
