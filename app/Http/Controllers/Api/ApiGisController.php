<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Media\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ApiGisController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploadService,
    ) {}

    public function rtlh(): JsonResponse
    {
        return $this->buildFeatureCollection('rtlh');
    }

    public function penerimaBantuan(): JsonResponse
    {
        return $this->buildFeatureCollection('realisasi');
    }

    public function rtlhRealisasi(): JsonResponse
    {
        $rows = DB::table('rtlh')
            ->leftJoin('indonesia_districts as kec', 'kec.id', '=', 'rtlh.id_kecamatan')
            ->select(
                'kec.name as name_kecamatan',
                DB::raw('COUNT(*) as total'),
            )
            ->where('rtlh.stts_realisasi', 1)
            ->groupBy('kec.name')
            ->orderBy('kec.name')
            ->get();

        return response()->json($rows);
    }

    private function buildFeatureCollection(string $mode): JsonResponse
    {
        $query = DB::table('rtlh')
            ->join('rtlh_kondisi_rumah', 'rtlh_kondisi_rumah.id_rtlh', '=', 'rtlh.id')
            ->join('rtlh_kelayakan_rumah', 'rtlh_kelayakan_rumah.id_rtlh', '=', 'rtlh.id')
            ->leftJoin('setup_rtlh as setup13', 'setup13.id', '=', 'rtlh_kelayakan_rumah.stts_wc')
            ->leftJoin('setup_rtlh as setup18', 'setup18.id', '=', 'rtlh_kelayakan_rumah.kondisi_atap')
            ->leftJoin('setup_rtlh as setup20', 'setup20.id', '=', 'rtlh_kelayakan_rumah.kondisi_dinding')
            ->leftJoin('setup_rtlh as setup22', 'setup22.id', '=', 'rtlh_kelayakan_rumah.kondisi_lantai')
            ->leftJoin('setup_rtlh as setup24', 'setup24.id', '=', 'rtlh_kelayakan_rumah.jenis_kloset')
            ->select(
                'rtlh.id as rtlh_record_id',
                'rtlh.nama_lengkap',
                'rtlh.alamat_lengkap',
                'rtlh_kondisi_rumah.foto_bangunan',
                'rtlh_kondisi_rumah.jml_penghuni',
                DB::raw('(rtlh_kondisi_rumah.panjang * rtlh_kondisi_rumah.lebar) as luas_rumah'),
                'setup18.name as kondisi_atap',
                'setup20.name as kondisi_dinding',
                'setup22.name as kondisi_lantai',
                'setup24.name as jenis_kloset',
                'setup13.name as kepemilikan_kamar_mandi',
                'rtlh_kondisi_rumah.koordinat_rumah',
            )
            ->orderBy('rtlh.id');

        if ($mode === 'realisasi') {
            $query->where('rtlh.stts_realisasi', 1);
        } else {
            $query->where('rtlh.stts_verif', 1)->whereNull('rtlh.stts_realisasi');
        }

        $features = [];
        $featureId = 1;

        foreach ($query->get() as $row) {
            $rtlhId = (int) $row->rtlh_record_id;
            unset($row->rtlh_record_id);

            $coordRaw = trim((string) ($row->koordinat_rumah ?? ''));
            if ($coordRaw === '' || ! str_contains($coordRaw, ',')) {
                continue;
            }

            [$latRaw, $lngRaw] = explode(',', $coordRaw, 2);
            $lat = trim($latRaw);
            $lng = trim($lngRaw);

            if (! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $latFloat = (float) $lat;
            $lngFloat = (float) $lng;

            if ($latFloat < -90 || $latFloat > 90 || $lngFloat < -180 || $lngFloat > 180) {
                continue;
            }

            $row->foto_bangunan = $this->resolveAbsolutePhotoUrl($row->foto_bangunan, $rtlhId);

            $features[] = [
                'type' => 'Feature',
                'id' => $featureId++,
                'properties' => $row,
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$lngFloat, $latFloat],
                ],
            ];
        }

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
        ]);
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
