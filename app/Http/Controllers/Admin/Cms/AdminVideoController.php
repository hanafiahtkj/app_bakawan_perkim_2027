<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\GalleryVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminVideoController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-cms');
    }

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());

        $videos = GalleryVideo::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('title', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Cms/VideosPage', [
            'videos' => $videos,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateVideo($request);

        GalleryVideo::create([
            'title' => trim($validated['title']),
            'url' => trim($validated['url']),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Video berhasil ditambahkan.');
    }

    public function update(Request $request, GalleryVideo $video): RedirectResponse
    {
        $validated = $this->validateVideo($request);

        $video->update([
            'title' => trim($validated['title']),
            'url' => trim($validated['url']),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Video berhasil diperbarui.');
    }

    public function destroy(GalleryVideo $video): RedirectResponse
    {
        $video->delete();

        return redirect()
            ->back()
            ->with('success', 'Video berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVideo(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => [
                'required',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $parsed = parse_url((string) $value);
                    $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
                    $host = strtolower((string) ($parsed['host'] ?? ''));

                    $allowedHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'];
                    if (! in_array($scheme, ['http', 'https'], true) || ! in_array($host, $allowedHosts, true)) {
                        $fail('URL video harus berupa tautan YouTube yang valid (youtube.com atau youtu.be).');
                    }
                },
            ],
        ]);
    }
}
