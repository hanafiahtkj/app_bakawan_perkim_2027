<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Media\SecureUploadService;
use App\Services\Security\HtmlSanitizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminPostController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-cms');
    }

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status', 'all')->toString();

        $posts = Post::query()
            ->where('id', '<>', 6)
            ->with('author:id,name,username')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('title', 'like', "%{$search}%");
            })
            ->when(in_array($status, ['Publish', 'Pending'], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Cms/PostsPage', [
            'posts' => $posts,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(['Publish', 'Pending'])],
        ]);

        Post::create([
            'id_user' => $request->user()->id,
            'title' => trim($validated['title']),
            'content' => $sanitizer->sanitize($validated['content']),
            'status' => $validated['status'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Artikel berita berhasil diterbitkan.');
    }

    public function update(Request $request, Post $post, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        if ((int) $post->id === 6) {
            abort(403, 'Syarat dan Ketentuan dikelola melalui halaman khusus.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(['Publish', 'Pending'])],
        ]);

        $post->update([
            'title' => trim($validated['title']),
            'content' => $sanitizer->sanitize($validated['content']),
            'status' => $validated['status'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Artikel berita berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        if ((int) $post->id === 6) {
            abort(403, 'Syarat dan Ketentuan bawaan tidak dapat dihapus.');
        }

        $post->delete();

        return redirect()
            ->back()
            ->with('success', 'Artikel berita berhasil dihapus.');
    }

    public function uploadImage(Request $request, SecureUploadService $uploadService): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $path = $uploadService->storeImage($request->file('file'), 'posts', 1200, 85);

        return response()->json([
            'status' => true,
            'path' => $path,
            'url' => $uploadService->resolveUrl($path),
        ]);
    }
}
