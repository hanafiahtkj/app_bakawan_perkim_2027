<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use InvalidArgumentException;

class SecureUploadService
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
    ];

    /**
     * Validate, strip EXIF/polyglot payloads via re-encoding, and store an uploaded image.
     */
    public function storeImage(
        UploadedFile $file,
        string $folder,
        int $maxWidth = 800,
        int $quality = 85,
        string $disk = 'public',
    ): string {
        $mime = $file->getMimeType();
        if (! $mime || ! in_array(strtolower($mime), self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Format file gambar tidak valid.');
        }

        $safeFolder = $this->sanitizeFolder($folder);

        $manager = extension_loaded('gd') ? ImageManager::gd() : ImageManager::imagick();
        $image = $manager->read($file->getRealPath());
        $image->scaleDown(width: $maxWidth);

        $encoded = $image->toJpeg(quality: $quality);
        $relativePath = 'uploads/'.$safeFolder.'/'.Str::ulid().'.jpg';

        Storage::disk($disk)->put($relativePath, (string) $encoded);

        return $relativePath;
    }

    /**
     * Validate both MIME type and %PDF- signature before storing a PDF document.
     */
    public function storePdf(UploadedFile $file, string $folder, string $disk = 'public'): string
    {
        $mime = strtolower((string) $file->getMimeType());
        if ($mime !== 'application/pdf') {
            throw new InvalidArgumentException('File PDF tidak valid.');
        }

        $handle = fopen($file->getRealPath(), 'rb');
        $header = $handle !== false ? fread($handle, 5) : '';
        if ($handle !== false) {
            fclose($handle);
        }

        if ($header !== '%PDF-') {
            throw new InvalidArgumentException('Isi berkas PDF tidak valid.');
        }

        $safeFolder = $this->sanitizeFolder($folder);
        $relativePath = 'uploads/'.$safeFolder.'/'.Str::ulid().'.pdf';

        Storage::disk($disk)->put($relativePath, file_get_contents($file->getRealPath()));

        return $relativePath;
    }

    /**
     * Store either a re-encoded image or a validated PDF document.
     */
    public function storeImageOrPdf(
        UploadedFile $file,
        string $folder,
        int $maxWidth = 1400,
        int $quality = 85,
        string $disk = 'public',
    ): string {
        $mime = strtolower((string) $file->getMimeType());

        if ($mime === 'application/pdf') {
            return $this->storePdf($file, $folder, $disk);
        }

        return $this->storeImage($file, $folder, $maxWidth, $quality, $disk);
    }

    private function sanitizeFolder(string $folder): string
    {
        $segments = array_values(array_filter(
            array_map(
                static fn (string $segment): string => (string) preg_replace('/[^a-zA-Z0-9_-]/', '', $segment),
                explode('/', str_replace('\\', '/', $folder)),
            ),
            static fn (string $segment): bool => $segment !== '',
        ));

        if ($segments === []) {
            throw new InvalidArgumentException('Folder penyimpanan tidak valid.');
        }

        return implode('/', $segments);
    }

    /**
     * Resolve a stored relative path into an absolute path on private/public storage or legacy public/uploads.
     */
    public function resolveExistingAbsolutePath(?string $path): ?string
    {
        if (! $path || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');

        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        if (Storage::disk('local')->exists($clean)) {
            return Storage::disk('local')->path($clean);
        }

        if (Storage::disk('public')->exists($clean)) {
            return Storage::disk('public')->path($clean);
        }

        $legacyPath = public_path($clean);
        if (is_file($legacyPath)) {
            return $legacyPath;
        }

        return null;
    }

    /**
     * Resolve a stored relative path (either new public disk or legacy public/uploads) into a URL.
     */
    public function resolveUrl(?string $path): ?string
    {
        if (! $path || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');

        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        $extension = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'], true)) {
            return null;
        }

        if (Storage::disk('public')->exists($clean)) {
            return asset('storage/'.$clean);
        }

        if (is_file(public_path($clean))) {
            return asset($clean);
        }

        return null;
    }

    /**
     * Safely delete an uploaded file only if it resides inside uploads/ on local or public disk.
     */
    public function deleteSafely(?string $path): void
    {
        if (! $path || trim($path) === '') {
            return;
        }

        $clean = ltrim($path, '/');

        if (str_contains($clean, '..') || ! str_starts_with($clean, 'uploads/')) {
            return;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($clean)) {
                Storage::disk($disk)->delete($clean);
            }
        }
    }
}
