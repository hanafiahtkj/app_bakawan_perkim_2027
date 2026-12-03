<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Security\HtmlSanitizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminSyaratController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-cms');
    }

    public function edit(): Response
    {
        $post = Post::find(6);

        return Inertia::render('Admin/Cms/SyaratPage', [
            'post' => $post,
        ]);
    }

    public function update(Request $request, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(['Publish', 'Pending'])],
        ]);

        $sanitizedContent = $sanitizer->sanitize($validated['content']);
        $post = Post::find(6);

        if ($post) {
            $post->update([
                'title' => trim($validated['title']),
                'content' => $sanitizedContent,
                'status' => $validated['status'],
            ]);
        } else {
            $now = now();
            DB::table('posts')->insert([
                'id' => 6,
                'id_user' => $request->user()->id,
                'title' => trim($validated['title']),
                'content' => $sanitizedContent,
                'status' => $validated['status'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Syarat dan Ketentuan berhasil diperbarui.');
    }
}
