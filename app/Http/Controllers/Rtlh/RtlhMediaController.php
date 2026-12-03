<?php

namespace App\Http\Controllers\Rtlh;

use App\Http\Controllers\Controller;
use App\Models\Rtlh;
use App\Models\RtlhVerifFiles;
use App\Services\Media\SecureUploadService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RtlhMediaController extends Controller
{
    public function foto(Rtlh $rtlh, SecureUploadService $uploadService): BinaryFileResponse
    {
        $this->authorize('view', $rtlh);

        $rtlh->loadMissing('kondisiRumah');
        $absPath = $uploadService->resolveExistingAbsolutePath($rtlh->kondisiRumah?->foto_bangunan);

        if (! $absPath) {
            abort(404);
        }

        return response()->file($absPath, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function verifFile(Rtlh $rtlh, RtlhVerifFiles $file, SecureUploadService $uploadService): BinaryFileResponse
    {
        $this->authorize('view', $rtlh);

        if ((int) $file->id_rtlh !== (int) $rtlh->id) {
            abort(404);
        }

        $absPath = $uploadService->resolveExistingAbsolutePath($file->files);

        if (! $absPath) {
            abort(404);
        }

        return response()->file($absPath, [
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'inline; filename="'.basename($absPath).'"',
        ]);
    }

    public function signedFoto(Rtlh $rtlh, SecureUploadService $uploadService): BinaryFileResponse
    {
        if ((int) $rtlh->stts_verif !== 1 && (int) $rtlh->stts_realisasi !== 1) {
            abort(404);
        }

        $rtlh->loadMissing('kondisiRumah');
        $absPath = $uploadService->resolveExistingAbsolutePath($rtlh->kondisiRumah?->foto_bangunan);

        if (! $absPath) {
            abort(404);
        }

        return response()->file($absPath, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
