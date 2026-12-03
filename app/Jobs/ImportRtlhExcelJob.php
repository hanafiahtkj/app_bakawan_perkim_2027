<?php

namespace App\Jobs;

use App\Models\Rtlh;
use App\Models\RtlhBukti;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\SetupRtlh;
use App\Models\Village;
use App\Services\Excel\SimpleXlsxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportRtlhExcelJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public function __construct(
        public string $batchId,
        public string $relativePath,
        public int $userId,
    ) {}

    public static function cacheKey(string $batchId): string
    {
        return "rtlh_import:{$batchId}";
    }

    public function handle(SimpleXlsxService $xlsxService): void
    {
        $state = [
            'batch_id' => $this->batchId,
            'status' => 'processing',
            'processed' => 0,
            'imported' => 0,
            'skipped' => 0,
            'errors' => [],
            'started_at' => now()->toIso8601String(),
            'finished_at' => null,
        ];

        $this->saveState($state);

        $absolutePath = Storage::disk('local')->path($this->relativePath);

        try {
            $setupLookup = $this->buildSetupLookup();
            $fallbackId = SetupRtlh::whereKey(2654)->exists() ? 2654 : 0;
            $villageDistrictMap = Village::query()->pluck('district_id', 'id')->all();

            $existingNiks = Rtlh::query()
                ->pluck('nik')
                ->map(static fn (string $nik): string => trim($nik))
                ->flip()
                ->all();

            $rowIndex = 0;

            foreach ($xlsxService->readRows($absolutePath) as $row) {
                $rowIndex++;
                if ($rowIndex === 1) {
                    continue;
                }

                if ($row === []) {
                    continue;
                }

                $colNik = trim((string) ($row[4] ?? ''));
                $colKk = trim((string) ($row[3] ?? ''));
                $nik = $colNik !== '' ? $colNik : $colKk;

                if ($nik === '') {
                    continue;
                }

                $state['processed']++;

                if (isset($existingNiks[$nik])) {
                    $state['skipped']++;
                    if (count($state['errors']) < 50) {
                        $state['errors'][] = "Baris {$rowIndex}: NIK {$nik} sudah terdaftar, dilewati.";
                    }

                    continue;
                }

                $idKelurahanRaw = trim((string) ($row[0] ?? ''));
                $idKecamatan = isset($villageDistrictMap[$idKelurahanRaw])
                    ? (int) $villageDistrictMap[$idKelurahanRaw]
                    : 0;
                $idKelurahan = is_numeric($idKelurahanRaw) ? (int) $idKelurahanRaw : 0;

                $tglLahir = SimpleXlsxService::parseExcelDate($row[45] ?? null);

                [$panjang1, $lebar1] = $this->parseDimensions($row[34] ?? null);
                [$panjang2, $lebar2] = $this->parseDimensions($row[35] ?? null);

                $lat = trim((string) ($row[44] ?? ''));
                $lng = trim((string) ($row[43] ?? ''));
                $koordinat = ($lat !== '' && $lng !== '') ? "{$lat},{$lng}" : '';

                $bantuanDari = trim((string) ($row[48] ?? ''));
                $pernahDibantu = mb_strtolower(trim((string) ($row[17] ?? '')), 'UTF-8') === 'ya' ? 1 : 0;

                $buktiRaw = trim((string) ($row[49] ?? ''));
                $buktiIds = [];
                if ($buktiRaw !== '') {
                    foreach (explode(',', $buktiRaw) as $part) {
                        $resolved = $this->resolveOption($setupLookup, 11, $part, null);
                        if ($resolved !== null) {
                            $buktiIds[] = $resolved;
                        }
                    }
                }

                DB::transaction(function () use (
                    $row,
                    $nik,
                    $colKk,
                    $idKecamatan,
                    $idKelurahan,
                    $tglLahir,
                    $pernahDibantu,
                    $bantuanDari,
                    $setupLookup,
                    $fallbackId,
                    $panjang1,
                    $lebar1,
                    $panjang2,
                    $lebar2,
                    $koordinat,
                    $buktiIds
                ): void {
                    $rtlh = Rtlh::create([
                        'id_user' => $this->userId,
                        'nik' => $nik,
                        'no_kk' => $colKk !== '' ? $colKk : null,
                        'nama_lengkap' => trim((string) ($row[2] ?? '')) ?: 'Tanpa Nama',
                        'id_kecamatan' => $idKecamatan,
                        'id_kelurahan' => $idKelurahan,
                        'alamat_lengkap' => trim((string) ($row[6] ?? '')) ?: '-',
                        'tgl_lahir' => $tglLahir,
                        'jenis_kelamin' => $this->resolveOption($setupLookup, 4, $row[9] ?? null, $fallbackId),
                        'jenis_pekerjaan' => $this->resolveOption($setupLookup, 5, $row[10] ?? null, $fallbackId),
                        'jml_penghasilan' => $this->resolveOption($setupLookup, 6, $row[11] ?? null, $fallbackId),
                        'pernah_dibantu' => $pernahDibantu,
                        'bantuan_dari' => $bantuanDari !== '' ? $bantuanDari : '-',
                        'umur' => is_numeric($row[7] ?? null) ? (int) $row[7] : null,
                        'pendidikan' => $this->resolveOption($setupLookup, 160, $row[8] ?? null, $fallbackId),
                        'kawasan_rumah' => $this->resolveOption($setupLookup, 161, $row[18] ?? null, $fallbackId),
                        'is_old' => 0,
                        'stts_verif' => 1,
                    ]);

                    RtlhKondisiRumah::create([
                        'id_rtlh' => $rtlh->id,
                        'jml_kk' => max(1, (int) ($row[5] ?? 1)),
                        'jml_penghuni' => max(1, (int) ($row[36] ?? 1)),
                        'panjang' => $panjang1,
                        'lebar' => $lebar1,
                        'stts_tanah' => $this->resolveOption($setupLookup, 7, $row[14] ?? null, $fallbackId),
                        'stts_rumah' => $this->resolveOption($setupLookup, 8, $row[12] ?? null, $fallbackId),
                        'stts_tanah_lain' => $this->resolveOption($setupLookup, 9, $row[15] ?? null, $fallbackId),
                        'stts_rumah_lain' => $this->resolveOption($setupLookup, 10, $row[13] ?? null, $fallbackId),
                        'foto_bangunan' => '',
                        'koordinat_rumah' => $koordinat,
                    ]);

                    RtlhKelayakanRumah::create([
                        'id_rtlh' => $rtlh->id,
                        'pondasi' => $this->resolveOption($setupLookup, 12, $row[20] ?? null, $fallbackId),
                        'kondisi_kolom' => $this->resolveOption($setupLookup, 13, $row[21] ?? null, $fallbackId),
                        'kondisi_konstruksi' => $this->resolveOption($setupLookup, 14, $row[22] ?? null, $fallbackId),
                        'jendela' => $this->resolveOption($setupLookup, 15, $row[26] ?? null, $fallbackId),
                        'ventilasi' => $this->resolveOption($setupLookup, 16, $row[27] ?? null, $fallbackId),
                        'stts_wc' => $this->resolveOption($setupLookup, 17, $row[39] ?? null, $fallbackId),
                        'jarak_air_tpa' => $this->resolveOption($setupLookup, 18, $row[38] ?? null, $fallbackId),
                        'sumber_air_minum' => $this->resolveOption($setupLookup, 19, $row[37] ?? null, $fallbackId),
                        'sumber_listrik' => $this->resolveOption($setupLookup, 20, $row[16] ?? null, $fallbackId),
                        'panjang' => $panjang2,
                        'lebar' => $lebar2,
                        'material_atap' => $this->resolveOption($setupLookup, 21, $row[32] ?? null, $fallbackId),
                        'kondisi_atap' => $this->resolveOption($setupLookup, 22, $row[33] ?? null, $fallbackId),
                        'material_dinding' => $this->resolveOption($setupLookup, 23, $row[30] ?? null, $fallbackId),
                        'kondisi_dinding' => $this->resolveOption($setupLookup, 24, $row[31] ?? null, $fallbackId),
                        'material_lantai' => $this->resolveOption($setupLookup, 25, $row[28] ?? null, $fallbackId),
                        'kondisi_lantai' => $this->resolveOption($setupLookup, 26, $row[29] ?? null, $fallbackId),
                        'jenis_kloset' => $this->resolveOption($setupLookup, 2675, $row[40] ?? null, $fallbackId),
                        'jenis_tpa' => $this->resolveOption($setupLookup, 2676, $row[41] ?? null, $fallbackId),
                        'kondisi_plafon' => $this->resolveOption($setupLookup, 2677, $row[23] ?? null, $fallbackId),
                        'kondisi_balok' => $this->resolveOption($setupLookup, 2678, $row[24] ?? null, $fallbackId),
                        'kondisi_sloof' => $this->resolveOption($setupLookup, 2679, $row[25] ?? null, $fallbackId),
                        'fungsi_ruang' => $this->resolveOption($setupLookup, 2752, $row[19] ?? null, $fallbackId),
                    ]);

                    foreach (array_unique($buktiIds) as $buktiId) {
                        RtlhBukti::create([
                            'id_rtlh' => $rtlh->id,
                            'id_setup_bukti' => $buktiId,
                        ]);
                    }
                });

                $existingNiks[$nik] = true;
                $state['imported']++;
            }

            $state['status'] = 'completed';
            $state['finished_at'] = now()->toIso8601String();
            $this->saveState($state);
        } catch (Throwable $e) {
            $state['status'] = 'failed';
            $state['errors'][] = 'Gagal memproses berkas Excel: '.$e->getMessage();
            $state['finished_at'] = now()->toIso8601String();
            $this->saveState($state);
        } finally {
            Storage::disk('local')->delete($this->relativePath);
        }
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function buildSetupLookup(): array
    {
        $lookup = [];

        SetupRtlh::query()
            ->get(['id', 'parent_id', 'name'])
            ->each(function (SetupRtlh $item) use (&$lookup): void {
                $key = mb_strtolower(trim($item->name), 'UTF-8');
                if ($key !== '') {
                    $lookup[(int) $item->parent_id][$key] = (int) $item->id;
                }
            });

        return $lookup;
    }

    /**
     * @param  array<int, array<string, int>>  $lookup
     */
    private function resolveOption(array $lookup, int $parentId, mixed $rawName, ?int $default): ?int
    {
        $normalized = mb_strtolower(trim((string) ($rawName ?? '')), 'UTF-8');
        if ($normalized === '') {
            return $default;
        }

        return $lookup[$parentId][$normalized] ?? $default;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseDimensions(mixed $raw): array
    {
        $value = strtoupper(trim((string) ($raw ?? '')));
        if ($value === '' || ! str_contains($value, 'X')) {
            return [0, 0];
        }

        $parts = explode('X', $value, 2);

        return [(int) trim($parts[0]), (int) trim($parts[1] ?? '0')];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function saveState(array $state): void
    {
        Cache::put(self::cacheKey($this->batchId), $state, now()->addHours(24));
    }
}
