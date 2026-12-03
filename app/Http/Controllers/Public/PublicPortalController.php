<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GalleryDirectory;
use App\Models\GalleryVideo;
use App\Models\Post;
use App\Models\Rtlh;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PublicPortalController extends Controller
{
    public function home(): Response
    {
        $totDiterima = Rtlh::query()->where('stts_verif', 1)->whereNull('stts_realisasi')->count();
        $setting = Setting::first();
        $baselineOffset = max(0, (int) ($setting?->rtlh_baseline_offset ?? 0));
        $baselineLabel = trim((string) ($setting?->rtlh_baseline_label ?? '')) ?: 'Baseline historis SK RTLH';

        $kpi = [
            'tot_all' => Rtlh::query()->count(),
            'tot_diterima' => $totDiterima,
            'baseline_offset' => $baselineOffset,
            'baseline_label' => $baselineLabel,
            'tot_kasus_rtlh' => $totDiterima + $baselineOffset,
            'tot_realisasi' => Rtlh::query()->where('stts_realisasi', 1)->count(),
            'tot_tanpa_wc' => DB::table('rtlh')
                ->join('rtlh_kelayakan_rumah', 'rtlh_kelayakan_rumah.id_rtlh', '=', 'rtlh.id')
                ->where('rtlh.stts_verif', 1)
                ->whereNull('rtlh.stts_realisasi')
                ->where('rtlh_kelayakan_rumah.stts_wc', 2476)
                ->count(),
            'tot_memiliki_wc' => DB::table('rtlh')
                ->join('rtlh_kelayakan_rumah', 'rtlh_kelayakan_rumah.id_rtlh', '=', 'rtlh.id')
                ->where('rtlh.stts_verif', 1)
                ->where('rtlh.stts_realisasi', 1)
                ->where('rtlh_kelayakan_rumah.stts_wc', '!=', 2476)
                ->count(),
        ];

        $posts = Post::query()
            ->published()
            ->where('id', '<>', 6)
            ->with('author:id,name')
            ->latest('id')
            ->limit(6)
            ->get();

        $galleries = GalleryDirectory::query()
            ->with(['files' => fn ($query) => $query->latest('id')->limit(1)])
            ->withCount('files')
            ->latest('id')
            ->limit(4)
            ->get();

        return Inertia::render('Public/LandingPage', [
            'kpi' => $kpi,
            'posts' => $posts,
            'galleries' => $galleries,
        ]);
    }

    public function cekBantuan(): Response
    {
        return Inertia::render('Public/CekBantuanPage');
    }

    public function checkStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik_kk' => ['required', 'string', 'regex:/^[0-9]{16}$/'],
        ], [
            'nik_kk.required' => 'NIK atau Nomor KK wajib diisi.',
            'nik_kk.regex' => 'NIK / Nomor KK harus terdiri dari tepat 16 digit angka.',
        ]);

        $nikKk = trim($validated['nik_kk']);

        $rtlh = Rtlh::query()
            ->with([
                'kecamatan:id,name',
                'kelurahan:id,name',
                'statusVerif:id,name',
                'statusRealisasi:id,name',
                'catatan' => fn ($query) => $query->latest('id')->limit(1),
            ])
            ->where('nik', $nikKk)
            ->orWhere('no_kk', $nikKk)
            ->first();

        if (! $rtlh) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Data tidak ditemukan. NIK atau Nomor KK tidak terdaftar.',
            ], 404);
        }

        $latestNote = $rtlh->catatan->first()?->catatan ?? 'Tidak ada keterangan tambahan.';

        if ((int) $rtlh->stts_realisasi === 1) {
            $statusLabel = 'Sudah Direalisasi';
            $statusType = 'success';
        } else {
            [$statusLabel, $statusType] = match ((int) ($rtlh->stts_verif ?? 0)) {
                1 => ['Diterima', 'success'],
                2 => ['Ditolak', 'danger'],
                3 => ['Perlu Perbaikan', 'warning'],
                4 => ['Sudah Selesai Diperbaiki', 'info'],
                default => ['Menunggu Verifikasi', 'info'],
            };
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'nik' => $this->maskIdentifier($rtlh->nik),
                'no_kk' => $this->maskIdentifier($rtlh->no_kk),
                'nama_lengkap' => $rtlh->nama_lengkap,
                'kecamatan' => $rtlh->kecamatan?->name ?? '-',
                'kelurahan' => $rtlh->kelurahan?->name ?? '-',
                'alamat_lengkap' => $rtlh->alamat_lengkap,
                'pernah_dibantu' => (int) $rtlh->pernah_dibantu,
                'bantuan_dari' => $rtlh->bantuan_dari ?: '-',
                'stts_verif' => $rtlh->stts_verif,
                'stts_realisasi' => $rtlh->stts_realisasi,
                'tanggal_terdaftar' => $rtlh->created_at?->isoFormat('D MMMM YYYY') ?? '-',
                'tanggal_bantuan' => $rtlh->updated_at?->isoFormat('D MMMM YYYY') ?? '-',
            ],
            'modal_info' => [
                'label' => $statusLabel,
                'type' => $statusType,
                'keterangan_tambahan' => $latestNote,
            ],
        ]);
    }

    public function cekDtsen(): Response
    {
        return Inertia::render('Public/CekDtsenPage', [
            'dtsenUrl' => 'https://my.pkp.go.id/cekbantuan',
        ]);
    }

    public function panduan(): Response
    {
        $docs = [
            [
                'title' => 'Peraturan Wali Kota Banjarmasin No. 25 Tahun 2025',
                'description' => 'Regulasi pedoman penanganan Rumah Tidak Layak Huni (RTLH) Kota Banjarmasin.',
                'filename' => 'PERWAL_NO_25_TAHUN_2025.pdf',
                'category' => 'Regulasi',
            ],
            [
                'title' => 'Buku Panduan Petugas Kelurahan / Kecamatan',
                'description' => 'Petunjuk teknis pengusulan, pemetaan koordinat, dan perbaikan data RTLH tingkat kelurahan.',
                'filename' => 'manual_petugas_kelurahan.pdf',
                'category' => 'Panduan',
            ],
            [
                'title' => 'Buku Panduan TFL (Tenaga Fasilitator Lapangan)',
                'description' => 'Panduan verifikasi lapangan, pengisian kuesioner dinamis, dan unggah dokumentasi TFL.',
                'filename' => 'manual_tfl.pdf',
                'category' => 'Panduan',
            ],
            [
                'title' => 'Buku Panduan Konsultan Pendataan',
                'description' => 'Tata cara pendataan kondisi struktur, sanitasi, dan kelayakan rumah oleh konsultan.',
                'filename' => 'manual_konsultan.pdf',
                'category' => 'Panduan',
            ],
            [
                'title' => 'Buku Panduan Administrator Sistem',
                'description' => 'Pengelolaan user, master setup RTLH, kawasan kumuh, WebGIS, serta laporan berkala.',
                'filename' => 'manual_admin.pdf',
                'category' => 'Panduan',
            ],
            [
                'title' => 'Buku Panduan BAKAWAN-RTLH',
                'description' => 'Buku panduan penggunaan sistem BAKAWAN-RTLH DPRKP Kota Banjarmasin (Google Drive).',
                'category' => 'Panduan',
                'url' => 'https://drive.google.com/file/d/12JwggkkiNxr66UCnHf4VtbHSmhtd7nQG/view?usp=sharing',
                'available' => true,
                'size_label' => 'Google Drive PDF',
            ],
        ];

        $documents = array_map(static function (array $doc): array {
            if (isset($doc['url'])) {
                return [
                    ...$doc,
                    'available' => $doc['available'] ?? true,
                    'size_label' => $doc['size_label'] ?? null,
                ];
            }

            $path = public_path('pdf/'.$doc['filename']);
            $exists = is_file($path);

            return [
                ...$doc,
                'url' => asset('pdf/'.$doc['filename']),
                'available' => $exists,
                'size_label' => $exists ? round(filesize($path) / 1024).' KB' : null,
            ];
        }, $docs);

        return Inertia::render('Public/PanduanPage', [
            'documents' => $documents,
        ]);
    }

    public function syaratKetentuan(): Response
    {
        $post = Post::find(6);

        return Inertia::render('Public/SyaratKetentuanPage', [
            'post' => $post,
        ]);
    }

    public function gallery(): Response
    {
        $directories = GalleryDirectory::query()
            ->with(['files' => fn ($query) => $query->latest('id')])
            ->withCount('files')
            ->latest('id')
            ->get();

        $videos = GalleryVideo::query()->latest('id')->get();

        return Inertia::render('Public/GalleryPage', [
            'directories' => $directories,
            'videos' => $videos,
        ]);
    }

    public function video(): Response
    {
        $videos = GalleryVideo::query()->latest('id')->get();

        return Inertia::render('Public/VideoPage', [
            'videos' => $videos,
        ]);
    }

    public function post(Request $request, Post $post): Response
    {
        if ($post->status !== 'Publish' && ! ($request->user()?->can('manage-cms') ?? false)) {
            abort(404);
        }

        $post->loadMissing('author:id,name');

        return Inertia::render('Public/PostDetailPage', [
            'post' => $post,
        ]);
    }

    private function maskIdentifier(?string $value): string
    {
        $clean = trim((string) ($value ?? ''));
        if ($clean === '') {
            return '-';
        }

        if (strlen($clean) < 8) {
            return str_repeat('*', strlen($clean));
        }

        return substr($clean, 0, 4).str_repeat('*', max(4, strlen($clean) - 8)).substr($clean, -4);
    }
}
