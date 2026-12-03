<?php

namespace App\Http\Controllers\Gis;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Rtlh;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WebGisController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view-gis');
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $visible = Rtlh::query()->visibleTo($user);

        $summary = [
            'rtlh_terverifikasi' => (clone $visible)
                ->where('stts_verif', 1)
                ->whereNull('stts_realisasi')
                ->count(),
            'penerima_bantuan' => (clone $visible)
                ->where('stts_realisasi', 1)
                ->count(),
            'total_berkoordinat' => (clone $visible)
                ->whereHas('kondisiRumah', static function ($query): void {
                    $query
                        ->whereNotNull('koordinat_rumah')
                        ->where('koordinat_rumah', 'like', '%,%');
                })
                ->count(),
        ];

        return Inertia::render('Gis/WebGisPage', [
            'summary' => $summary,
            'kecamatan' => District::query()->where('city_id', '6371')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function rtlhPoints(Request $request): JsonResponse
    {
        return $this->buildPointFeatureCollection($request, 'rtlh');
    }

    public function realisasiPoints(Request $request): JsonResponse
    {
        return $this->buildPointFeatureCollection($request, 'realisasi');
    }

    public function geojsonLayer(string $layer): BinaryFileResponse
    {
        $filename = match ($layer) {
            'kecamatan' => 'Kecamatan.geojson',
            'kelurahan' => 'Kelurahan.geojson',
            'kumuh' => 'kumuh.geojson',
            'kumuh-2022' => 'kumuh2022.geojson',
            default => abort(404),
        };

        $path = public_path("geojson/{$filename}");
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/geo+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildPointFeatureCollection(Request $request, string $mode): JsonResponse
    {
        $query = Rtlh::query()
            ->visibleTo($request->user())
            ->with([
                'kondisiRumah:id,id_rtlh,koordinat_rumah,foto_bangunan',
                'kecamatan:id,name',
                'kelurahan:id,name',
                'statusVerif:id,name',
                'statusRealisasi:id,name',
            ]);

        if ($mode === 'realisasi') {
            $query->where('stts_realisasi', 1);
        } else {
            $query->where('stts_verif', 1)->whereNull('stts_realisasi');
        }

        $kecamatanFilter = $request->string('id_kecamatan')->toString();
        if ($kecamatanFilter !== '' && is_numeric($kecamatanFilter)) {
            $query->where('id_kecamatan', (int) $kecamatanFilter);
        }

        $kelurahanFilter = $request->string('id_kelurahan')->toString();
        if ($kelurahanFilter !== '' && is_numeric($kelurahanFilter)) {
            $query->where('id_kelurahan', (int) $kelurahanFilter);
        }

        $features = [];

        foreach ($query->get() as $rtlh) {
            $coordRaw = trim((string) ($rtlh->kondisiRumah?->koordinat_rumah ?? ''));
            if ($coordRaw === '' || ! str_contains($coordRaw, ',')) {
                continue;
            }

            $parts = explode(',', $coordRaw, 2);
            $latRaw = trim($parts[0]);
            $lngRaw = trim($parts[1] ?? '');

            if (! is_numeric($latRaw) || ! is_numeric($lngRaw)) {
                continue;
            }

            $lat = (float) $latRaw;
            $lng = (float) $lngRaw;

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                continue;
            }

            $features[] = [
                'type' => 'Feature',
                'id' => $rtlh->id,
                'properties' => [
                    'id' => $rtlh->id,
                    'nik' => (string) $rtlh->nik,
                    'nama_lengkap' => (string) $rtlh->nama_lengkap,
                    'alamat_lengkap' => (string) $rtlh->alamat_lengkap,
                    'kecamatan' => (string) ($rtlh->kecamatan?->name ?? '-'),
                    'kelurahan' => (string) ($rtlh->kelurahan?->name ?? '-'),
                    'koordinat_rumah' => "{$lat}, {$lng}",
                    'status_verif' => (string) ($rtlh->statusVerif?->name ?? 'Menunggu'),
                    'status_realisasi' => (string) ($rtlh->statusRealisasi?->name ?? 'Belum Direalisasi'),
                    'detail_url' => route('rtlh.show', $rtlh->id),
                    'foto_url' => $rtlh->kondisiRumah?->foto_bangunan_url,
                ],
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$lng, $lat],
                ],
            ];
        }

        return response()->json([
            'status' => true,
            'data' => [
                'type' => 'FeatureCollection',
                'features' => $features,
            ],
        ]);
    }
}
