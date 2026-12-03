<?php

namespace App\Http\Controllers\Rtlh;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\RtlhArchive2017;
use App\Models\Village;
use App\Services\Excel\SimpleXlsxService;
use App\Services\Rtlh\RtlhOptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RtlhArchive2017Controller extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view-rtlh-archive');
    }

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $kecamatanFilter = $request->string('id_kecamatan2')->toString();
        $kelurahanFilter = $request->string('id_kelurahan2')->toString();

        $perPage = $request->integer('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        $archives = $this->buildFilteredQuery($request)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $kecamatan = District::query()
            ->where('city_id', '6371')
            ->orderBy('id')
            ->get(['id', 'name']);

        $kelurahanOptions = $kecamatanFilter !== ''
            ? Village::query()->where('district_id', $kecamatanFilter)->orderBy('id')->get(['id', 'name'])
            : collect();

        return Inertia::render('Rtlh/Archive2017Page', [
            'archives' => $archives,
            'totalArchive' => RtlhArchive2017::count(),
            'kecamatan' => $kecamatan,
            'kelurahanOptions' => $kelurahanOptions,
            'filters' => [
                'search' => $search,
                'id_kecamatan2' => $kecamatanFilter,
                'id_kelurahan2' => $kelurahanFilter,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function show(RtlhArchive2017 $archive, RtlhOptionService $optionService): JsonResponse
    {
        $archive->loadMissing(['kecamatan:id,name', 'kelurahan:id,name']);
        $labels = $optionService->getLabelMap();

        $decode = static fn (mixed $id): string => $id !== null && isset($labels[(int) $id])
            ? $labels[(int) $id]
            : '-';

        return response()->json([
            'id' => $archive->id,
            'nik' => $archive->nik,
            'nama_lengkap' => $archive->nama_lengkap,
            'kecamatan' => $archive->kecamatan?->name ?? $archive->id_kecamatan2 ?? '-',
            'kelurahan' => $archive->kelurahan?->name ?? $archive->id_kelurahan2 ?? '-',
            'alamat_lengkap' => $archive->alamat_lengkap ?? '-',
            'tgl_lahir' => $archive->tgl_lahir?->format('d-m-Y') ?? '-',
            'umur' => $archive->umur,
            'jenis_kelamin' => $decode($archive->jenis_kelamin),
            'jenis_pekerjaan' => $decode($archive->jenis_pekerjaan),
            'jml_penghasilan' => $decode($archive->jml_penghasilan),
            'pendidikan' => $decode($archive->pendidikan),
            'pernah_dibantu' => (int) ($archive->pernah_dibantu ?? 0) === 1 ? 'Ya' : 'Tidak',
            'bantuan_dari' => $archive->bantuan_dari ?: '-',
            'jml_kk' => $archive->jml_kk,
            'jml_penghuni' => $archive->jml_penghuni,
            'dimensi' => ($archive->panjang1 || $archive->lebar1) ? "{$archive->panjang1} m x {$archive->lebar1} m" : '-',
            'stts_tanah' => $decode($archive->stts_tanah),
            'stts_rumah' => $decode($archive->stts_rumah),
            'koordinat_rumah' => $archive->koordinat_rumah ?: '-',
            'pondasi' => $decode($archive->pondasi),
            'kondisi_kolom' => $decode($archive->kondisi_kolom),
            'kondisi_konstruksi' => $decode($archive->kondisi_konstruksi),
            'material_atap' => $decode($archive->material_atap),
            'kondisi_atap' => $decode($archive->kondisi_atap),
            'material_dinding' => $decode($archive->material_dinding),
            'kondisi_dinding' => $decode($archive->kondisi_dinding),
            'material_lantai' => $decode($archive->material_lantai),
            'kondisi_lantai' => $decode($archive->kondisi_lantai),
            'sumber_air_minum' => $decode($archive->sumber_air_minum),
            'sumber_listrik' => $decode($archive->sumber_listrik),
            'kawasan_rumah' => $decode($archive->kawasan_rumah),
        ]);
    }

    public function export(
        Request $request,
        SimpleXlsxService $xlsxService,
        RtlhOptionService $optionService,
    ): BinaryFileResponse {
        $labels = $optionService->getLabelMap();
        $decode = static fn (mixed $id): string => $id !== null && isset($labels[(int) $id])
            ? $labels[(int) $id]
            : '-';

        $headers = [
            'NIK',
            'Nama Lengkap',
            'Kecamatan',
            'Kelurahan',
            'Alamat Lengkap',
            'Tanggal Lahir',
            'Umur',
            'Jenis Kelamin',
            'Jenis Pekerjaan',
            'Pendidikan',
            'Penghasilan',
            'Pernah Dibantu',
            'Bantuan Dari',
            'Jumlah KK',
            'Jumlah Penghuni',
            'Dimensi Rumah',
            'Status Tanah',
            'Status Rumah',
            'Koordinat Rumah',
            'Pondasi',
            'Kondisi Kolom',
            'Kondisi Konstruksi',
            'Material Atap',
            'Kondisi Atap',
            'Material Dinding',
            'Kondisi Dinding',
            'Material Lantai',
            'Kondisi Lantai',
            'Sumber Air Minum',
            'Sumber Listrik',
            'Kawasan Rumah',
        ];

        $records = $this->buildFilteredQuery($request)->orderBy('id')->get();

        $rows = $records->map(static function (RtlhArchive2017 $archive) use ($decode): array {
            return [
                (string) ($archive->nik ?? ''),
                (string) ($archive->nama_lengkap ?? ''),
                (string) ($archive->kecamatan?->name ?? $archive->id_kecamatan2 ?? '-'),
                (string) ($archive->kelurahan?->name ?? $archive->id_kelurahan2 ?? '-'),
                (string) ($archive->alamat_lengkap ?? '-'),
                $archive->tgl_lahir?->format('d-m-Y') ?? '-',
                (string) ($archive->umur ?? ''),
                $decode($archive->jenis_kelamin),
                $decode($archive->jenis_pekerjaan),
                $decode($archive->pendidikan),
                $decode($archive->jml_penghasilan),
                (int) ($archive->pernah_dibantu ?? 0) === 1 ? 'Ya' : 'Tidak',
                (string) ($archive->bantuan_dari ?: '-'),
                (string) ($archive->jml_kk ?? ''),
                (string) ($archive->jml_penghuni ?? ''),
                ($archive->panjang1 || $archive->lebar1) ? "{$archive->panjang1} m x {$archive->lebar1} m" : '-',
                $decode($archive->stts_tanah),
                $decode($archive->stts_rumah),
                (string) ($archive->koordinat_rumah ?: '-'),
                $decode($archive->pondasi),
                $decode($archive->kondisi_kolom),
                $decode($archive->kondisi_konstruksi),
                $decode($archive->material_atap),
                $decode($archive->kondisi_atap),
                $decode($archive->material_dinding),
                $decode($archive->kondisi_dinding),
                $decode($archive->material_lantai),
                $decode($archive->kondisi_lantai),
                $decode($archive->sumber_air_minum),
                $decode($archive->sumber_listrik),
                $decode($archive->kawasan_rumah),
            ];
        })->all();

        $tmpFile = tempnam(sys_get_temp_dir(), 'rtlh_archive_2017_');
        $xlsxPath = $tmpFile.'.xlsx';
        @unlink($tmpFile);

        $xlsxService->writeToFile($xlsxPath, $headers, $rows, 'Arsip RTLH 2017');

        return response()
            ->download($xlsxPath, 'arsip_rtlh_2017_'.now()->format('Ymd_His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim($request->string('search')->toString());
        $kecamatanFilter = $request->string('id_kecamatan2')->toString();
        $kelurahanFilter = $request->string('id_kelurahan2')->toString();

        $query = RtlhArchive2017::query()->with(['kecamatan:id,name', 'kelurahan:id,name']);

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery
                    ->where('nik', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('alamat_lengkap', 'like', "%{$search}%");
            });
        }

        if ($kecamatanFilter !== '') {
            $query->where('id_kecamatan2', $kecamatanFilter);
        }

        if ($kelurahanFilter !== '') {
            $query->where('id_kelurahan2', $kelurahanFilter);
        }

        return $query;
    }
}
