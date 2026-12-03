<?php

namespace App\Http\Controllers\Rtlh;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rtlh\StoreRtlhCatatanRequest;
use App\Http\Requests\Rtlh\StoreRtlhRequest;
use App\Http\Requests\Rtlh\UpdateRtlhRealisasiRequest;
use App\Http\Requests\Rtlh\UpdateRtlhRequest;
use App\Models\District;
use App\Models\Rtlh;
use App\Models\RtlhArchive2017;
use App\Models\RtlhBukti;
use App\Models\RtlhCatatan;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\RtlhVerif;
use App\Models\RtlhVerifFiles;
use App\Models\SetupRtlh;
use App\Models\SttsRealisasi;
use App\Models\SttsVerif;
use App\Models\User;
use App\Models\Village;
use App\Services\Media\SecureUploadService;
use App\Services\Notifications\BakawanNotificationService;
use App\Services\Rtlh\RtlhExportService;
use App\Services\Rtlh\RtlhOptionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RtlhController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Rtlh::class);

        /** @var User $user */
        $user = $request->user();

        $search = trim($request->string('search')->toString());
        $kecamatanFilter = $request->string('id_kecamatan')->toString();
        $kelurahanFilter = $request->string('id_kelurahan')->toString();
        $verifFilter = $request->string('stts_verif', 'all')->toString();
        $realisasiFilter = $request->string('stts_realisasi', 'all')->toString();
        $sort = $request->string('sort', 'latest')->toString() === 'oldest' ? 'oldest' : 'latest';

        $perPage = $request->integer('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        $baseQuery = Rtlh::query()->visibleTo($user);

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->whereNull('stts_verif')->count(),
            'diterima' => (clone $baseQuery)->where('stts_verif', 1)->count(),
            'ditolak' => (clone $baseQuery)->where('stts_verif', 2)->count(),
            'perbaikan' => (clone $baseQuery)->whereIn('stts_verif', [3, 4])->count(),
            'realisasi' => (clone $baseQuery)->where('stts_realisasi', 1)->count(),
        ];

        $query = Rtlh::query()
            ->visibleTo($user)
            ->with([
                'kecamatan:id,name',
                'kelurahan:id,name',
                'statusVerif:id,name',
                'statusRealisasi:id,name',
                'latestVerification:rtlh_verif.id,rtlh_verif.id_rtlh,rtlh_verif.stts_verif,rtlh_verif.catatan',
                'latestCatatan:rtlh_catatan.id,rtlh_catatan.id_rtlh,rtlh_catatan.catatan',
                'kondisiRumah',
                'kelayakanRumah',
                'bukti',
                'user:id,name',
            ]);

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery
                    ->where('nik', 'like', "%{$search}%")
                    ->orWhere('no_kk', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('alamat_lengkap', 'like', "%{$search}%");
            });
        }

        if ($kecamatanFilter !== '' && is_numeric($kecamatanFilter)) {
            $query->where('id_kecamatan', (int) $kecamatanFilter);
        }

        if ($kelurahanFilter !== '' && is_numeric($kelurahanFilter)) {
            $query->where('id_kelurahan', (int) $kelurahanFilter);
        }

        if ($verifFilter === 'menunggu') {
            $query->whereNull('stts_verif');
        } elseif ($verifFilter === 'perbaikan') {
            $query->whereIn('stts_verif', [3, 4]);
        } elseif ($verifFilter !== 'all' && $verifFilter !== '' && is_numeric($verifFilter)) {
            $query->where('stts_verif', (int) $verifFilter);
        }

        if ($realisasiFilter === 'belum') {
            $query->whereNull('stts_realisasi');
        } elseif ($realisasiFilter !== 'all' && $realisasiFilter !== '' && is_numeric($realisasiFilter)) {
            $query->where('stts_realisasi', (int) $realisasiFilter);
        }

        $setupMap = SetupRtlh::query()->pluck('name', 'id');

        $setupColumnDefs = SetupRtlh::query()
            ->whereIn('parent_id', [1, 2, 3])
            ->whereNotIn('id', [11])
            ->whereNotNull('ref')
            ->where('ref', '!=', '')
            ->orderBy('parent_id')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'ref'])
            ->map(static function (SetupRtlh $setup): ?array {
                $parts = explode('.', trim((string) $setup->ref));
                if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                    return null;
                }

                return [
                    'id' => (int) $setup->id,
                    'table' => $parts[0],
                    'key' => $parts[1],
                    'label' => (string) $setup->name,
                    'group' => match ((int) $setup->parent_id) {
                        1 => 'Identitas & Sosial',
                        2 => 'Kondisi & Aset Rumah',
                        default => 'Kelayakan & Sanitasi',
                    },
                ];
            })
            ->filter()
            ->values();

        if ($sort === 'oldest') {
            $query->orderBy('id');
        } else {
            $query->orderByDesc('id');
        }

        $rtlhs = $query
            ->paginate($perPage)
            ->withQueryString()
            ->through(static function (Rtlh $item) use ($setupMap, $setupColumnDefs, $user): array {
                $kondisi = $item->kondisiRumah;
                $kelayakan = $item->kelayakanRumah;

                $ukuranRumah = '-';
                if ($kondisi && ($kondisi->panjang || $kondisi->lebar)) {
                    $ukuranRumah = trim(($kondisi->panjang ?? '0').' × '.($kondisi->lebar ?? '0').' m');
                }

                $buktiNames = $item->bukti
                    ->map(static fn (RtlhBukti $b): ?string => $setupMap[$b->id_setup_bukti] ?? null)
                    ->filter()
                    ->implode(', ');

                $columnValues = [
                    'no_kk' => $item->no_kk ?: '-',
                    'tgl_lahir' => $item->tgl_lahir ? Carbon::parse($item->tgl_lahir)->format('d-m-Y') : '-',
                    'pernah_dibantu' => match ($item->pernah_dibantu) {
                        1 => 'Ya',
                        0 => 'Tidak',
                        default => '-',
                    },
                    'bantuan_dari' => $item->bantuan_dari ?: '-',
                    'jml_kk' => $kondisi?->jml_kk !== null ? (string) $kondisi->jml_kk : '-',
                    'jml_penghuni' => $kondisi?->jml_penghuni !== null ? (string) $kondisi->jml_penghuni : '-',
                    'ukuran_rumah' => $ukuranRumah,
                    'koordinat_rumah' => $kondisi?->koordinat_rumah ?: '-',
                    'bukti_kepemilikan' => $buktiNames !== '' ? $buktiNames : '-',
                ];

                foreach ($setupColumnDefs as $col) {
                    $colKey = $col['key'];
                    $rawValue = match ($col['table']) {
                        'rtlh' => $item->{$colKey} ?? null,
                        'rtlh_kondisi_rumah' => $kondisi?->{$colKey} ?? null,
                        'rtlh_kelayakan_rumah' => $kelayakan?->{$colKey} ?? null,
                        default => null,
                    };

                    $columnValues[$colKey] = ($rawValue !== null && $rawValue !== '')
                        ? (string) ($setupMap[(int) $rawValue] ?? $rawValue)
                        : '-';
                }

                $catatanVerif = trim((string) ($item->latestVerification?->catatan ?? ''));
                $catatanTambahan = trim((string) ($item->latestCatatan?->catatan ?? ''));
                $catatanUtama = $catatanVerif !== '' ? $catatanVerif : ($catatanTambahan !== '' ? $catatanTambahan : null);

                return [
                    'id' => (int) $item->id,
                    'nik' => $item->nik,
                    'no_kk' => $item->no_kk,
                    'nama_lengkap' => $item->nama_lengkap,
                    'alamat_lengkap' => $item->alamat_lengkap,
                    'stts_verif' => $item->stts_verif,
                    'stts_realisasi' => $item->stts_realisasi,
                    'catatan' => $catatanUtama,
                    'catatan_verif' => $catatanVerif !== '' ? $catatanVerif : null,
                    'catatan_tambahan' => $catatanTambahan !== '' ? $catatanTambahan : null,
                    'tanggal' => $item->created_at ? Carbon::parse($item->created_at)->format('d-m-Y') : '-',
                    'tanggal_waktu' => $item->created_at ? Carbon::parse($item->created_at)->format('d M Y, H:i') : '-',
                    'kecamatan' => $item->kecamatan ? [
                        'id' => (int) $item->kecamatan->id,
                        'name' => $item->kecamatan->name,
                    ] : null,
                    'kelurahan' => $item->kelurahan ? [
                        'id' => (int) $item->kelurahan->id,
                        'name' => $item->kelurahan->name,
                    ] : null,
                    'status_verif' => $item->statusVerif ? [
                        'id' => (int) $item->statusVerif->id,
                        'name' => $item->statusVerif->name,
                    ] : null,
                    'status_realisasi' => $item->statusRealisasi ? [
                        'id' => (int) $item->statusRealisasi->id,
                        'name' => $item->statusRealisasi->name,
                    ] : null,
                    'user' => $item->user ? [
                        'id' => (int) $item->user->id,
                        'name' => $item->user->name,
                    ] : null,
                    'can_edit' => $user->can('update', $item),
                    'can_verify' => $user->can('verify', $item)
                        && ($item->stts_verif === null || in_array((int) $item->stts_verif, [3, 4], true)),
                    'can_cancel_verif' => $user->can('verify', $item) && $item->stts_verif !== null,
                    'can_realize' => $user->can('realize', $item),
                    'column_values' => $columnValues,
                ];
            });

        $kecamatan = District::query()
            ->where('city_id', '6371')
            ->orderBy('id')
            ->get(['id', 'name']);

        $kelurahanOptions = ($kecamatanFilter !== '' && is_numeric($kecamatanFilter))
            ? Village::query()->where('district_id', $kecamatanFilter)->orderBy('id')->get(['id', 'name'])
            : collect();

        return Inertia::render('Rtlh/IndexPage', [
            'rtlhs' => $rtlhs,
            'summary' => $summary,
            'kecamatan' => $kecamatan,
            'kelurahanOptions' => $kelurahanOptions,
            'setupColumns' => $setupColumnDefs->map(static fn (array $col): array => [
                'key' => $col['key'],
                'label' => $col['label'],
                'group' => $col['group'],
            ])->all(),
            'sttsVerifOptions' => SttsVerif::query()->orderBy('id')->get(['id', 'name']),
            'sttsRealisasiOptions' => SttsRealisasi::query()->orderBy('id')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'id_kecamatan' => $kecamatanFilter,
                'id_kelurahan' => $kelurahanFilter,
                'stts_verif' => $verifFilter,
                'stts_realisasi' => $realisasiFilter,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
            'can' => [
                'create' => $user->can('create', Rtlh::class),
                'edit' => $user->can('edit-rtlh'),
                'delete' => $user->can('delete-rtlh'),
                'verify' => $user->can('verify-rtlh'),
                'realize' => $user->can('realize-rtlh'),
                'export' => $user->can('export', Rtlh::class),
                'import' => $user->can('import', Rtlh::class),
                'viewArchive' => $user->can('view-rtlh-archive'),
            ],
        ]);
    }

    public function create(Request $request, RtlhOptionService $optionService): Response
    {
        $this->authorize('create', Rtlh::class);

        /** @var User $user */
        $user = $request->user();
        $isGeneral = $user->hasRole('General');

        $lockedKecamatan = $isGeneral && $user->id_kecamatan ? (string) $user->id_kecamatan : null;
        $lockedKelurahan = $isGeneral && $user->id_kelurahan ? (string) $user->id_kelurahan : null;

        $initialVillages = $lockedKecamatan
            ? Village::query()->where('district_id', $lockedKecamatan)->orderBy('id')->get(['id', 'name'])
            : collect();

        return Inertia::render('Rtlh/FormPage', [
            'mode' => 'create',
            'rtlh' => null,
            'kecamatan' => District::query()->where('city_id', '6371')->orderBy('id')->get(['id', 'name']),
            'initialVillages' => $initialVillages,
            'options' => $optionService->getFormOptions(),
            'userWilayah' => [
                'isGeneral' => $isGeneral,
                'id_kecamatan' => $lockedKecamatan,
                'id_kelurahan' => $lockedKelurahan,
            ],
        ]);
    }

    public function store(StoreRtlhRequest $request, SecureUploadService $uploadService, BakawanNotificationService $notificationService): RedirectResponse
    {
        $this->authorize('create', Rtlh::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $rtlh = DB::transaction(function () use ($request, $validated, $user, $uploadService): Rtlh {
            $tglLahir = Carbon::parse($validated['tgl_lahir']);

            $rtlh = Rtlh::create([
                'id_user' => $user->id,
                'nik' => trim($validated['nik']),
                'no_kk' => filled($validated['no_kk'] ?? null) ? trim((string) $validated['no_kk']) : null,
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'id_kecamatan' => (int) $validated['id_kecamatan'],
                'id_kelurahan' => (int) $validated['id_kelurahan'],
                'alamat_lengkap' => trim($validated['alamat_lengkap']),
                'tgl_lahir' => $tglLahir->toDateString(),
                'umur' => $tglLahir->age,
                'jenis_kelamin' => (int) $validated['jenis_kelamin'],
                'jenis_pekerjaan' => (int) $validated['jenis_pekerjaan'],
                'jml_penghasilan' => isset($validated['jml_penghasilan']) ? (int) $validated['jml_penghasilan'] : null,
                'pernah_dibantu' => (int) $validated['pernah_dibantu'],
                'bantuan_dari' => filled($validated['bantuan_dari'] ?? null) ? trim((string) $validated['bantuan_dari']) : '-',
                'pendidikan' => (int) $validated['pendidikan'],
                'kawasan_rumah' => isset($validated['kawasan_rumah']) ? (int) $validated['kawasan_rumah'] : null,
                'is_old' => (int) ($validated['is_old'] ?? 0),
                'stts_verif' => $user->hasRole('Konsultan') ? 1 : null,
            ]);

            $fotoPath = '';
            if ($request->hasFile('foto_bangunan')) {
                $fotoPath = $uploadService->storeImage(
                    $request->file('foto_bangunan'),
                    "rtlh/{$rtlh->id}",
                    1200,
                    85,
                    'local',
                );
            }

            RtlhKondisiRumah::create([
                'id_rtlh' => $rtlh->id,
                'jml_kk' => (int) $validated['jml_kk'],
                'jml_penghuni' => (int) $validated['jml_penghuni'],
                'panjang' => $validated['panjang1'] ?? null,
                'lebar' => $validated['lebar1'] ?? null,
                'stts_tanah' => $validated['stts_tanah'] ?? null,
                'stts_rumah' => $validated['stts_rumah'] ?? null,
                'stts_tanah_lain' => $validated['stts_tanah_lain'] ?? null,
                'stts_rumah_lain' => $validated['stts_rumah_lain'] ?? null,
                'foto_bangunan' => $fotoPath,
                'koordinat_rumah' => trim((string) ($validated['koordinat_rumah'] ?? '')),
            ]);

            foreach (array_unique($validated['bukti_kepemilikan'] ?? []) as $buktiId) {
                RtlhBukti::create([
                    'id_rtlh' => $rtlh->id,
                    'id_setup_bukti' => (int) $buktiId,
                ]);
            }

            RtlhKelayakanRumah::create([
                'id_rtlh' => $rtlh->id,
                'pondasi' => $validated['pondasi'] ?? null,
                'kondisi_kolom' => $validated['kondisi_kolom'] ?? null,
                'kondisi_konstruksi' => $validated['kondisi_konstruksi'] ?? null,
                'jendela' => $validated['jendela'] ?? null,
                'ventilasi' => $validated['ventilasi'] ?? null,
                'stts_wc' => $validated['stts_wc'] ?? null,
                'jarak_air_tpa' => $validated['jarak_air_tpa'] ?? null,
                'sumber_air_minum' => $validated['sumber_air_minum'] ?? null,
                'sumber_listrik' => $validated['sumber_listrik'] ?? null,
                'panjang' => $validated['panjang2'] ?? null,
                'lebar' => $validated['lebar2'] ?? null,
                'material_atap' => $validated['material_atap'] ?? null,
                'kondisi_atap' => $validated['kondisi_atap'] ?? null,
                'material_dinding' => $validated['material_dinding'] ?? null,
                'kondisi_dinding' => $validated['kondisi_dinding'] ?? null,
                'material_lantai' => $validated['material_lantai'] ?? null,
                'kondisi_lantai' => $validated['kondisi_lantai'] ?? null,
                'jenis_kloset' => $validated['jenis_kloset'] ?? null,
                'jenis_tpa' => $validated['jenis_tpa'] ?? null,
                'kondisi_plafon' => $validated['kondisi_plafon'] ?? null,
                'kondisi_balok' => $validated['kondisi_balok'] ?? null,
                'kondisi_sloof' => $validated['kondisi_sloof'] ?? null,
                'fungsi_ruang' => $validated['fungsi_ruang'] ?? null,
            ]);

            return $rtlh;
        });

        $notificationService->notifyOnRtlhCreated($rtlh, $user);

        return redirect()
            ->route('rtlh.show', $rtlh->id)
            ->with('success', 'Data usulan RTLH berhasil disimpan.');
    }

    public function show(Request $request, Rtlh $rtlh, RtlhOptionService $optionService, SecureUploadService $uploadService): Response
    {
        $this->authorize('view', $rtlh);

        /** @var User $user */
        $user = $request->user();

        $rtlh->loadMissing([
            'kecamatan',
            'kelurahan',
            'user:id,name,username',
            'kondisiRumah',
            'kelayakanRumah',
            'bukti.setup:id,name',
            'catatan' => fn ($query) => $query->with('user:id,name,username')->latest('id'),
            'statusVerif',
            'statusRealisasi',
            'verifications' => fn ($query) => $query->with(['user:id,name', 'files.setup:id,name'])->latest('id'),
        ]);

        $verifFieldMap = \App\Models\SetupVerifField::query()
            ->with('fieldValue')
            ->get()
            ->mapWithKeys(static function ($field): array {
                return [
                    (string) $field->id => [
                        'name' => $field->name,
                        'type' => $field->type,
                        'options' => $field->fieldValue->pluck('name', 'id')->mapWithKeys(static fn ($v, $k) => [(string) $k => $v])->all(),
                    ],
                ];
            })
            ->all();

        $latestVerif = $rtlh->verifications->first();
        $verifFileAvailability = [];
        if ($latestVerif && $latestVerif->files) {
            foreach ($latestVerif->files as $vf) {
                $verifFileAvailability[(string) $vf->id] = $uploadService->resolveExistingAbsolutePath($vf->files) !== null;
            }
        }

        return Inertia::render('Rtlh/ShowPage', [
            'rtlh' => $rtlh,
            'setupLabels' => $optionService->getLabelMap(),
            'verifFieldMap' => $verifFieldMap,
            'sttsRealisasiOptions' => SttsRealisasi::query()->orderBy('id')->get(['id', 'name']),
            'mediaAvailability' => [
                'foto' => $uploadService->resolveExistingAbsolutePath($rtlh->kondisiRumah?->foto_bangunan) !== null,
                'verif_files' => $verifFileAvailability,
            ],
            'can' => [
                'edit' => $user->can('update', $rtlh),
                'delete' => $user->can('delete', $rtlh),
                'verify' => $user->can('verify', $rtlh),
                'realize' => $user->can('realize', $rtlh),
                'comment' => $user->can('comment', $rtlh),
            ],
        ]);
    }

    public function edit(Request $request, Rtlh $rtlh, RtlhOptionService $optionService): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('update', $rtlh)) {
            if ($user->can('view', $rtlh)) {
                return redirect()
                    ->route('rtlh.show', $rtlh)
                    ->with('error', 'Data RTLH yang sudah diverifikasi tidak dapat diedit.');
            }

            $this->authorize('update', $rtlh);
        }

        $rtlh->loadMissing(['kondisiRumah', 'kelayakanRumah', 'bukti']);

        $isGeneral = $user->hasRole('General');
        $lockedKecamatan = $isGeneral && $user->id_kecamatan ? (string) $user->id_kecamatan : null;
        $lockedKelurahan = $isGeneral && $user->id_kelurahan ? (string) $user->id_kelurahan : null;

        return Inertia::render('Rtlh/FormPage', [
            'mode' => 'edit',
            'rtlh' => [
                'id' => $rtlh->id,
                'nik' => $rtlh->nik,
                'no_kk' => $rtlh->no_kk,
                'nama_lengkap' => $rtlh->nama_lengkap,
                'id_kecamatan' => (string) $rtlh->id_kecamatan,
                'id_kelurahan' => (string) $rtlh->id_kelurahan,
                'alamat_lengkap' => $rtlh->alamat_lengkap,
                'tgl_lahir' => $rtlh->tgl_lahir?->toDateString(),
                'jenis_kelamin' => $rtlh->jenis_kelamin,
                'jenis_pekerjaan' => $rtlh->jenis_pekerjaan,
                'jml_penghasilan' => $rtlh->jml_penghasilan,
                'pernah_dibantu' => $rtlh->pernah_dibantu,
                'bantuan_dari' => $rtlh->bantuan_dari,
                'pendidikan' => $rtlh->pendidikan,
                'kawasan_rumah' => $rtlh->kawasan_rumah,
                'is_old' => $rtlh->is_old ?? 0,
                'stts_verif' => $rtlh->stts_verif,
                'kondisi_rumah' => $rtlh->kondisiRumah,
                'kelayakan_rumah' => $rtlh->kelayakanRumah,
                'bukti_kepemilikan' => $rtlh->bukti->pluck('id_setup_bukti')->map(fn ($id) => (int) $id)->values()->all(),
            ],
            'kecamatan' => District::query()->where('city_id', '6371')->orderBy('id')->get(['id', 'name']),
            'initialVillages' => Village::query()
                ->where('district_id', (string) $rtlh->id_kecamatan)
                ->orderBy('id')
                ->get(['id', 'name']),
            'options' => $optionService->getFormOptions(),
            'userWilayah' => [
                'isGeneral' => $isGeneral,
                'id_kecamatan' => $lockedKecamatan,
                'id_kelurahan' => $lockedKelurahan,
            ],
        ]);
    }

    public function update(UpdateRtlhRequest $request, Rtlh $rtlh, SecureUploadService $uploadService, BakawanNotificationService $notificationService): RedirectResponse
    {
        $this->authorize('update', $rtlh);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $oldFotoToDelete = null;

        DB::transaction(function () use ($request, $validated, $rtlh, $user, $uploadService, &$oldFotoToDelete): void {
            $tglLahir = Carbon::parse($validated['tgl_lahir']);

            $nextVerifStatus = $rtlh->stts_verif;
            if ($user->hasRole('General') && (int) $rtlh->stts_verif === 3) {
                $nextVerifStatus = 4; // Sudah selesai diperbaiki
            }

            $rtlh->update([
                'nik' => trim($validated['nik']),
                'no_kk' => filled($validated['no_kk'] ?? null) ? trim((string) $validated['no_kk']) : null,
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'id_kecamatan' => (int) $validated['id_kecamatan'],
                'id_kelurahan' => (int) $validated['id_kelurahan'],
                'alamat_lengkap' => trim($validated['alamat_lengkap']),
                'tgl_lahir' => $tglLahir->toDateString(),
                'umur' => $tglLahir->age,
                'jenis_kelamin' => (int) $validated['jenis_kelamin'],
                'jenis_pekerjaan' => (int) $validated['jenis_pekerjaan'],
                'jml_penghasilan' => isset($validated['jml_penghasilan']) ? (int) $validated['jml_penghasilan'] : null,
                'pernah_dibantu' => (int) $validated['pernah_dibantu'],
                'bantuan_dari' => filled($validated['bantuan_dari'] ?? null) ? trim((string) $validated['bantuan_dari']) : '-',
                'pendidikan' => (int) $validated['pendidikan'],
                'kawasan_rumah' => isset($validated['kawasan_rumah']) ? (int) $validated['kawasan_rumah'] : null,
                'is_old' => (int) ($validated['is_old'] ?? $rtlh->is_old ?? 0),
                'stts_verif' => $nextVerifStatus,
            ]);

            $existingKondisi = RtlhKondisiRumah::where('id_rtlh', $rtlh->id)->first();
            $kondisiPayload = [
                'jml_kk' => (int) $validated['jml_kk'],
                'jml_penghuni' => (int) $validated['jml_penghuni'],
                'panjang' => $validated['panjang1'] ?? null,
                'lebar' => $validated['lebar1'] ?? null,
                'stts_tanah' => $validated['stts_tanah'] ?? null,
                'stts_rumah' => $validated['stts_rumah'] ?? null,
                'stts_tanah_lain' => $validated['stts_tanah_lain'] ?? null,
                'stts_rumah_lain' => $validated['stts_rumah_lain'] ?? null,
                'koordinat_rumah' => trim((string) ($validated['koordinat_rumah'] ?? '')),
            ];

            if ($request->hasFile('foto_bangunan')) {
                $oldFotoToDelete = $existingKondisi?->foto_bangunan;
                $kondisiPayload['foto_bangunan'] = $uploadService->storeImage(
                    $request->file('foto_bangunan'),
                    "rtlh/{$rtlh->id}",
                    1200,
                    85,
                    'local',
                );
            }

            RtlhKondisiRumah::updateOrCreate(['id_rtlh' => $rtlh->id], $kondisiPayload);

            RtlhBukti::where('id_rtlh', $rtlh->id)->each(fn (RtlhBukti $item) => $item->delete());
            foreach (array_unique($validated['bukti_kepemilikan'] ?? []) as $buktiId) {
                RtlhBukti::create([
                    'id_rtlh' => $rtlh->id,
                    'id_setup_bukti' => (int) $buktiId,
                ]);
            }

            RtlhKelayakanRumah::updateOrCreate(
                ['id_rtlh' => $rtlh->id],
                [
                    'pondasi' => $validated['pondasi'] ?? null,
                    'kondisi_kolom' => $validated['kondisi_kolom'] ?? null,
                    'kondisi_konstruksi' => $validated['kondisi_konstruksi'] ?? null,
                    'jendela' => $validated['jendela'] ?? null,
                    'ventilasi' => $validated['ventilasi'] ?? null,
                    'stts_wc' => $validated['stts_wc'] ?? null,
                    'jarak_air_tpa' => $validated['jarak_air_tpa'] ?? null,
                    'sumber_air_minum' => $validated['sumber_air_minum'] ?? null,
                    'sumber_listrik' => $validated['sumber_listrik'] ?? null,
                    'panjang' => $validated['panjang2'] ?? null,
                    'lebar' => $validated['lebar2'] ?? null,
                    'material_atap' => $validated['material_atap'] ?? null,
                    'kondisi_atap' => $validated['kondisi_atap'] ?? null,
                    'material_dinding' => $validated['material_dinding'] ?? null,
                    'kondisi_dinding' => $validated['kondisi_dinding'] ?? null,
                    'material_lantai' => $validated['material_lantai'] ?? null,
                    'kondisi_lantai' => $validated['kondisi_lantai'] ?? null,
                    'jenis_kloset' => $validated['jenis_kloset'] ?? null,
                    'jenis_tpa' => $validated['jenis_tpa'] ?? null,
                    'kondisi_plafon' => $validated['kondisi_plafon'] ?? null,
                    'kondisi_balok' => $validated['kondisi_balok'] ?? null,
                    'kondisi_sloof' => $validated['kondisi_sloof'] ?? null,
                    'fungsi_ruang' => $validated['fungsi_ruang'] ?? null,
                ],
            );
        });

        if ($oldFotoToDelete) {
            $uploadService->deleteSafely($oldFotoToDelete);
        }

        $notificationService->notifyOnRtlhUpdated($rtlh, $user);

        return redirect()
            ->route('rtlh.show', $rtlh->id)
            ->with('success', 'Data RTLH berhasil diperbarui.');
    }

    public function destroy(Rtlh $rtlh, SecureUploadService $uploadService): RedirectResponse
    {
        $this->authorize('delete', $rtlh);

        $fotoBangunan = $rtlh->kondisiRumah?->foto_bangunan;

        DB::transaction(function () use ($rtlh): void {
            RtlhBukti::where('id_rtlh', $rtlh->id)->each(fn (RtlhBukti $item) => $item->delete());
            RtlhKondisiRumah::where('id_rtlh', $rtlh->id)->each(fn (RtlhKondisiRumah $item) => $item->delete());
            RtlhKelayakanRumah::where('id_rtlh', $rtlh->id)->each(fn (RtlhKelayakanRumah $item) => $item->delete());
            RtlhCatatan::where('id_rtlh', $rtlh->id)->each(fn (RtlhCatatan $item) => $item->delete());
            RtlhVerifFiles::where('id_rtlh', $rtlh->id)->delete();
            RtlhVerif::where('id_rtlh', $rtlh->id)->each(fn (RtlhVerif $item) => $item->delete());
            $rtlh->delete();
        });

        if ($fotoBangunan) {
            $uploadService->deleteSafely($fotoBangunan);
        }

        return redirect()
            ->route('rtlh.index')
            ->with('success', 'Data RTLH berhasil dihapus.');
    }

    public function storeCatatan(StoreRtlhCatatanRequest $request, Rtlh $rtlh, BakawanNotificationService $notificationService): RedirectResponse
    {
        $this->authorize('comment', $rtlh);

        RtlhCatatan::create([
            'id_user' => $request->user()->id,
            'id_rtlh' => $rtlh->id,
            'catatan' => trim($request->validated('catatan')),
        ]);

        $rtlh->loadMissing('user');
        $notificationService->notifyOnRtlhCatatan($rtlh, $request->user());

        return redirect()
            ->back()
            ->with('success', 'Catatan RTLH berhasil ditambahkan.');
    }

    public function updateRealisasi(UpdateRtlhRealisasiRequest $request, Rtlh $rtlh): RedirectResponse
    {
        $this->authorize('realize', $rtlh);

        $rtlh->update([
            'stts_realisasi' => $request->validated('stts_realisasi'),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Status realisasi RTLH berhasil diperbarui.');
    }

    public function checkNik(Request $request, string $nik): JsonResponse
    {
        $this->authorize('viewAny', Rtlh::class);

        $cleanNik = (string) preg_replace('/[^0-9]/', '', $nik);
        if ($cleanNik === '') {
            return response()->json([
                'exists_rtlh' => false,
                'rtlh_summary' => null,
                'exists_archive_2017' => false,
                'archive_summary' => null,
            ]);
        }

        $rtlh = Rtlh::query()->with('statusVerif')->where('nik', $cleanNik)->first();
        $archive = RtlhArchive2017::query()->where('nik', $cleanNik)->first();

        /** @var User $user */
        $user = $request->user();
        $canViewSummary = $rtlh !== null && $user->can('view', $rtlh);

        return response()->json([
            'exists_rtlh' => $rtlh !== null,
            'rtlh_summary' => $canViewSummary ? [
                'id' => $rtlh->id,
                'nama_lengkap' => $rtlh->nama_lengkap,
                'status' => $rtlh->statusVerif?->name ?? 'Menunggu Verifikasi',
            ] : null,
            'exists_archive_2017' => $archive !== null,
            'archive_summary' => $archive ? [
                'id' => $archive->id,
                'nama_lengkap' => $archive->nama_lengkap,
                'alamat_lengkap' => $archive->alamat_lengkap,
            ] : null,
        ]);
    }

    public function validateStep(Request $request): JsonResponse
    {
        $rtlhId = $request->filled('id_rtlh') && is_numeric($request->input('id_rtlh'))
            ? (int) $request->input('id_rtlh')
            : null;

        if ($rtlhId !== null) {
            $rtlh = Rtlh::query()->findOrFail($rtlhId);
            $this->authorize('update', $rtlh);
            $isUpdate = true;
        } else {
            $this->authorize('create', Rtlh::class);
            $isUpdate = false;
        }

        $step = (string) $request->input('step', 'identitas');
        if (! in_array($step, ['identitas', 'kondisi', 'kelayakan', 'all'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'Tahap validasi tidak valid.',
                'errors' => ['step' => ['Tahap validasi tidak valid.']],
            ], 422);
        }

        $validator = Validator::make(
            $request->all(),
            StoreRtlhRequest::stepRules($step, $request, $rtlhId),
            StoreRtlhRequest::validationMessages($isUpdate),
        );

        if ($step === 'identitas' || $step === 'all') {
            StoreRtlhRequest::applyGeneralWilayahValidation($validator, $request, $isUpdate);
        }

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Mohon lengkapi data yang wajib diisi pada tahap ini.',
                'errors' => $validator->errors(),
            ], 422);
        }

        return response()->json([
            'status' => true,
            'step' => $step,
        ]);
    }

    public function exportExcel(Request $request, RtlhExportService $exportService): BinaryFileResponse
    {
        $this->authorize('export', Rtlh::class);

        return $exportService->exportXlsx(
            $request->user(),
            $request->only(['search', 'id_kecamatan', 'id_kelurahan', 'stts_verif', 'stts_realisasi']),
        );
    }

    public function exportJson(Request $request, RtlhExportService $exportService): JsonResponse
    {
        $this->authorize('export', Rtlh::class);

        return $exportService->exportJson(
            $request->user(),
            $request->only(['search', 'id_kecamatan', 'id_kelurahan', 'stts_verif', 'stts_realisasi']),
        );
    }
}
