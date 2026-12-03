<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\GalleryDirectory;
use App\Models\GalleryFile;
use App\Services\Media\SecureUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminGalleryController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-cms');
    }

    public function index(Request $request): Response
    {
        $directories = GalleryDirectory::query()
            ->withCount('files')
            ->latest('id')
            ->get();

        $requestedDirId = $request->integer('directory_id');
        $selectedDirectoryId = $directories->contains('id', $requestedDirId)
            ? $requestedDirId
            : $directories->first()?->id;

        $files = $selectedDirectoryId !== null
            ? GalleryFile::query()->where('id_directory', $selectedDirectoryId)->latest('id')->get()
            : collect();

        return Inertia::render('Admin/Cms/GalleryPage', [
            'directories' => $directories,
            'selectedDirectoryId' => $selectedDirectoryId,
            'files' => $files,
        ]);
    }

    public function storeDirectory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('gallery_directory', 'name')],
        ], [
            'name.required' => 'Nama album galeri wajib diisi.',
            'name.unique' => 'Nama album galeri sudah ada.',
        ]);

        $directory = GalleryDirectory::create([
            'name' => trim($validated['name']),
            'path' => 'uploads/gallery/'.Str::slug($validated['name']),
        ]);

        return redirect()
            ->route('admin.cms.gallery.index', ['directory_id' => $directory->id])
            ->with('success', 'Album galeri berhasil dibuat.');
    }

    public function uploadFile(
        Request $request,
        GalleryDirectory $directory,
        SecureUploadService $uploadService,
    ): RedirectResponse {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $uploadedFile = $request->file('file');
        $storedPath = $uploadService->storeImage($uploadedFile, "gallery/{$directory->id}", 1400, 85);

        GalleryFile::create([
            'id_directory' => $directory->id,
            'path' => $storedPath,
            'file_name' => basename($storedPath),
        ]);

        return redirect()
            ->route('admin.cms.gallery.index', ['directory_id' => $directory->id])
            ->with('success', 'Foto galeri berhasil diunggah.');
    }

    public function destroyFile(GalleryFile $file, SecureUploadService $uploadService): RedirectResponse
    {
        $directoryId = $file->id_directory;
        $storedPath = $file->path;

        $file->delete();
        $uploadService->deleteSafely($storedPath);

        return redirect()
            ->route('admin.cms.gallery.index', ['directory_id' => $directoryId])
            ->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function destroyDirectory(GalleryDirectory $directory, SecureUploadService $uploadService): RedirectResponse
    {
        $paths = $directory->files()->pluck('path')->filter()->all();

        DB::transaction(function () use ($directory): void {
            $directory->files()->each(fn (GalleryFile $file) => $file->delete());
            $directory->delete();
        });

        foreach ($paths as $path) {
            $uploadService->deleteSafely($path);
        }

        return redirect()
            ->route('admin.cms.gallery.index')
            ->with('success', 'Album galeri beserta seluruh fotonya berhasil dihapus.');
    }
}
