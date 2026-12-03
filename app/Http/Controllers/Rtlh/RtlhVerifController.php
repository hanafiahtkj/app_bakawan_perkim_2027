<?php

namespace App\Http\Controllers\Rtlh;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rtlh\StoreRtlhRequest;
use App\Http\Requests\Rtlh\StoreRtlhVerifRequest;
use App\Models\District;
use App\Models\Rtlh;
use App\Models\RtlhBukti;
use App\Models\RtlhKelayakanRumah;
use App\Models\RtlhKondisiRumah;
use App\Models\RtlhVerif;
use App\Models\RtlhVerifFiles;
use App\Models\SetupVerifField;
use App\Models\SttsVerif;
use App\Models\Village;
use App\Services\Media\SecureUploadService;
use App\Services\Notifications\BakawanNotificationService;
use App\Services\Rtlh\RtlhOptionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class RtlhVerifController extends Controller
{
    public function show(
        Rtlh $rtlh,
        RtlhOptionService $optionService,
        SecureUploadService $uploadService,
    ): Response {
        $this->authorize('verify', $rtlh);

        $rtlh->loadMissing([
            'kecamatan:id,name',
            'kelurahan:id,name',
            'kondisiRumah',
            'kelayakanRumah',
            'bukti:id,id_rtlh,id_setup_bukti',
            'statusVerif',
            'verifications' => fn ($query) => $query->with(['user:id,name', 'files.setup:id,name'])->latest('id'),
        ]);

        $uploadFields = SetupVerifField::query()
            ->where('id_setup', 1)
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $verifFields = SetupVerifField::query()
            ->where('id_setup', 2)
            ->where('status', 1)
            ->with('fieldValue')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $latestVerif = $rtlh->verifications->first();

        $verifFileAvailability = [];
        if ($latestVerif && $latestVerif->files) {
            foreach ($latestVerif->files as $vf) {
                $verifFileAvailability[(string) $vf->id] = $uploadService->resolveExistingAbsolutePath($vf->files) !== null;
            }
        }

        $rtlhPayload = [
            'id' => $rtlh->id,
            'nik' => $rtlh->nik,
            'no_kk' => $rtlh->no_kk,
            'nama_lengkap' => $rtlh->nama_lengkap,
            'id_kecamatan' => $rtlh->id_kecamatan ? (string) $rtlh->id_kecamatan : '',
            'id_kelurahan' => $rtlh->id_kelurahan ? (string) $rtlh->id_kelurahan : '',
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
            'kecamatan' => $rtlh->kecamatan,
            'kelurahan' => $rtlh->kelurahan,
            'kondisi_rumah' => $rtlh->kondisiRumah,
            'kelayakan_rumah' => $rtlh->kelayakanRumah,
            'bukti_kepemilikan' => $rtlh->bukti->pluck('id_setup_bukti')->map(static fn ($id): int => (int) $id)->values()->all(),
            'foto_available' => $uploadService->resolveExistingAbsolutePath($rtlh->kondisiRumah?->foto_bangunan) !== null,
        ];

        return Inertia::render('Rtlh/VerifPage', [
            'rtlh' => $rtlhPayload,
            'latestVerif' => $latestVerif,
            'verifFileAvailability' => $verifFileAvailability,
            'kecamatan' => District::query()->where('city_id', '6371')->orderBy('id')->get(['id', 'name']),
            'initialVillages' => $rtlh->id_kecamatan
                ? Village::query()->where('district_id', (string) $rtlh->id_kecamatan)->orderBy('id')->get(['id', 'name'])
                : collect(),
            'uploadFields' => $uploadFields,
            'verifFields' => $verifFields,
            'options' => $optionService->getFormOptions(),
            'sttsVerifOptions' => SttsVerif::query()->whereIn('id', [1, 2, 3])->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function validateStep(Request $request, Rtlh $rtlh): JsonResponse
    {
        $this->authorize('verify', $rtlh);

        $step = (string) $request->input('step', 'identitas');
        if (! in_array($step, ['identitas', 'kondisi', 'kelayakan', 'uploads', 'verifikasi', 'all'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'Tahap validasi tidak valid.',
                'errors' => ['step' => ['Tahap validasi tidak valid.']],
            ], 422);
        }

        $validator = Validator::make(
            $request->all(),
            StoreRtlhVerifRequest::stepRules($step, $request, $rtlh),
            StoreRtlhVerifRequest::validationMessages(),
        );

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

    public function store(
        StoreRtlhVerifRequest $request,
        Rtlh $rtlh,
        SecureUploadService $uploadService,
        BakawanNotificationService $notificationService,
    ): RedirectResponse {
        $this->authorize('verify', $rtlh);

        $validated = $request->validated();
        $validUploadFieldIds = SetupVerifField::query()
            ->where('id_setup', 1)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $filesToDeleteAfterCommit = [];

        DB::transaction(function () use (
            $request,
            $rtlh,
            $validated,
            $validUploadFieldIds,
            $uploadService,
            &$filesToDeleteAfterCommit
        ): void {
            $tglLahir = Carbon::parse($validated['tgl_lahir']);

            $rtlh->update([
                'nik' => trim((string) $validated['nik']),
                'no_kk' => filled($validated['no_kk'] ?? null) ? trim((string) $validated['no_kk']) : null,
                'nama_lengkap' => trim((string) $validated['nama_lengkap']),
                'id_kecamatan' => (int) $validated['id_kecamatan'],
                'id_kelurahan' => (int) $validated['id_kelurahan'],
                'alamat_lengkap' => trim((string) $validated['alamat_lengkap']),
                'tgl_lahir' => $tglLahir->toDateString(),
                'umur' => $tglLahir->age,
                'jenis_kelamin' => (int) $validated['jenis_kelamin'],
                'jenis_pekerjaan' => (int) $validated['jenis_pekerjaan'],
                'jml_penghasilan' => isset($validated['jml_penghasilan']) ? (int) $validated['jml_penghasilan'] : null,
                'pernah_dibantu' => (int) $validated['pernah_dibantu'],
                'bantuan_dari' => filled($validated['bantuan_dari'] ?? null) ? trim((string) $validated['bantuan_dari']) : '-',
                'pendidikan' => (int) $validated['pendidikan'],
                'kawasan_rumah' => isset($validated['kawasan_rumah']) ? (int) $validated['kawasan_rumah'] : null,
                'stts_verif' => (int) $validated['stts_verif'],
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
                if ($existingKondisi?->foto_bangunan) {
                    $filesToDeleteAfterCommit[] = $existingKondisi->foto_bangunan;
                }
                $kondisiPayload['foto_bangunan'] = $uploadService->storeImage(
                    $request->file('foto_bangunan'),
                    "rtlh/{$rtlh->id}",
                    1200,
                    85,
                    'local',
                );
            }

            RtlhKondisiRumah::updateOrCreate(
                ['id_rtlh' => $rtlh->id],
                $kondisiPayload,
            );

            RtlhBukti::where('id_rtlh', $rtlh->id)->delete();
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

            $normalizedCustomField = [];
            foreach ($validated['custom_field'] ?? [] as $fieldId => $answer) {
                if ($answer === null || $answer === '' || $answer === []) {
                    continue;
                }
                $normalizedCustomField[(string) $fieldId] = is_array($answer)
                    ? array_values(array_map(static fn ($item): string => (string) $item, $answer))
                    : (string) $answer;
            }

            $verif = RtlhVerif::updateOrCreate(
                ['id_rtlh' => $rtlh->id],
                [
                    'id_user' => $request->user()->id,
                    'nik' => trim((string) $validated['nik']),
                    'nama_lengkap' => trim((string) $validated['nama_lengkap']),
                    'alamat_lengkap' => trim((string) $validated['alamat_lengkap']),
                    'jenis_pekerjaan' => (int) $validated['jenis_pekerjaan'],
                    'jml_penghasilan' => isset($validated['jml_penghasilan']) ? (int) $validated['jml_penghasilan'] : null,
                    'koordinat_rumah' => trim((string) ($validated['koordinat_rumah'] ?? '')),
                    'custom_field' => $normalizedCustomField,
                    'catatan' => filled($validated['catatan'] ?? null) ? trim((string) $validated['catatan']) : null,
                    'stts_verif' => (int) $validated['stts_verif'],
                ],
            );

            $uploadedFiles = $request->file('uploads', []);
            if (is_array($uploadedFiles)) {
                foreach ($uploadedFiles as $fieldId => $uploadedFile) {
                    if (! $uploadedFile) {
                        continue;
                    }

                    $setupFieldId = (int) $fieldId;
                    if (! in_array($setupFieldId, $validUploadFieldIds, true)) {
                        continue;
                    }

                    try {
                        $storedPath = $uploadService->storeImageOrPdf($uploadedFile, "rtlh/{$rtlh->id}/verif", disk: 'local');
                    } catch (InvalidArgumentException $e) {
                        throw ValidationException::withMessages([
                            "uploads.{$fieldId}" => $e->getMessage(),
                        ]);
                    }

                    $existingFile = RtlhVerifFiles::query()
                        ->where('id_rtlh', $rtlh->id)
                        ->where('id_setup', $setupFieldId)
                        ->first();

                    if ($existingFile?->files) {
                        $filesToDeleteAfterCommit[] = $existingFile->files;
                    }

                    RtlhVerifFiles::updateOrCreate(
                        [
                            'id_rtlh' => $rtlh->id,
                            'id_setup' => $setupFieldId,
                        ],
                        [
                            'id_rtlh_verif' => $verif->id,
                            'type' => strtolower((string) $uploadedFile->getClientOriginalExtension()),
                            'files' => $storedPath,
                        ],
                    );
                }
            }
        });

        foreach ($filesToDeleteAfterCommit as $oldPath) {
            $uploadService->deleteSafely($oldPath);
        }

        $statusLabel = SttsVerif::whereKey((int) $validated['stts_verif'])->value('name') ?? 'Terverifikasi';
        $rtlh->load('user');
        $notificationService->notifyOnRtlhVerified($rtlh, $request->user(), $statusLabel);

        return redirect()
            ->route('rtlh.show', $rtlh->id)
            ->with('success', "Verifikasi RTLH berhasil disimpan ({$statusLabel}).");
    }

    public function cancel(
        Request $request,
        Rtlh $rtlh,
        SecureUploadService $uploadService,
        BakawanNotificationService $notificationService,
    ): RedirectResponse {
        $this->authorize('verify', $rtlh);

        $pathsToDelete = RtlhVerifFiles::query()
            ->where('id_rtlh', $rtlh->id)
            ->pluck('files')
            ->filter()
            ->all();

        DB::transaction(function () use ($rtlh): void {
            RtlhVerifFiles::where('id_rtlh', $rtlh->id)->each(fn (RtlhVerifFiles $file) => $file->delete());
            RtlhVerif::where('id_rtlh', $rtlh->id)->each(fn (RtlhVerif $verif) => $verif->delete());

            $rtlh->update([
                'stts_verif' => null,
                'stts_realisasi' => null,
            ]);
        });

        foreach ($pathsToDelete as $path) {
            $uploadService->deleteSafely($path);
        }

        $rtlh->load('user');
        $notificationService->notifyOnRtlhVerificationCancelled($rtlh, $request->user());

        return redirect()
            ->back()
            ->with('success', 'Status verifikasi RTLH berhasil dibatalkan.');
    }
}
