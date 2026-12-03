<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RtlhCatatan;
use App\Services\Media\SecureUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ApiRtlhController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploadService,
    ) {}

    public function statusSummary(): JsonResponse
    {
        $summary = DB::table('rtlh')
            ->selectRaw('COUNT(*) as tot_all')
            ->selectRaw('SUM(CASE WHEN stts_verif IS NULL THEN 1 ELSE 0 END) as tot_menunggu')
            ->selectRaw('SUM(CASE WHEN stts_verif = 1 THEN 1 ELSE 0 END) as tot_diterima')
            ->selectRaw('SUM(CASE WHEN stts_verif = 2 THEN 1 ELSE 0 END) as tot_ditolak')
            ->selectRaw('SUM(CASE WHEN stts_verif = 3 THEN 1 ELSE 0 END) as tot_perbaikan')
            ->selectRaw('SUM(CASE WHEN stts_realisasi = 1 THEN 1 ELSE 0 END) as tot_realisasi')
            ->first();

        return response()->json([
            'tot_all' => (int) ($summary->tot_all ?? 0),
            'tot_menunggu' => (int) ($summary->tot_menunggu ?? 0),
            'tot_diterima' => (int) ($summary->tot_diterima ?? 0),
            'tot_ditolak' => (int) ($summary->tot_ditolak ?? 0),
            'tot_perbaikan' => (int) ($summary->tot_perbaikan ?? 0),
            'tot_realisasi' => (int) ($summary->tot_realisasi ?? 0),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));

        $paginator = DB::table('rtlh')
            ->join('rtlh_kondisi_rumah as kondisi', 'kondisi.id_rtlh', '=', 'rtlh.id')
            ->join('rtlh_kelayakan_rumah as kelayakan', 'kelayakan.id_rtlh', '=', 'rtlh.id')
            ->leftJoin('setup_rtlh as setup1', 'setup1.id', '=', 'rtlh.jenis_kelamin')
            ->leftJoin('setup_rtlh as setup2', 'setup2.id', '=', 'rtlh.jenis_pekerjaan')
            ->leftJoin('setup_rtlh as setup3', 'setup3.id', '=', 'rtlh.jml_penghasilan')
            ->leftJoin('setup_rtlh as setup4', 'setup4.id', '=', 'kondisi.stts_tanah')
            ->leftJoin('setup_rtlh as setup5', 'setup5.id', '=', 'kondisi.stts_rumah')
            ->leftJoin('setup_rtlh as setup6', 'setup6.id', '=', 'kondisi.stts_tanah_lain')
            ->leftJoin('setup_rtlh as setup7', 'setup7.id', '=', 'kondisi.stts_rumah_lain')
            ->leftJoin('setup_rtlh as setup8', 'setup8.id', '=', 'kelayakan.pondasi')
            ->leftJoin('setup_rtlh as setup9', 'setup9.id', '=', 'kelayakan.kondisi_kolom')
            ->leftJoin('setup_rtlh as setup10', 'setup10.id', '=', 'kelayakan.kondisi_konstruksi')
            ->leftJoin('setup_rtlh as setup11', 'setup11.id', '=', 'kelayakan.jendela')
            ->leftJoin('setup_rtlh as setup12', 'setup12.id', '=', 'kelayakan.ventilasi')
            ->leftJoin('setup_rtlh as setup13', 'setup13.id', '=', 'kelayakan.stts_wc')
            ->leftJoin('setup_rtlh as setup14', 'setup14.id', '=', 'kelayakan.jarak_air_tpa')
            ->leftJoin('setup_rtlh as setup15', 'setup15.id', '=', 'kelayakan.sumber_air_minum')
            ->leftJoin('setup_rtlh as setup16', 'setup16.id', '=', 'kelayakan.sumber_listrik')
            ->leftJoin('setup_rtlh as setup17', 'setup17.id', '=', 'kelayakan.material_atap')
            ->leftJoin('setup_rtlh as setup18', 'setup18.id', '=', 'kelayakan.kondisi_atap')
            ->leftJoin('setup_rtlh as setup19', 'setup19.id', '=', 'kelayakan.material_dinding')
            ->leftJoin('setup_rtlh as setup20', 'setup20.id', '=', 'kelayakan.kondisi_dinding')
            ->leftJoin('setup_rtlh as setup21', 'setup21.id', '=', 'kelayakan.material_lantai')
            ->leftJoin('setup_rtlh as setup22', 'setup22.id', '=', 'kelayakan.kondisi_lantai')
            ->leftJoin('setup_rtlh as setup23', 'setup23.id', '=', 'rtlh.pendidikan')
            ->leftJoin('setup_rtlh as setup24', 'setup24.id', '=', 'kelayakan.jenis_kloset')
            ->leftJoin('setup_rtlh as setup25', 'setup25.id', '=', 'kelayakan.jenis_tpa')
            ->leftJoin('setup_rtlh as setup26', 'setup26.id', '=', 'kelayakan.kondisi_plafon')
            ->leftJoin('setup_rtlh as setup27', 'setup27.id', '=', 'kelayakan.kondisi_balok')
            ->leftJoin('setup_rtlh as setup28', 'setup28.id', '=', 'kelayakan.kondisi_sloof')
            ->leftJoin('setup_rtlh as setup29', 'setup29.id', '=', 'rtlh.kawasan_rumah')
            ->leftJoin('setup_rtlh as setup30', 'setup30.id', '=', 'kelayakan.fungsi_ruang')
            ->leftJoin('indonesia_districts as kec', 'kec.id', '=', 'rtlh.id_kecamatan')
            ->leftJoin('indonesia_villages as kel', 'kel.id', '=', 'rtlh.id_kelurahan')
            ->leftJoin('stts_verif', 'rtlh.stts_verif', '=', 'stts_verif.id')
            ->select(
                'rtlh.id',
                'rtlh.nik',
                'rtlh.no_kk',
                'rtlh.nama_lengkap',
                'rtlh.tgl_lahir',
                'rtlh.alamat_lengkap',
                'setup1.name as jenis_kelamin',
                'setup2.name as jenis_pekerjaan',
                'setup3.name as jml_penghasilan',
                'rtlh.pernah_dibantu',
                'rtlh.bantuan_dari',
                'kondisi.jml_kk',
                'kondisi.jml_penghuni',
                'kondisi.panjang as panjang1',
                'kondisi.lebar as lebar1',
                DB::raw('(kondisi.panjang * kondisi.lebar) as luas1'),
                'kondisi.foto_bangunan',
                'setup4.name as stts_tanah',
                'setup5.name as stts_rumah',
                'setup6.name as stts_tanah_lain',
                'setup7.name as stts_rumah_lain',
                'kondisi.koordinat_rumah',
                'setup8.name as pondasi',
                'setup9.name as kondisi_kolom',
                'setup10.name as kondisi_konstruksi',
                'setup11.name as jendela',
                'setup12.name as ventilasi',
                'setup13.name as stts_wc',
                'setup14.name as jarak_air_tpa',
                'setup15.name as sumber_air_minum',
                'setup16.name as sumber_listrik',
                'setup17.name as material_atap',
                'setup18.name as kondisi_atap',
                'setup19.name as material_dinding',
                'setup20.name as kondisi_dinding',
                'setup21.name as material_lantai',
                'setup22.name as kondisi_lantai',
                'setup23.name as pendidikan',
                'setup24.name as jenis_kloset',
                'setup25.name as jenis_tpa',
                'setup26.name as kondisi_plafon',
                'setup27.name as kondisi_balok',
                'setup28.name as kondisi_sloof',
                'setup29.name as kawasan_rumah',
                'setup30.name as fungsi_ruang',
                'kelayakan.panjang as panjang2',
                'kelayakan.lebar as lebar2',
                DB::raw('(kelayakan.panjang * kelayakan.lebar) as luas2'),
                'kec.name as kecamatan',
                'kel.name as kelurahan',
                'kel.id as kode_wilayah',
                'stts_verif.name as ket_verif',
            )
            ->where('rtlh.stts_verif', 1)
            ->whereNull('rtlh.stts_realisasi')
            ->orderBy('rtlh.id')
            ->paginate($perPage);

        $rtlhIds = $paginator->getCollection()->pluck('id')->all();

        $buktiByRtlh = $rtlhIds !== []
            ? DB::table('rtlh_bukti')
                ->join('setup_rtlh', 'setup_rtlh.id', '=', 'rtlh_bukti.id_setup_bukti')
                ->whereIn('rtlh_bukti.id_rtlh', $rtlhIds)
                ->select('rtlh_bukti.id_rtlh', 'setup_rtlh.name')
                ->get()
                ->groupBy('id_rtlh')
                ->map(static fn ($items) => $items->pluck('name')->implode(','))
            : collect();

        $catatanByRtlh = $rtlhIds !== []
            ? RtlhCatatan::query()
                ->whereIn('id_rtlh', $rtlhIds)
                ->orderBy('id')
                ->get()
                ->groupBy('id_rtlh')
            : collect();

        $paginator->getCollection()->transform(function ($item) use ($buktiByRtlh, $catatanByRtlh) {
            if ($item->tgl_lahir) {
                $item->tgl_lahir = Carbon::parse($item->tgl_lahir)->format('d-m-Y');
            }

            $item->foto_bangunan = $this->resolveAbsolutePhotoUrl($item->foto_bangunan, (int) $item->id);
            $item->bukti_kepemilikan = $buktiByRtlh->get($item->id);
            $item->catatan = $catatanByRtlh->get($item->id, collect())->values();

            return $item;
        });

        return response()->json($paginator);
    }

    public function realisasi(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));

        $paginator = DB::table('rtlh')
            ->join('rtlh_kondisi_rumah as kondisi', 'kondisi.id_rtlh', '=', 'rtlh.id')
            ->leftJoin('indonesia_districts as kec', 'kec.id', '=', 'rtlh.id_kecamatan')
            ->leftJoin('indonesia_villages as kel', 'kel.id', '=', 'rtlh.id_kelurahan')
            ->select(
                'rtlh.id',
                'rtlh.nik',
                'rtlh.no_kk',
                'rtlh.nama_lengkap',
                'rtlh.alamat_lengkap',
                'kec.name as kecamatan',
                'kel.name as kelurahan',
                'kondisi.koordinat_rumah',
            )
            ->where('rtlh.stts_realisasi', 1)
            ->orderBy('rtlh.id')
            ->paginate($perPage);

        return response()->json($paginator);
    }

    private function resolveAbsolutePhotoUrl(?string $path, ?int $rtlhId = null): string
    {
        if (! $path || trim($path) === '') {
            return '';
        }

        $clean = ltrim($path, '/');
        if ($rtlhId && ! str_contains($clean, '..') && Storage::disk('local')->exists($clean)) {
            return URL::temporarySignedRoute('api.media.rtlh-foto', now()->addHours(6), ['rtlh' => $rtlhId]);
        }

        $resolved = $this->uploadService->resolveUrl($path);

        if (! $resolved || trim($resolved) === '') {
            return '';
        }

        if (str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://')) {
            return $resolved;
        }

        return url($resolved);
    }
}
